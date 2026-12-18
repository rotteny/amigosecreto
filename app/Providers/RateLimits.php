<?php

namespace App\Providers;

use App\Support\GroupCode;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Limites por minuto. A entrada por IP é folgada para caber uma festa inteira no mesmo wi-fi.
 * O limite de PIN errado é outro, por participante: App\Support\PinAttempts.
 */
final class RateLimits
{
    public static function register(): void
    {
        self::perIp('create-group', 5);
        self::perIp('lookup', 60);
        self::perIp('messages', 20);
        self::perIp('links', 120);

        RateLimiter::for('join', fn (Request $request): array => [
            Limit::perMinute(30)->by('join-ip:'.$request->ip()),
            Limit::perMinute(30)->by('join-code:'.GroupCode::fromInput($request->input('code'))),
        ]);
    }

    private static function perIp(string $name, int $perMinute): void
    {
        RateLimiter::for($name, fn (Request $request): Limit => Limit::perMinute($perMinute)->by("{$name}:{$request->ip()}"));
    }
}
