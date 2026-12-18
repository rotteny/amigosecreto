<?php

namespace App\Http\Requests;

/** Regras da senha do grupo. O bcrypt ignora o que passa de 72 bytes e recusa o byte nulo. */
final class PasswordRules
{
    /** @return list<string> */
    public static function optional(): array
    {
        return ['nullable', 'string', 'min:4', 'max:72', 'not_regex:/\x00/'];
    }
}
