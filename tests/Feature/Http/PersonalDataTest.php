<?php

use App\Actions\AddExclusion;
use App\Actions\DrawGroup;
use App\Actions\UndoDraw;
use App\Models\Group;
use App\Models\Participant;
use App\Models\Wish;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->created = createGroup();
    $this->joined = joinMany($this->created->group, 'Ana', 'Bia', 'Caio', 'Duda', 'Eva');
    [$this->ana, $this->bia] = $this->joined;

    foreach ($this->joined as $one) {
        $name = $one->participant->name;
        $one->participant->update(['address' => "Endereco-{$name}", 'delivery_notes' => "Nota-{$name}"]);
        Wish::factory()->for($one->participant)->create(['title' => "Desejo-{$name}", 'description' => "Descricao-{$name}", 'links' => ["https://loja.example/{$name}"]]);
    }
});

/** Sorteia e faz todo mundo mandar as duas mensagens possíveis e enviar o presente. */
function drawAndExchange(Group $group, array $joined): void
{
    app(DrawGroup::class)->handle($group);

    foreach ($joined as $one) {
        test()->post("/p/{$one->token}/mensagens", ['side' => 'giver', 'body' => "Presente-de-{$one->participant->name}"])->assertRedirect();
        test()->post("/p/{$one->token}/mensagens", ['side' => 'receiver', 'body' => "Resposta-de-{$one->participant->name}"])->assertRedirect();
        test()->put("/p/{$one->token}/presente", ['status' => 'shipped', 'tracking_code' => "Rastreio-de-{$one->participant->name}"])->assertRedirect();
    }
}

function everyStoredValue(): string
{
    return collect(Schema::getTableListing(schemaQualified: false))
        ->flatMap(fn (string $table) => DB::table($table)->get()->flatMap(fn (object $row) => array_map(strval(...), array_values((array) $row))))
        ->implode("\n");
}

test('o banco não guarda em claro nome, desejo, endereço, mensagem nem dados do grupo', function () {
    Group::query()->sole()->update(['name' => 'Grupo-Secreto', 'rules' => 'Regra-Secreta', 'location' => 'Local-Secreto']);
    drawAndExchange($this->created->group, $this->joined);
    $stored = everyStoredValue();

    foreach (['Endereco-', 'Nota-', 'Desejo-', 'Descricao-', 'loja.example', 'Presente-de-', 'Resposta-de-', 'Rastreio-de-', 'Grupo-Secreto', 'Regra-Secreta', 'Local-Secreto'] as $text) {
        expect($stored)->not->toContain($text);
    }

    foreach (DB::table('participants')->get() as $row) {
        expect($row->name)->not->toContain('Ana')->and(decrypt($row->name, false))->toBeIn(['Ana', 'Bia', 'Caio', 'Duda', 'Eva'])
            ->and($row->name_key)->not->toBe(hash('sha256', mb_strtolower(decrypt($row->name, false))))
            ->and($row->created_at)->toEndWith('00:00:00')
            ->and($row->id)->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-4/');
    }
});

test('o mesmo nome gera chaves diferentes em grupos diferentes', function () {
    [$other] = joinMany(createGroup()->group, 'Ana');

    expect($other->participant->name_key)->not->toBe($this->ana->participant->name_key);
});

test('o arquivo de dados traz só o que é da própria pessoa e não aponta o par', function () {
    drawAndExchange($this->created->group, $this->joined);
    $response = $this->get("/p/{$this->ana->token}/meus-dados")->assertOk()->assertDownload('meus-dados.json');
    $body = $response->getContent();
    $giverName = Participant::query()->findOrFail(array_search($this->ana->participant->id, realPairs(...$this->joined), true))->name;

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->json('nome'))->toBe('Ana')
        ->and($response->json('desejos'))->toBe([['titulo' => 'Desejo-Ana', 'descricao' => 'Descricao-Ana', 'links' => ['https://loja.example/Ana']]])
        ->and($response->json('entrega.endereco'))->toBe('Endereco-Ana')
        ->and(array_column($response->json('conversa_com_quem_me_tirou'), 'lado'))->toEqualCanonicalizing(['giver', 'receiver'])
        ->and(array_keys($response->json('conversa_com_quem_me_tirou.0')))->toBe(['lado', 'texto'])
        ->and($body)->not->toContain('Presente-de-Ana')->not->toContain(today()->toDateString());

    foreach (Participant::query()->get() as $one) {
        expect($body)->not->toContain($one->id);

        if ($one->name !== 'Ana') {
            expect($body)->not->toContain("Endereco-{$one->name}")->not->toContain("Desejo-{$one->name}")->not->toContain("Resposta-de-{$one->name}");
        }
    }
    expect($body)->toContain("Presente-de-{$giverName}");
});

