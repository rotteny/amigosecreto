<?php

namespace App\Providers;

use App\Support\ClientSource;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Limites por minuto. A entrada por IP é folgada para caber uma festa inteira no mesmo wi-fi.
 * Não há limite por código de grupo: ele deixaria qualquer um trancar o grupo para os outros.
 * Os erros de senha têm limite próprio: PasswordAttempts.
 */
final class RateLimits
{
    public static function register(): void
    {
        self::perIp('create-group', 5);
        self::perIp('lookup', 60);
        self::perIp('messages', 20);
        // A tela do participante se atualiza a cada 15 s: uma turma inteira no mesmo wi-fi soma na mesma conta.
        self::perIp('links', 600);
        self::perIp('join', 30);
    }

    private static function perIp(string $name, int $perMinute): void
    {
        RateLimiter::for($name, fn (Request $request): Limit => Limit::perMinute($perMinute)->by($name.':'.ClientSource::of($request)));
    }
}
