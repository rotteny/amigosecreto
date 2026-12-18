<?php

namespace App\Exceptions;

final class WishLimitReached extends RuleViolation
{
    public function __construct(int $limit)
    {
        parent::__construct("A lista pode ter até {$limit} desejos. Apague algum para adicionar outro.");
    }
}
