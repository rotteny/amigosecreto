<?php

namespace App\Http\Requests;

use App\Support\PageUrl;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

abstract class PageRequest extends FormRequest
{
    /** Versão do sorteio que a tela mostrava; ação de uma tela antiga é recusada. */
    public const array DRAW_VERSION_RULES = ['required', 'integer', 'min:0'];

    public function drawVersion(): int
    {
        return (int) $this->validated('draw_version');
    }

    protected function prepareForValidation(): void
    {
        // Texto que não é UTF-8 passaria na validação e quebraria o JSON de todas as páginas do grupo.
        abort_unless(mb_check_encoding($this->all(), 'UTF-8'), Response::HTTP_BAD_REQUEST);
    }

    /** Volta só com os erros: o que foi digitado (senha, endereço) nunca vai para a sessão. */
    protected function failedValidation(Validator $validator): void
    {
        throw new ValidationException($validator, redirect(PageUrl::for($this))->withErrors($validator));
    }
}
