<?php

namespace App\Support;

use App\Exceptions\TooManyPinAttempts;
use App\Exceptions\VaultNotOpened;
use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;

/**
 * Limite de PINs errados por participante. Conferir, tentar e contar acontecem sob uma
 * trava: tentativas simultâneas entram em fila e não passam do limite. O acerto não zera
 * a conta, senão a própria pessoa, ao abrir o cofre, daria fôlego a quem tenta adivinhar.
 */
final readonly class PinAttempts
{
    public const int MAX_ERRORS = 5;

    public const int WINDOW_SECONDS = 15 * 60;

    private const int LOCK_SECONDS = 30;

    private const int WAIT_SECONDS = 10;

    public function __construct(private RateLimiter $limiter) {}

    /**
     * @template T
     *
     * @param  Closure(): T  $attempt
     * @return T
     *
     * @throws TooManyPinAttempts
     * @throws VaultNotOpened
     */
    public function guard(string $participantId, Closure $attempt): mixed
    {
        $key = "pin:{$participantId}";

        try {
            return Cache::lock("{$key}:lock", self::LOCK_SECONDS)
                ->block(self::WAIT_SECONDS, fn (): mixed => $this->countingErrors($key, $attempt));
        } catch (LockTimeoutException) {
            throw TooManyPinAttempts::retryIn(self::LOCK_SECONDS);
        }
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $attempt
     * @return T
     */
    private function countingErrors(string $key, Closure $attempt): mixed
    {
        if ($this->limiter->tooManyAttempts($key, self::MAX_ERRORS)) {
            throw TooManyPinAttempts::retryIn($this->limiter->availableIn($key));
        }

        try {
            return $attempt();
        } catch (VaultNotOpened $exception) {
            $this->limiter->hit($key, self::WINDOW_SECONDS);

            throw $exception;
        }
    }
}
