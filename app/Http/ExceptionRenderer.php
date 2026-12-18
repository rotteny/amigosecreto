<?php

namespace App\Http;

use App\Exceptions\RuleViolation;
use App\Support\PageUrl;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\ExceptionResponse;
use Inertia\Inertia;

/** Regra recusada volta para a página; erro HTTP vira a página Error. */
final class ExceptionRenderer
{
    private const array PAGE_STATUSES = [
        Response::HTTP_FORBIDDEN,
        Response::HTTP_NOT_FOUND,
        419,
        Response::HTTP_TOO_MANY_REQUESTS,
    ];

    public static function register(Exceptions $exceptions): void
    {
        $exceptions->render(self::ruleViolation(...));

        Inertia::handleExceptionsUsing(self::errorPage(...));
    }

    private static function ruleViolation(RuleViolation $violation, Request $request): RedirectResponse
    {
        $redirect = redirect(PageUrl::for($request));

        if ($violation->field !== null) {
            return $redirect->withErrors([$violation->field => $violation->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'error', 'message' => $violation->getMessage()]);

        return $redirect;
    }

    private static function errorPage(ExceptionResponse $response): ExceptionResponse
    {
        $status = $response->statusCode();
        $isErrorPage = in_array($status, self::PAGE_STATUSES, true)
            || ($status === Response::HTTP_INTERNAL_SERVER_ERROR && config('app.debug') !== true);

        if (! $isErrorPage || $response->request->expectsJson()) {
            return $response;
        }

        return $response->render('Error', ['status' => $status])->withSharedData();
    }
}
