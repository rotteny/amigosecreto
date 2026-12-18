<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/** Só avisa, no terminal e no log: não interrompe o deploy nem o site. */
#[Signature('deploy:check')]
#[Description('Avisa sobre configurações que não servem para produção')]
class CheckDeployCommand extends Command
{
    public function handle(): int
    {
        $problems = array_keys(array_filter([
            'PRIVACY_CONTACT vazio: a LGPD exige um contato real em /privacidade.' => blank(config('amigosecreto.privacy_contact')),
            'APP_ENV não é production: o HSTS fica desligado.' => ! app()->isProduction(),
            'APP_DEBUG ligado: telas de erro mostram dados internos.' => config('app.debug') === true,
            'APP_URL sem https.' => ! str_starts_with(config()->string('app.url'), 'https://'),
            'SESSION_SECURE_COOKIE desligado.' => config('session.secure') !== true,
            'SESSION_ENCRYPT desligado: a sessão guarda a última URL, que tem o token.' => config('session.encrypt') !== true,
            'SESSION_DRIVER=database: a sessão guarda a última URL, que tem o token, e não pode ir para o banco.' => config('session.driver') === 'database',
        ]));

        foreach ($problems as $problem) {
            $this->warn($problem);
            Log::warning("deploy:check: {$problem}");
        }

        if ($problems === []) {
            $this->info('Configuração de produção em ordem.');
        }

        return self::SUCCESS;
    }
}
