<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use RuntimeException;

/**
 * Regra de negócio recusada. A mensagem pode ser mostrada à pessoa;
 * $field, quando houver, é o campo do formulário a que ela se refere.
 */
abstract class RuleViolation extends RuntimeException implements ShouldntReport
{
    public function __construct(string $message, public readonly ?string $field = null)
    {
        parent::__construct($message);
    }
}
