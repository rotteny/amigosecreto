<?php

use App\Actions\DrawGroup;
use App\Actions\OpenVault;
use App\Models\Participant;
use App\Models\Wish;
use Illuminate\Support\Arr;

beforeEach(function () {
    $this->created = createGroup();
    $this->joined = joinMany($this->created->group, 'Ana', 'Bia', 'Caio', 'Duda', 'Eva');

    foreach ($this->joined as $one) {
        $one->participant->update(['address' => "Endereco-{$one->participant->name}", 'delivery_notes' => "Nota-{$one->participant->name}"]);
        Wish::factory()->for($one->participant)->create(['title' => "Desejo-{$one->participant->name}"]);
    }

    app(DrawGroup::class)->handle($this->created->group);
});

/** @return array<string, string> quem cada pessoa tirou, direto do cofre, sem passar pela sessão */
function realPairs(array $joined): array
{
    return Arr::mapWithKeys($joined, fn ($one) => [
        $one->participant->id => app(OpenVault::class)->handle($one->participant->fresh(), $one->token, TEST_PIN)->receiver->id,
    ]);
}

function withoutDrawVersion(array $props): array
{
    Arr::forget($props, 'group.draw_version');

    return $props;
}

test('com o cofre fechado, nenhuma página muda quando os pares mudam', function () {
    $read = fn (): array => [
        'organizador' => withoutDrawVersion(organizerProps($this->created)),
        'participantes' => array_map(fn ($one) => withoutDrawVersion(participantProps($one)), $this->joined),
        'home' => $this->get('/')->inertiaProps(),
        'entrar' => $this->get("/entrar/{$this->created->group->code}")->inertiaProps(),
    ];

    $pairs = realPairs($this->joined);
    $pages = $read();

    do {
        app(DrawGroup::class)->handle($this->created->group);
    } while (array_intersect_assoc(realPairs($this->joined), $pairs) !== []);

    expect($read())->toBe($pages);
});

test('com o cofre fechado, a página só traz dados da própria pessoa', function () {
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

test('o cofre aberto numa sessão não abre o de outra pessoa nem o do organizador', function () {
    [$ana, $bia] = $this->joined;
    openVaultOf($ana);

    expect(participantProps($ana)['vault']['open'])->toBeTrue()
        ->and(participantProps($bia)['vault'])->toBe(['open' => false, 'match' => null])
        ->and(json_encode(organizerProps($this->created)))->not->toContain('Endereco-');
});

test('sorteio, erro de PIN e revelação não devolvem o par na própria resposta', function () {
    [$ana] = $this->joined;
    $receiverId = realPairs($this->joined)[$ana->participant->id];
    $receiver = Participant::query()->findOrFail($receiverId);

    $responses = [
        $this->post("/o/{$this->created->adminToken}/sorteio"),
        openVaultOf($ana, '999999'),
        openVaultOf($ana),
    ];

    foreach ($responses as $response) {
        $response->assertRedirect();
        $everything = $response->getContent().$response->headers;
        expect($everything)->not->toContain($receiver->id)->not->toContain("Endereco-{$receiver->name}");
    }
});
