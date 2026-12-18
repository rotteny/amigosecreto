<?php

namespace App\Providers;

use App\Domain\Vault\KdfCost;
use App\Domain\Vault\Vault;
use App\Models\Group;
use App\Models\Participant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use SensitiveParameter;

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
        RateLimits::register();
        $this->bindSecretLinks();

        Date::use(CarbonImmutable::class);
        Model::shouldBeStrict(! $this->app->isProduction());
        DB::prohibitDestructiveCommands($this->app->isProduction());
    }

    private function bindSecretLinks(): void
    {
        Route::bind('adminToken', fn (#[SensitiveParameter] string $token): Group => Group::findByAdminToken($token) ?? abort(404));
        Route::bind('token', fn (#[SensitiveParameter] string $token): Participant => Participant::findByToken($token) ?? abort(404));
    }
}
