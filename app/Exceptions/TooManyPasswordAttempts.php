<?php

namespace App\Exceptions;

final class TooManyPasswordAttempts extends RuleViolation
{
    public static function retryIn(int $seconds): self
    {
        $minutes = max(1, (int) ceil($seconds / 60));

        return new self("Muitas senhas erradas a partir da sua rede. Tente de novo em {$minutes} min.", 'password');
    }
}
