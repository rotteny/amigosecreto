<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Esvazia o arquivo -wal do SQLite, onde o conteúdo recém-apagado ainda poderia ser lido. */
final class WalCheckpoint
{
    public static function run(): void
    {
        $connection = DB::connection();

        if ($connection->getDriverName() === 'sqlite' && $connection->transactionLevel() === 0) {
            $connection->select('PRAGMA wal_checkpoint(TRUNCATE)');
        }
    }
}
