<?php

namespace App\Console\Commands;

use App\Actions\PurgeExpiredGroups;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('groups:purge')]
#[Description('Apaga os grupos cujo evento passou do prazo de guarda')]
class PurgeExpiredGroupsCommand extends Command
{
    public function handle(PurgeExpiredGroups $purge): int
    {
        $this->info("Grupos apagados: {$purge->handle()}");

        return self::SUCCESS;
    }
}
