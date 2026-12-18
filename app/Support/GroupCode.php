<?php

namespace App\Support;

use Random\Randomizer;

/** Código curto que as pessoas digitam para entrar. */
final class GroupCode
{
    public const int LENGTH = 6;

    /** Sem 0/O, 1/I/L, que se confundem ao ditar ou copiar. */
    public const string ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /** O código digitado, ou null se não tem formato de código. */
    public static function fromInput(mixed $input): ?string
    {
        $code = is_string($input) ? strtoupper(trim($input)) : '';

        return preg_match('/^['.self::ALPHABET.']{'.self::LENGTH.'}$/D', $code) === 1 ? $code : null;
    }

    public static function generate(): string
    {
        return (new Randomizer)->getBytesFromString(self::ALPHABET, self::LENGTH);
    }
}
