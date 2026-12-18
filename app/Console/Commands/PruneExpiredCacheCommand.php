<?php

namespace App\Console\Commands;

use App\Actions\PruneExpiredCache;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('cache:prune-expired')]
#[Description('Apaga as entradas vencidas do cache em arquivo')]
class PruneExpiredCacheCommand extends Command
{
    public function handle(PruneExpiredCache $prune): int
    {
        $prune->handle();

        return self::SUCCESS;
    }
}
