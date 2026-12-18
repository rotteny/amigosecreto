<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Vale para todas as respostas, inclusive as de erro: as URLs carregam segredos. */
class SecurityHeaders
{
    private const int HSTS_SECONDS = 365 * 24 * 60 * 60;

    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();
        $response = $next($request);

        $response->headers->add([
            'Cache-Control' => 'no-store, private',
            'Referrer-Policy' => 'no-referrer',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
        ]);

        if (app()->isProduction() && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age='.self::HSTS_SECONDS);
        }

        if (! $request->routeIs('home')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        if (! $this->isDebugPage($response)) {
            $response->headers->set('Content-Security-Policy', $this->policy($nonce));
        }

        return $response;
    }

    private function policy(string $nonce): string
    {
        $dev = $this->viteDevServer();

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'{$dev}",
            // O Inertia, o toast e os diálogos aplicam estilos inline em tempo de execução.
            "style-src 'self' 'unsafe-inline'{$dev}",
            "img-src 'self' data:{$dev}",
            "font-src 'self'{$dev}",
            "connect-src 'self'{$dev}".str_replace(' http', ' ws', $dev),
            "object-src 'none'",
            "base-uri 'none'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }

    private function viteDevServer(): string
    {
        return Vite::isRunningHot() ? ' '.trim((string) file_get_contents(Vite::hotFile())) : '';
    }

    /** A tela de erro do modo debug usa scripts inline. */
    private function isDebugPage(Response $response): bool
    {
        return config('app.debug') === true
            && $response->isServerError()
            && ($response->exception ?? null) instanceof Throwable;
    }
}
