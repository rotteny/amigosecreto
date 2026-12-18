<?php

use App\Models\Group;
use App\Models\Participant;

test('cinco pessoas: criar, entrar, sortear, revelar, conversar e confirmar', function () {
    $adminUrl = $this->post('/grupos', [
        'name' => 'Firma', 'gift_value_cents' => 5000, 'location' => 'Sala 2',
        'event_date' => today()->addWeek()->toDateString(), 'password' => 'segredo',
    ])->assertRedirect()->headers->get('Location');
    $code = Group::query()->sole()->code;

    $this->get('/entrar/'.strtolower($code))->assertInertia(fn ($page) => $page
        ->component('groups/Join')
        ->where('code', $code)
        ->where('group', ['name' => 'Firma', 'has_password' => true, 'joinable' => true, 'reason' => null]));

    $urls = [];
    foreach (['Ana', 'Bia', 'Caio', 'Duda', 'Eva'] as $index => $name) {
        $this->flushSession();
        $pin = "00000{$index}";
        $urls[$name] = $this->post('/entrar', [
            'code' => $code, 'name' => $name, 'password' => 'segredo', 'pin' => $pin, 'pin_confirmation' => $pin,
        ])->assertSessionHasNoErrors()->headers->get('Location');

        $this->get($urls[$name])->assertInertia(fn ($page) => $page
            ->component('participant/Show')
            ->where('just_joined', true)
            ->where('personal_url', $urls[$name])
            ->where('receiving', null)
            ->where('vault', ['open' => false, 'match' => null]));
        $this->get($urls[$name])->assertInertia(fn ($page) => $page->where('just_joined', false));

        $this->post("{$urls[$name]}/desejos", ['title' => "Desejo de {$name}", 'links' => ['https://loja.example/1', '']])
            ->assertRedirect($urls[$name]);
        $this->put("{$urls[$name]}/entrega", ['address' => "Rua {$name}", 'delivery_notes' => 'Sem interfone'])
            ->assertRedirect($urls[$name]);
    }

    $this->flushSession();
    $this->post("{$adminUrl}/sorteio")->assertRedirect($adminUrl);
    $this->get($adminUrl)->assertInertia(fn ($page) => $page
        ->component('organizer/Show')
        ->where('group.drawn', true)->where('group.locked', true)->where('group.participants_count', 5)
        ->where('participants.0.wishes_count', 1)->where('participants.0.has_address', true)
        ->missing('participants.0.address')
        ->hasFlash('toast.type', 'success'));

    $matches = [];
    foreach (array_keys($urls) as $index => $name) {
        $this->flushSession();
        $this->post("{$urls[$name]}/cofre", ['pin' => "00000{$index}"])->assertRedirect($urls[$name])->assertSessionHasNoErrors();
        $match = $this->get($urls[$name])->inertiaProps('vault.match');
        $matches[$name] = $match['name'];

        expect($match['name'])->not->toBe($name)
            ->and($match['address'])->toBe("Rua {$match['name']}")
            ->and($match['delivery_notes'])->toBe('Sem interfone')
            ->and($match['wishes'][0]['title'])->toBe("Desejo de {$match['name']}")
            ->and($match['wishes'][0]['links'])->toBe(['https://loja.example/1'])
            ->and($match['gift'])->toBe(['status' => 'none', 'tracking_code' => null]);

        $this->post("{$urls[$name]}/mensagens", ['side' => 'giver', 'body' => "Oi, {$match['name']}"])->assertRedirect($urls[$name]);
        $this->put("{$urls[$name]}/presente", ['status' => 'shipped', 'tracking_code' => 'BR1'])->assertRedirect($urls[$name]);
    }
    expect(array_unique($matches))->toHaveCount(5);

    foreach ($urls as $name => $url) {
        $this->flushSession();
        $receiving = $this->get($url)->inertiaProps('receiving');
        expect($receiving['gift'])->toBe(['status' => 'shipped', 'tracking_code' => 'BR1'])
            ->and($receiving['messages'])->toHaveCount(1)
            ->and(array_keys($receiving['messages'][0]))->toBe(['id', 'side', 'body', 'created_at'])
            ->and($receiving['messages'][0]['side'])->toBe('giver')
            ->and($receiving['messages'][0]['body'])->toBe("Oi, {$name}");

        $this->post("{$url}/mensagens", ['side' => 'receiver', 'body' => 'Obrigado'])->assertRedirect($url);
        $this->put("{$url}/recebido")->assertRedirect($url);
        expect($this->get($url)->inertiaProps('receiving.gift.status'))->toBe('received');
    }

    expect(Participant::query()->count())->toBe(5);
});
