<?php

namespace App\Exceptions;

final class TooManyPinAttempts extends RuleViolation
{
    public static function retryIn(int $seconds): self
    {
        $minutes = max(1, (int) ceil($seconds / 60));

        return new self("Muitas tentativas com PIN errado. Tente de novo em {$minutes} min.", 'pin');
    }
}
