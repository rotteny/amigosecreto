<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Para onde voltar depois de uma ação. Não usa url()->previous(): sem Referer, ela
 * cairia na última página da sessão, que pode ser a de outra aba.
 */
final class PageUrl
{
    public static function for(Request $request): string
    {
        $route = $request->route();

        return match (true) {
            $route?->hasParameter('adminToken') === true => route('organizer.show', $route->originalParameter('adminToken')),
            $route?->hasParameter('token') === true => route('participant.show', $route->originalParameter('token')),
            $route?->named('join.*') === true => route('join.show', GroupCode::fromInput($request->input('code'))),
            default => route('home'),
        };
    }
}
