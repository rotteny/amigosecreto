<?php

use App\Actions\DrawGroup;
use App\Actions\UndoDraw;
use App\Models\Message;
use App\Models\Participant;
use App\Support\PinAttempts;
use App\Support\VaultSession;

beforeEach(function () {
    $this->created = createGroup();
    $this->joined = joinMany($this->created->group, 'Ana', 'Bia', 'Caio', 'Duda', 'Eva');
    [$this->ana, $this->bia] = $this->joined;
    app(DrawGroup::class)->handle($this->created->group);
});

test('PIN errado vira erro do campo e mantém o cofre fechado', function () {
    openVaultOf($this->ana, '000000')->assertRedirect("/p/{$this->ana->token}")->assertSessionHasErrors(['pin' => 'PIN incorreto.']);

    expect(participantProps($this->ana)['vault']['open'])->toBeFalse();
});

test('depois de cinco erros nem o PIN certo abre, e só para aquela pessoa', function () {
    foreach (range(1, PinAttempts::MAX_ERRORS) as $_) {
        openVaultOf($this->ana, '000000');
        openVaultOf($this->bia)->assertSessionHasNoErrors();
    }

    openVaultOf($this->ana);
    $blocked = participantProps($this->ana);
    expect($blocked['errors']['pin'])->toContain('Muitas tentativas')
        ->and($blocked['vault']['open'])->toBeFalse()
        ->and(participantProps($this->bia)['vault']['open'])->toBeTrue();

    $this->travel(PinAttempts::WINDOW_SECONDS + 1)->seconds();
    openVaultOf($this->ana)->assertSessionHasNoErrors();
    expect(participantProps($this->ana)['vault']['open'])->toBeTrue();
});

test('acertar o PIN não zera os erros já contados', function () {
    foreach (range(1, PinAttempts::MAX_ERRORS - 1) as $_) {
        openVaultOf($this->ana, '000000');
    }
    openVaultOf($this->ana)->assertSessionHasNoErrors();
    openVaultOf($this->ana, '000000');

    openVaultOf($this->ana);
    expect(participantProps($this->ana)['errors']['pin'])->toContain('Muitas tentativas');
});

test('o cofre fecha sozinho em 30 minutos, sem renovar com o uso', function () {
    openVaultOf($this->ana);
    $this->travel(VaultSession::TTL_MINUTES - 1)->minutes();
    expect(participantProps($this->ana)['vault']['open'])->toBeTrue();

    $this->travel(1)->minutes();
    expect(participantProps($this->ana)['vault'])->toBe(['open' => false, 'match' => null]);
});

test('fechar o cofre esconde o par e limpa o histórico do navegador', function () {
    openVaultOf($this->ana);
    $this->delete("/p/{$this->ana->token}/cofre")->assertRedirect("/p/{$this->ana->token}");

    $page = $this->get("/p/{$this->ana->token}")->inertiaPage();
    expect($page['props']['vault']['open'])->toBeFalse()
        ->and($page['clearHistory'])->toBeTrue()
        ->and($page['encryptHistory'])->toBeTrue();
});

test('refazer ou desfazer o sorteio invalida o cofre aberto', function (Closure $change) {
    openVaultOf($this->ana);
    $change($this->created->group);

    $this->post("/p/{$this->ana->token}/mensagens", ['side' => 'giver', 'body' => 'Oi'])->assertRedirect();
    $this->put("/p/{$this->ana->token}/presente", ['status' => 'bought'])->assertRedirect();

    expect(participantProps($this->ana)['vault'])->toBe(['open' => false, 'match' => null])
        ->and(Message::query()->count())->toBe(0)
        ->and(Participant::query()->where('gift_status', '!=', 'none')->count())->toBe(0);
})->with([
    'refazer' => [fn ($group) => app(DrawGroup::class)->handle($group)],
    'desfazer' => [fn ($group) => app(UndoDraw::class)->handle($group)],
    'desfazer e sortear de novo' => [function ($group) {
        app(UndoDraw::class)->handle($group);
        app(DrawGroup::class)->handle($group);
    }],
]);

test('mensagem de quem presenteia e status do presente exigem cofre aberto', function () {
    $this->post("/p/{$this->ana->token}/mensagens", ['side' => 'giver', 'body' => 'Oi'])->assertRedirect("/p/{$this->ana->token}");
    expect($this->get("/p/{$this->ana->token}")->inertiaPage()['flash']['toast'])
        ->toBe(['type' => 'error', 'message' => 'Abra o cofre com o seu PIN para continuar.']);

    $this->put("/p/{$this->ana->token}/presente", ['status' => 'bought'])->assertRedirect();

    expect(Message::query()->count())->toBe(0)
        ->and(Participant::query()->where('gift_status', '!=', 'none')->count())->toBe(0);
});

test('depois de confirmado o recebimento, quem presenteia não muda o status', function () {
    openVaultOf($this->ana);
    $receiverName = participantProps($this->ana)['vault']['match']['name'];
    $receiver = collect($this->joined)->first(fn ($one) => $one->participant->name === $receiverName);
    $this->put("/p/{$receiver->token}/recebido")->assertRedirect();

    $this->put("/p/{$this->ana->token}/presente", ['status' => 'bought'])->assertRedirect();
    expect($receiver->participant->fresh()->gift_status->value)->toBe('received');
});

test('quem presenteia não pode marcar como recebido', function () {
    openVaultOf($this->ana);

    $this->put("/p/{$this->ana->token}/presente", ['status' => 'received'])->assertSessionHasErrors('status');
});

test('antes do sorteio não há conversa, presente nem cofre', function () {
    app(UndoDraw::class)->handle($this->created->group);

    $this->post("/p/{$this->ana->token}/mensagens", ['side' => 'receiver', 'body' => 'Oi'])->assertRedirect();
    $this->put("/p/{$this->ana->token}/recebido")->assertRedirect();
    openVaultOf($this->ana)->assertRedirect();

    expect(Message::query()->count())->toBe(0)
        ->and($this->ana->participant->fresh()->gift_status->value)->toBe('none')
        ->and(participantProps($this->ana)['receiving'])->toBeNull();
});