test('antes do sorteio, apagar os dados tira a pessoa do grupo', function () {
    app(AddExclusion::class)->handle($this->created->group, $this->ana->participant->id, $this->bia->participant->id);

    $this->delete("/p/{$this->ana->token}")->assertRedirect('/');

    expect(Participant::query()->count())->toBe(4)
        ->and(Wish::query()->count())->toBe(4)
        ->and($this->created->group->exclusions()->count())->toBe(0);
    $this->get("/p/{$this->ana->token}")->assertNotFound();
});

test('depois do sorteio, só quem tirou a pessoa percebe que ela apagou os dados', function () {
    drawAndExchange($this->created->group, $this->joined);
    $pairs = realPairs(...$this->joined);
    $giverId = array_search($this->ana->participant->id, $pairs, true);
    $bystanders = array_filter($this->joined, fn ($one) => ! in_array($one->participant->id, [$this->ana->participant->id, $giverId], true));
    $read = fn (): array => [
        'organizador' => organizerProps($this->created),
        'participantes' => array_map(fn ($one) => [participantProps($one), revealMatch($one->token)], $bystanders),
    ];
    expect(array_map(fn ($one) => $one->participant->id, $bystanders))->toContain($pairs[$this->ana->participant->id]);
    $before = $read();

    $this->delete("/p/{$this->ana->token}")->assertRedirect("/p/{$this->ana->token}");
    $this->flushSession();

    expect($read())->toBe($before);

    $me = participantProps($this->ana);
    expect($me['me'])->toBe(['name' => 'Ana', 'wishes' => [], 'address' => null, 'delivery_notes' => null])
        ->and($me['receiving']['messages'])->toBe([])
        ->and($me['receiving']['gift']['tracking_code'])->toBeNull()
        ->and(revealMatch($this->ana->token)['name'])->not->toBeNull()
        ->and($this->ana->participant->fresh()->left)->toBeTrue();
});

test('quem apagou os dados sai de vez quando o sorteio é desfeito ou refeito', function (string $action) {
    app(DrawGroup::class)->handle($this->created->group);
    $this->delete("/p/{$this->ana->token}")->assertRedirect();

    app($action)->handle($this->created->group);

    expect($this->created->group->participants()->get()->pluck('name')->sort()->values()->all())->toBe(['Bia', 'Caio', 'Duda', 'Eva']);
})->with([UndoDraw::class, DrawGroup::class]);

test('apagar os dados encerra a sessão', function () {
    $this->withSession(['qualquer' => 'coisa'])->delete("/p/{$this->ana->token}")->assertRedirect('/')->assertSessionMissing('qualquer');
});

test('apagar o grupo não deixa nada em tabela nenhuma e não toca em outro grupo', function () {
    $other = createGroup();
    joinMany($other->group, 'Zeca');
    app(AddExclusion::class)->handle($this->created->group, $this->ana->participant->id, $this->bia->participant->id);
    drawAndExchange($this->created->group, $this->joined);

    $this->delete("/o/{$this->created->adminToken}")->assertRedirect('/');

    expect(Group::query()->sole()->is($other->group))->toBeTrue()
        ->and(Participant::query()->sole()->name)->toBe('Zeca');

    $this->delete("/o/{$other->adminToken}")->assertRedirect('/');
    foreach (['groups', 'participants', 'exclusions', 'wishes', 'messages'] as $table) {
        expect(DB::table($table)->count())->toBe(0);
    }
});

test('o nome pode ser corrigido antes do sorteio, sem repetir o de outra pessoa', function () {
    $url = "/p/{$this->ana->token}";

    $this->put("{$url}/nome", ['name' => ' bia '])->assertRedirect($url)->assertSessionHasErrors('name');
    $this->put("{$url}/nome", ['name' => 'ANA'])->assertSessionHasNoErrors();
    $this->put("{$url}/nome", ['name' => 'Ana  Maria'])->assertSessionHasNoErrors();
    expect($this->ana->participant->fresh()->name)->toBe('Ana Maria');

    app(DrawGroup::class)->handle($this->created->group);
    $this->put("{$url}/nome", ['name' => 'Outra'])->assertRedirect($url);
    expect($this->ana->participant->fresh()->name)->toBe('Ana Maria');
});

test('a página de privacidade mostra o contato configurado', function (?string $contact) {
    config(['amigosecreto.privacy_contact' => $contact]);

    $this->get('/privacidade')->assertOk()->assertInertia(fn ($page) => $page->component('Privacy')->where('contact', $contact));
})->with(['privacidade@example.com', null]);

test('o SQLite sobrescreve o que é apagado', function () {
    expect(DB::selectOne('PRAGMA secure_delete')->secure_delete)->toBe(1);
});
