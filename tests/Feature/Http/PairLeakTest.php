<?php

use App\Actions\DrawGroup;
use App\Actions\UndoDraw;
use App\Models\Participant;
use App\Models\Wish;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    $this->created = createGroup();
    $this->joined = joinMany($this->created->group, 'Ana', 'Bia', 'Caio', 'Duda', 'Eva');

    foreach ($this->joined as $one) {
        $one->participant->update(['address' => "Endereco-{$one->participant->name}", 'delivery_notes' => "Nota-{$one->participant->name}"]);
        Wish::factory()->for($one->participant)->create(['title' => "Desejo-{$one->participant->name}"]);
    }

    app(DrawGroup::class)->handle($this->created->group);
});

function withoutDrawVersion(array $props): array
{
    Arr::forget($props, 'group.draw_version');

    return $props;
}

test('sem pedir a revelação, nenhuma página muda quando os pares mudam', function () {
    $read = fn (): array => [
        'organizador' => withoutDrawVersion(organizerProps($this->created)),
        'participantes' => array_map(fn ($one) => withoutDrawVersion(participantProps($one)), $this->joined),
        'home' => $this->get('/')->inertiaProps(),
        'entrar' => $this->get("/entrar/{$this->created->group->code}")->inertiaProps(),
    ];

    $pairs = realPairs(...$this->joined);
    $pages = $read();

    do {
        app(DrawGroup::class)->handle($this->created->group);
    } while (array_intersect_assoc(realPairs(...$this->joined), $pairs) !== []);

    expect($read())->toBe($pages);
});

test('sem pedir a revelação, a página só traz dados da própria pessoa', function () {
    foreach ($this->joined as $one) {
        $body = $this->get("/p/{$one->token}")->assertOk()->getContent();

        foreach ($this->joined as $other) {
            expect($body)->not->toContain($other->participant->id)->not->toContain($other->participant->token_hash);

            if ($other !== $one) {
                $name = $other->participant->name;
                expect($body)->not->toContain("Endereco-{$name}")->not->toContain("Nota-{$name}")->not->toContain("Desejo-{$name}");
            }
        }
    }
});

test('o organizador recebe exatamente os campos do contrato', function () {
    $props = organizerProps($this->created);
    $body = $this->get("/o/{$this->created->adminToken}")->getContent();

    expect(array_keys(Arr::except($props, ['errors', 'name'])))
        ->toBe(['group', 'admin_url', 'join_url', 'min_participants', 'participants', 'exclusions', 'feasibility'])
        ->and(array_keys($props['participants'][0]))->toBe(['id', 'name', 'wishes_count', 'has_address'])
        ->and($body)->not->toContain('Endereco-')->not->toContain('Desejo-')->not->toContain('sealed')->not->toContain('gift_status');
});

test('a carga inicial não traz o par, e a revelação só traz quando é pedida', function () {
    [$ana] = $this->joined;
    $receiver = Participant::query()->findOrFail(realPairs(...$this->joined)[$ana->participant->id]);

    expect(participantProps($ana))->not->toHaveKey('match')
        ->and(revealMatch($ana->token))->toMatchArray(['name' => $receiver->name, 'address' => "Endereco-{$receiver->name}"])
        ->and(array_keys(revealMatch($ana->token)))->toBe(['name', 'wishes', 'address', 'delivery_notes', 'gift', 'messages'])
        ->and(participantProps($ana))->not->toHaveKey('match');
});

test('antes do sorteio a revelação é nula', function () {
    app(UndoDraw::class)->handle($this->created->group);

    expect(revealMatch($this->joined[0]->token))->toBeNull();
});

test('revelar, conversar e marcar o presente não deixam o par na sessão nem no cache', function () {
    [$ana] = $this->joined;
    $receiver = Participant::query()->findOrFail(realPairs(...$this->joined)[$ana->participant->id]);
    Cache::spy();

    revealMatch($ana->token);
    $this->post("/p/{$ana->token}/mensagens", ['draw_version' => 1, 'side' => 'giver', 'body' => 'Oi'])->assertRedirect();
    $this->put("/p/{$ana->token}/presente", ['draw_version' => 1, 'status' => 'bought'])->assertRedirect();

    expect($receiver->messages()->count())->toBe(1)
        ->and(json_encode(session()->all()))->not->toContain($receiver->id)->not->toContain($receiver->name);
    Cache::shouldNotHaveReceived('put');
});

test('sortear não devolve nenhum par na própria resposta', function () {
    $response = $this->post("/o/{$this->created->adminToken}/sorteio")->assertRedirect();

    foreach ($this->joined as $one) {
        expect($response->getContent().$response->headers)->not->toContain($one->participant->id);
    }
});
