<?php

use App\Domain\Vault\KdfCost;
use App\Domain\Vault\MatchPayload;
use App\Domain\Vault\SecretToken;
use App\Domain\Vault\Vault;
use App\Exceptions\VaultNotOpened;

const RECEIVER_ID = '01KCS0000000000000000000AB';

beforeEach(function () {
    $this->vault = new Vault(new KdfCost(1, 8192));
    $this->token = SecretToken::generate();
    $this->keys = $this->vault->createKeys($this->token, '123456');
    $this->sealed = $this->vault->seal($this->keys->publicKey, new MatchPayload(7, RECEIVER_ID));
});

test('token e PIN certos abrem o envelope', function () {
    $payload = $this->vault->open($this->keys, $this->sealed, $this->token, '123456');

    expect($payload->drawVersion)->toBe(7)->and($payload->receiverId)->toBe(RECEIVER_ID);
});

test('PIN errado não abre', function () {
    $this->vault->open($this->keys, $this->sealed, $this->token, '123457');
})->throws(VaultNotOpened::class);

test('token errado não abre', function () {
    $this->vault->open($this->keys, $this->sealed, SecretToken::generate(), '123456');
})->throws(VaultNotOpened::class);

test('o cofre de outra pessoa não abre o envelope', function () {
    $otherKeys = $this->vault->createKeys($this->token, '123456');

    $this->vault->open($otherKeys, $this->sealed, $this->token, '123456');
})->throws(VaultNotOpened::class);

test('cofre antigo abre depois de mudar o custo do Argon2id', function () {
    $vault = new Vault(new KdfCost(2, 16384));

    expect($vault->open($this->keys, $this->sealed, $this->token, '123456')->receiverId)->toBe(RECEIVER_ID);
});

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
