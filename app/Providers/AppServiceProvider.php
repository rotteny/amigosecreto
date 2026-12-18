<?php

namespace App\Providers;

use App\Domain\Vault\KdfCost;
use App\Domain\Vault\Vault;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Vault::class, fn (): Vault => new Vault(new KdfCost(
            config()->integer('amigosecreto.kdf.opslimit'),
            config()->integer('amigosecreto.kdf.memlimit'),
        )));
    }

    public function boot(): void
    {
        Date::use(CarbonImmutable::class);
        Model::shouldBeStrict(! $this->app->isProduction());
        DB::prohibitDestructiveCommands($this->app->isProduction());
    }
}
