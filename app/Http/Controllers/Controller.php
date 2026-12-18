<?php

namespace App\Http\Controllers;

use App\Support\PageUrl;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

abstract class Controller
{
    /** Volta para a página do link secreto com um aviso de sucesso. */
    protected function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return redirect(PageUrl::for(request()));
    }
}
