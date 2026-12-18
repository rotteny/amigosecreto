<?php

namespace App\Exceptions;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

/** A mensagem original traz os valores da consulta, que podem ser dados pessoais. */
final class DatabaseFailureReporter
{
    /** @return false para o Laravel não registrar a versão original */
    public function __invoke(QueryException $exception): bool
    {
        Log::error('Falha no banco de dados', [
            'sql' => $exception->getSql(),
            'code' => $exception->getCode(),
            'trace' => $exception->getTraceAsString(),
        ]);

        return false;
    }
}
