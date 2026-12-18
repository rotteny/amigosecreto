<?php

use App\Domain\Vault\MatchPayload;
use App\Domain\Vault\SecretToken;
use App\Domain\Vault\Vault;
use App\Exceptions\VaultNotOpened;

const RECEIVER_ID = '0b8f6f0e-5d0c-4c39-9a51-0f1d2c3b4a59';

beforeEach(function () {
    $this->vault = new Vault;
    $this->token = SecretToken::generate();
    $this->keys = $this->vault->createKeys($this->token);
    $this->sealed = $this->vault->seal($this->keys->publicKey, new MatchPayload(7, RECEIVER_ID));
});

test('o token do link abre o envelope', function () {
    $payload = $this->vault->open($this->keys, $this->sealed, $this->token);

    expect($payload->drawVersion)->toBe(7)->and($payload->receiverId)->toBe(RECEIVER_ID);
});

test('token errado não abre', function () {
    $this->vault->open($this->keys, $this->sealed, SecretToken::generate());
})->throws(VaultNotOpened::class);

test('o cofre de outra pessoa não abre o envelope', function () {
    $otherKeys = $this->vault->createKeys($this->token);

    $this->vault->open($otherKeys, $this->sealed, $this->token);
})->throws(VaultNotOpened::class);

test('envelopes têm sempre o mesmo tamanho e nunca se repetem', function () {
    $envelopes = array_map(
        fn (int $version): string => $this->vault->seal($this->keys->publicKey, new MatchPayload($version, RECEIVER_ID)),
        [1, 1, 9, 10, 255, 256, 1_000_000, PHP_INT_MAX],
    );

    expect(array_unique(array_map(strlen(...), $envelopes)))->toHaveCount(1)
        ->and(array_unique($envelopes))->toHaveCount(count($envelopes));
});

test('o token tem 256 bits e só caracteres de URL', function () {
    expect(SecretToken::generate())->toMatch('/^[A-Za-z0-9_-]{43}$/')
        ->not->toBe(SecretToken::generate());
});
