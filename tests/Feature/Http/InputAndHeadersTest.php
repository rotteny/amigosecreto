<?php

use App\Models\Participant;
use App\Models\Wish;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->created = createGroup(password: 'segredo');
});

function joinInput(string $code, array $changes = []): array
{
    return [
        'code' => $code, 'name' => 'Ana', 'password' => 'segredo', ...$changes,
    ];
}

test('entrada inválida volta com erro no campo certo', function (array $changes, string $field, string $message) {
    $code = $this->created->group->code;

    $this->post('/entrar', joinInput($code, $changes))
        ->assertRedirect("/entrar/{$code}")
        ->assertSessionHasErrors([$field => $message]);
    expect(Participant::query()->count())->toBe(0);
})->with([
    'senha errada' => [['password' => 'errada'], 'password', 'Senha do grupo incorreta.'],
    'sem nome' => [['name' => '  '], 'name', 'O campo nome é obrigatório.'],
]);

test('segredos e dados pessoais não vão para a sessão quando há erro', function () {
    $this->post('/entrar', joinInput($this->created->group->code, ['name' => '']))->assertSessionMissing('_old_input');
    $this->post('/entrar', joinInput($this->created->group->code, ['password' => 'errada']))->assertSessionMissing('_old_input');

    expect(json_encode(session()->all()))->not->toContain('segredo')->not->toContain('errada');
});

test('texto que não é UTF-8 é recusado', function () {
    $this->post('/entrar', joinInput($this->created->group->code, ['name' => "Ana\xff"]))->assertBadRequest();
});

test('valores em lista no lugar de texto não quebram a entrada', function () {
    $this->post('/entrar', ['code' => ['a'], 'name' => ['b'], 'password' => ['d']])
        ->assertRedirect('/entrar')->assertSessionHasErrors(['code', 'name', 'password']);
});

test('dados do grupo são validados', function () {
    $this->post('/grupos', [
        'name' => '', 'gift_value_cents' => -1,
        'event_date' => today()->subDay()->toDateString(), 'join_deadline' => today()->addYear()->toDateString(), 'password' => 'abc',
    ])->assertRedirect('/')->assertSessionHasErrors([
        'name', 'gift_value_cents', 'join_deadline', 'password', 'event_date' => 'A data do evento não pode estar no passado.',
    ]);
});

test('link de desejo só aceita http e https', function (mixed $link) {
    [$ana] = joinWithPassword($this->created->group->code);

    $this->post("/p/{$ana}/desejos", ['title' => 'Livro', 'links' => [$link]])->assertSessionHasErrors('links.0');
    expect(Wish::query()->count())->toBe(0);
})->with(['javascript:alert(1)', 'JaVaScRiPt://loja.example/%0aalert(1)', 'data:text/html,x', 'ftp://loja.example', '//loja.example', 'texto', [['https://loja.example']]]);

/** @return array{string} token */
function joinWithPassword(string $code): array
{
    $location = test()->post('/entrar', joinInput($code))->headers->get('Location');

    return [basename((string) $location)];
}

test('no máximo cinco links por desejo', function () {
    [$ana] = joinWithPassword($this->created->group->code);

    $this->post("/p/{$ana}/desejos", ['title' => 'Livro', 'links' => array_fill(0, 6, 'https://loja.example')])->assertSessionHasErrors('links');
});

test('todas as respostas saem com os cabeçalhos de proteção', function (string $path, int $status) {
    [$ana] = joinWithPassword($this->created->group->code);
    $response = $this->get(strtr($path, ['{admin}' => $this->created->adminToken, '{ana}' => $ana]))->assertStatus($status);

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Referrer-Policy'))->toBe('no-referrer')
        ->and($response->headers->get('X-Robots-Tag'))->toContain('noindex')
        ->and($response->headers->get('Content-Security-Policy'))
        ->toContain("default-src 'self'")->toContain("frame-ancestors 'none'")
        ->toMatch("/script-src 'self' 'nonce-[A-Za-z0-9]+';/");
})->with([['/o/{admin}', 200], ['/p/{ana}', 200], ['/p/nada', 404], ['/entrar', 200]]);

test('a página inicial pode ser indexada', function () {
    $this->get('/')->assertHeaderMissing('X-Robots-Tag')->assertHeader('Referrer-Policy', 'no-referrer');
});

test('erros HTTP mostram a página Error', function (int $status) {
    Route::get('/_erro', fn () => abort($status))->middleware('web');

    $this->get('/_erro')->assertStatus($status)
        ->assertInertia(fn ($page) => $page->component('Error')->where('status', $status));
})->with([403, 404, 419, 429]);

test('erro interno só mostra a página Error fora do modo debug', function () {
    Exceptions::fake();
    config(['app.debug' => false]);
    Route::get('/_erro', fn () => throw new LogicException('detalhe interno'))->middleware('web');

    $response = $this->get('/_erro')->assertInternalServerError()
        ->assertInertia(fn ($page) => $page->component('Error')->where('status', 500));
    expect($response->getContent())->not->toContain('detalhe interno');
});

test('há limite de tentativas por rota', function (string $method, string $path, int $limit) {
    [$ana] = joinWithPassword($this->created->group->code);
    $path = str_replace('{ana}', $ana, $path);

    for ($attempt = 0; $attempt < $limit; $attempt++) {
        expect($this->call($method, $path)->getStatusCode())->not->toBe(429);
    }

    $this->call($method, $path)->assertTooManyRequests()->assertInertia(fn ($page) => $page->component('Error')->where('status', 429));
})->with([
    'criar grupo' => ['POST', '/grupos', 5],
    'consultar código' => ['GET', '/entrar/ABCDEF', 60],
    'mensagens' => ['POST', '/p/{ana}/mensagens', 20],
]);

test('a entrada tem limite por IP', function () {
    for ($attempt = 0; $attempt < 30; $attempt++) {
        $this->post('/entrar')->assertRedirect();
    }

    $this->post('/entrar')->assertTooManyRequests();
});
