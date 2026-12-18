<?php

namespace App\Http\Requests;

class WishRequest extends PageRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'links' => ['array', 'list', 'max:5'],
            'links.*' => ['string', 'max:2048', 'url:http,https'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['links.*.url' => 'O link deve começar com http:// ou https:// e ser válido.'];
    }

    /** @return array{title: string, description: string|null, links: list<string>} */
    public function wish(): array
    {
        return [
            'title' => $this->validated('title'),
            'description' => $this->validated('description'),
            'links' => $this->validated('links'),
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $links = $this->input('links') ?? [];

        // Campo de link deixado em branco no formulário não é erro.
        $this->merge(['links' => is_array($links) ? array_values(array_filter($links, filled(...))) : $links]);
    }
}
