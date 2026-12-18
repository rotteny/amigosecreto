<?php

namespace App\Console\Commands;

use App\Actions\PurgeExpiredData;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('groups:purge')]
#[Description('Apaga dados de entrega e grupos que passaram do prazo de guarda')]
class PurgeExpiredDataCommand extends Command
{
    public function handle(PurgeExpiredData $purge): int
    {
        $this->info("Grupos apagados: {$purge->handle()}");

        return self::SUCCESS;
    }
}
