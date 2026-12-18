<?php

namespace App\Support;

use Collator;
use Illuminate\Support\Str;
use Normalizer;

final class NameText
{
    /** Forma de comparação: ignora maiúsculas, espaços a mais e variações do Unicode. */
    public static function normalize(string $name): string
    {
        return mb_convert_case((string) Normalizer::normalize(Str::squish($name), Normalizer::FORM_KC), MB_CASE_FOLD);
    }

    /** Ordem alfabética do português, em que "Érica" fica perto de "Eva". */
    public static function compare(string $one, string $other): int
    {
        return (int) (new Collator('pt_BR'))->compare($one, $other);
    }
}
