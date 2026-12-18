<?php

namespace App\Exceptions;

use App\Enums\JoinBlock;

final class JoinRefused extends RuleViolation
{
    public static function unknownCode(): self
    {
        return new self('Nenhum grupo encontrado com este código.', 'code');
    }

    public static function blocked(JoinBlock $block): self
    {
        return new self($block->message(), 'code');
    }

    public static function wrongPassword(): self
    {
        return new self('Senha do grupo incorreta.', 'password');
    }

    public static function nameTaken(): self
    {
        return new self('Já existe alguém com este nome no grupo.', 'name');
    }
}
