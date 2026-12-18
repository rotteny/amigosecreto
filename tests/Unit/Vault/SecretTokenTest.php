<?php

use App\Domain\Vault\SecretToken;

test('o token tem 256 bits, é URL-safe e nunca se repete', function () {
    $tokens = array_map(fn () => SecretToken::generate(), range(1, 200));

    expect(array_unique($tokens))->toHaveCount(200);

    foreach ($tokens as $token) {
        expect($token)->toHaveLength(43)->toMatch('/^[A-Za-z0-9_-]+$/');
    }
});

test('tokens seguidos não são sequenciais nem compartilham prefixo', function () {
    $tokens = array_map(fn () => SecretToken::generate(), range(1, 50));
    $sorted = $tokens;
    sort($sorted);
    $prefixes = array_unique(array_map(fn (string $token) => substr($token, 0, 4), $tokens));

    expect($tokens)->not->toBe($sorted)
        ->and(count($prefixes))->toBeGreaterThan(40);
});

test('o hash guardado não é o token', function () {
    $token = SecretToken::generate();

    expect(SecretToken::hash($token))->not->toBe($token)->toHaveLength(64);
});
