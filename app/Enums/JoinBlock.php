<?php

namespace App\Enums;

enum JoinBlock
{
    case Drawn;
    case Locked;
    case DeadlinePassed;

    public function message(): string
    {
        return match ($this) {
            self::Drawn => 'O sorteio deste grupo já foi feito.',
            self::Locked => 'Este grupo está trancado para novas entradas.',
            self::DeadlinePassed => 'O prazo para entrar neste grupo terminou.',
        };
    }
}
