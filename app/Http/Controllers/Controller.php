<?php

namespace App\Http\Controllers;

use App\Support\PageUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

abstract class Controller
{
    /** O token como veio na URL: depois do binding, a rota entrega o model no lugar dele. */
    protected function secretToken(Request $request, string $parameter): string
    {
        return (string) $request->route()?->originalParameter($parameter);
    }

    /** Volta para a página do link secreto com um aviso de sucesso. */
    protected function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return redirect(PageUrl::for(request()));
    }
}
