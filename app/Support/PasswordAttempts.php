<?php

namespace App\Support;

use App\Exceptions\TooManyPasswordAttempts;
use App\Exceptions\WrongGroupPassword;
use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Facades\Cache;

/**
 * Limite de senhas de grupo erradas. O bloqueio é só da rede que errou: quem tem a senha
 * certa entra de qualquer outro lugar, mesmo com o grupo sob ataque. Muitos erros no mesmo
 * código, somando todas as redes, apenas reduzem quantos erros cada rede pode cometer.
 */
final readonly class PasswordAttempts
{
    public const int MAX_ERRORS = 10;

    public const int MAX_ERRORS_UNDER_ATTACK = 3;

    public const int ATTACK_THRESHOLD = 30;

    public const int SOURCE_WINDOW_SECONDS = 60 * 60;

    private const int CODE_WINDOW_SECONDS = 24 * 60 * 60;

    private const int LOCK_SECONDS = 5;

    public function __construct(private RateLimiter $limiter) {}

    /**
     * @template T
     *
     * @param  Closure(): T  $attempt
     * @return T
     *
     * @throws TooManyPasswordAttempts
     * @throws WrongGroupPassword
     */
    public function guard(string $code, string $source, Closure $attempt): mixed
    {
        $codeKey = "group-password:{$code}";
        $sourceKey = "{$codeKey}:{$source}";
        $isUnderAttack = $this->limiter->attempts($codeKey) >= self::ATTACK_THRESHOLD;

        if ($this->limiter->tooManyAttempts($sourceKey, $isUnderAttack ? self::MAX_ERRORS_UNDER_ATTACK : self::MAX_ERRORS)) {
            throw TooManyPasswordAttempts::retryIn($this->limiter->availableIn($sourceKey));
        }

        try {
            return $attempt();
        } catch (WrongGroupPassword $exception) {
            Cache::lock("{$codeKey}:lock", self::LOCK_SECONDS)->block(self::LOCK_SECONDS, function () use ($codeKey, $sourceKey): void {
                $this->limiter->hit($codeKey, self::CODE_WINDOW_SECONDS);
                $this->limiter->hit($sourceKey, self::SOURCE_WINDOW_SECONDS);
            });

            throw $exception;
        }
    }
}
