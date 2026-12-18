<?php

use App\Actions\CreateGroup;
use App\Actions\DrawGroup;
use App\Actions\GroupDetails;

const SHARE_TITLE = '<meta property="og:title" content="%s">';

function groupWith(string $name = 'Firma', ?int $giftCents = 8000, ?string $password = null): object
{
    $details = new GroupDetails($name, '2030-12-23', giftValueCents: $giftCents);

    return app(CreateGroup::class)->handle($details, $password);
}

function ogTitle(string $title): string
{
    return sprintf(SHARE_TITLE, e($title));
}

test('organizador tem título, descrição e imagem próprios, sem og:url', function () {
    $created = groupWith();

    $this->get("/o/{$created->adminToken}")
        ->assertOk()
        ->assertSee(ogTitle('Firma · Painel do organizador'), false)
        ->assertSee('Link secreto de quem organiza. Guarde e não compartilhe: ele dá acesso ao painel do grupo.', false)
        ->assertSee(asset('/images/share/organizador.png'), false)
        ->assertSee('<meta property="og:image:width" content="1200">', false)
        ->assertSee('<meta property="og:image:height" content="630">', false)
        ->assertSee('<meta property="og:image:type" content="image/png">', false)
        ->assertSee('<meta property="og:locale" content="pt_BR">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
        ->assertDontSee('og:url', false)
        ->assertSeeInOrder(['<title', 'Firma · Painel do organizador</title>'], false);
});

test('participante muda de texto antes e depois do sorteio, sem og:url', function () {
    $created = groupWith();
    [$ana] = joinMany($created->group, 'Ana', 'Bia', 'Caio');

    $this->get("/p/{$ana->token}")
        ->assertOk()
        ->assertSee(ogTitle('Firma · Seu link pessoal'), false)
        ->assertSee('Monte sua lista de desejos enquanto o sorteio não sai. Este link é só seu: não compartilhe.', false)
        ->assertSee(asset('/images/share/participante.png'), false)
        ->assertDontSee('og:url', false);

    app(DrawGroup::class)->handle($created->group->refresh());

    $this->get("/p/{$ana->token}")
        ->assertOk()
        ->assertSee(ogTitle('Firma · Seu amigo secreto já saiu'), false)
        ->assertSee('Abra o envelope e descubra quem você tirou. Este link é só seu: não compartilhe.', false)
        ->assertDontSee('og:url', false);
});

test('convite aberto mostra troca, valor e código', function () {
    $code = groupWith()->group->code;

    $this->get("/entrar/{$code}")
        ->assertOk()
        ->assertSee(ogTitle('Convite: Firma'), false)
        ->assertSee("Troca em 23/12, presentes de até R\$ 80. Entre no amigo secreto com o código {$code}.", false)
        ->assertSee(asset('/images/share/convite.png'), false)
        ->assertSee('<meta property="og:url" content="'.route('join.show', $code).'">', false);
});

test('convite sem valor omite o valor, e centavos aparecem', function () {
    $semValor = groupWith(giftCents: null)->group->code;
    $this->get("/entrar/{$semValor}")->assertSee("Troca em 23/12. Entre no amigo secreto com o código {$semValor}.", false);

    $comCentavos = groupWith(giftCents: 123450)->group->code;
    $this->get("/entrar/{$comCentavos}")->assertSee('presentes de até R$ 1.234,50', false);
});

test('convite de grupo com senha mostra só o nome', function () {
    $code = groupWith(password: 'segredo123')->group->code;

    $this->get("/entrar/{$code}")
        ->assertOk()
        ->assertSee(ogTitle('Convite: Firma'), false)
        ->assertSee("Entre no amigo secreto com o código {$code}.", false)
        ->assertDontSee('Troca em', false)
        ->assertDontSee('presentes de até', false);
});

test('convite de grupo que não aceita mais entradas diz que encerrou', function () {
    $created = groupWith();
    joinMany($created->group, 'Ana', 'Bia', 'Caio');
    app(DrawGroup::class)->handle($created->group->refresh());

    $this->get("/entrar/{$created->group->code}")
        ->assertOk()
        ->assertSee(ogTitle('Convite: Firma'), false)
        ->assertSee('As entradas deste grupo estão encerradas.', false)
        ->assertDontSee('Troca em', false);
});

test('nome do grupo com aspas e HTML sai escapado em todas as tags', function () {
    $name = '"><script>alert(1)</script> & Cia';
    $created = groupWith($name);
    [$ana] = joinMany($created->group, 'Ana');

    foreach (["/o/{$created->adminToken}", "/p/{$ana->token}", "/entrar/{$created->group->code}"] as $url) {
        $html = $this->get($url)->assertOk()->getContent();
        $head = substr($html, 0, strpos($html, '</head>'));

        expect($head)->not->toContain('<script>alert(1)</script>')
            ->and($head)->toContain('&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt; &amp; Cia');
    }
});

test('código ou token inválido e demais páginas usam a prévia padrão', function (string $url) {
    $this->get($url)
        ->assertSee(ogTitle('Caixa Secreta'), false)
        ->assertSee('Amigo secreto da turma, sorteado em segundos. Só o seu link mostra quem você tirou.', false)
        ->assertSee(asset('/images/share/convite.png'), false)
        ->assertDontSee('Convite:', false);
})->with([
    'código inexistente' => '/entrar/XXXXXX',
    'entrar sem código' => '/entrar',
    'home' => '/',
    'privacidade' => '/privacidade',
]);

test('páginas públicas padrão levam og:url, e links com token inválido não', function () {
    $this->get('/')->assertSee('og:url', false);
    $this->get('/entrar/XXXXXX')->assertSee('og:url', false);

    foreach (['/o/', '/p/'] as $prefix) {
        $this->get($prefix.str_repeat('a', 43))->assertNotFound()
            ->assertDontSee('og:url', false)
            ->assertDontSee('Painel do organizador', false)
            ->assertDontSee('Seu link pessoal', false);
    }
});

test('nenhum nome de participante aparece nas tags, antes ou depois do sorteio', function () {
    $created = groupWith();
    $joined = joinMany($created->group, 'Zeferino', 'Ximenes', 'Valquíria');
    $urls = ["/o/{$created->adminToken}", "/entrar/{$created->group->code}", ...array_map(fn ($j) => "/p/{$j->token}", $joined)];

    $headOf = function (string $url): string {
        $html = $this->get($url)->getContent();

        return substr($html, 0, strpos($html, '</head>'));
    };

    foreach ([false, true] as $drawn) {
        if ($drawn) {
            app(DrawGroup::class)->handle($created->group->refresh());
        }
        foreach ($urls as $url) {
            expect($headOf($url))->not->toContain('Zeferino')->not->toContain('Ximenes')->not->toContain('Valquíria');
        }
    }
});

test('a prévia não mexe nos cabeçalhos de segurança', function () {
    $created = groupWith();

    $this->get("/o/{$created->adminToken}")
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertHeaderContains('Cache-Control', 'no-store');
});
