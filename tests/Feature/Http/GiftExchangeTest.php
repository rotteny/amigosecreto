<?php

use App\Actions\DrawGroup;
use App\Actions\UndoDraw;
use App\Models\Message;
use App\Models\Participant;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->created = createGroup();
    $this->joined = joinMany($this->created->group, 'Ana', 'Bia', 'Caio', 'Duda', 'Eva');
    [$this->ana] = $this->joined;
    app(DrawGroup::class)->handle($this->created->group);
    $this->receiver = Participant::query()->findOrFail(realPairs($this->ana)[$this->ana->participant->id]);
    $this->receiverToken = collect($this->joined)->first(fn ($one) => $one->participant->is($this->receiver))->token;
});

test('a mensagem de quem presenteia chega a quem foi tirado, sem autor nem horário', function () {
    $this->travelTo(today()->setTime(15, 42, 7));
    $this->post("/p/{$this->ana->token}/mensagens", ['draw_version' => 1, 'side' => 'giver', 'body' => 'Qual o seu tamanho?'])->assertRedirect();
    $this->post("/p/{$this->receiverToken}/mensagens", ['draw_version' => 1, 'side' => 'receiver', 'body' => 'M'])->assertRedirect();

    $row = (array) DB::table('messages')->first();
    expect(Message::query()->pluck('receiver_id')->unique()->all())->toBe([$this->receiver->id])
        ->and(implode(' ', array_map(strval(...), $row)))->not->toContain('15:42')->not->toContain($this->ana->participant->id)
        ->and(array_column(revealMatch($this->ana->token)['messages'], 'body'))->toBe(['Qual o seu tamanho?', 'M'])
        ->and(revealMatch($this->ana->token)['messages'][0]['created_at'])->toBe(today()->toDateString());
});

test('os ids das mensagens não mostram a ordem em que foram escritas', function () {
    $messages = Message::factory()->for($this->receiver, 'receiver')->count(30)->create();
    $ids = $messages->pluck('id')->all();
    $sorted = $ids;
    sort($sorted);

    expect($ids)->not->toBe($sorted)
        ->and($this->receiver->messages()->orderBy('position')->pluck('id')->all())->toBe($ids);
});

test('depois de confirmado o recebimento, quem presenteia não muda o status', function () {
    $this->put("/p/{$this->ana->token}/presente", ['draw_version' => 1, 'status' => 'shipped', 'tracking_code' => 'BR1'])->assertRedirect();
    $this->put("/p/{$this->receiverToken}/recebido", ['draw_version' => 1])->assertRedirect();
    $this->put("/p/{$this->ana->token}/presente", ['draw_version' => 1, 'status' => 'bought'])->assertRedirect();

    expect($this->receiver->fresh()->gift_status->value)->toBe('received');
});

test('quem presenteia não pode marcar como recebido', function () {
    $this->put("/p/{$this->ana->token}/presente", ['draw_version' => 1, 'status' => 'received'])->assertSessionHasErrors('status');
});

test('antes do sorteio não há conversa nem presente', function () {
    app(UndoDraw::class)->handle($this->created->group);
    $url = "/p/{$this->ana->token}";

    $this->post("{$url}/mensagens", ['draw_version' => 1, 'side' => 'receiver', 'body' => 'Oi'])->assertRedirect($url);
    $this->post("{$url}/mensagens", ['draw_version' => 1, 'side' => 'giver', 'body' => 'Oi'])->assertRedirect($url);
    $this->put("{$url}/presente", ['draw_version' => 1, 'status' => 'bought'])->assertRedirect($url);
    $this->put("{$url}/recebido", ['draw_version' => 1])->assertRedirect($url);

    expect($this->get($url)->inertiaPage()['flash']['toast'])->toBe(['type' => 'error', 'message' => 'O sorteio ainda não foi feito.'])
        ->and(Message::query()->count())->toBe(0)
        ->and(Participant::query()->where('gift_status', '!=', 'none')->count())->toBe(0);
});

test('presente voltando para comprado limpa o rastreio', function () {
    $this->put("/p/{$this->ana->token}/presente", ['draw_version' => 1, 'status' => 'shipped', 'tracking_code' => 'BR1'])->assertRedirect();
    expect($this->receiver->fresh()->tracking_code)->toBe('BR1');

    $this->put("/p/{$this->ana->token}/presente", ['draw_version' => 1, 'status' => 'bought', 'tracking_code' => 'BR1'])->assertRedirect();

    expect($this->receiver->fresh())->gift_status->value->toBe('bought')->tracking_code->toBeNull();
});

test('ação de uma tela de antes de novo sorteio é recusada e nada é gravado', function () {
    app(UndoDraw::class)->handle($this->created->group);
    app(DrawGroup::class)->handle($this->created->group);
    $url = "/p/{$this->ana->token}";

    $this->post("{$url}/mensagens", ['draw_version' => 1, 'side' => 'giver', 'body' => 'Oi'])
        ->assertRedirect($url)->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'O sorteio mudou. Atualize a página.']);
    $this->post("{$url}/mensagens", ['draw_version' => 1, 'side' => 'receiver', 'body' => 'Oi'])->assertRedirect($url);
    $this->put("{$url}/presente", ['draw_version' => 1, 'status' => 'bought'])->assertRedirect($url);
    $this->put("{$url}/recebido", ['draw_version' => 1])->assertRedirect($url);

    expect(Message::query()->count())->toBe(0)
        ->and(Participant::query()->where('gift_status', '!=', 'none')->count())->toBe(0);
});

test('a versão do sorteio é obrigatória e inteira', function () {
    $url = "/p/{$this->ana->token}";

    $this->post("{$url}/mensagens", ['side' => 'giver', 'body' => 'Oi'])->assertSessionHasErrors('draw_version');
    $this->put("{$url}/presente", ['status' => 'bought', 'draw_version' => 'x'])->assertSessionHasErrors('draw_version');
    $this->put("{$url}/recebido")->assertSessionHasErrors('draw_version');
});

test('cada passo do presente responde com um aviso que diz o que aconteceu', function () {
    $url = "/p/{$this->ana->token}/presente";

    $this->put($url, ['draw_version' => 1, 'status' => 'bought'])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Avisamos que o presente foi comprado.']);
    $this->put($url, ['draw_version' => 1, 'status' => 'shipped', 'tracking_code' => 'BR1'])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Avisamos que o presente foi enviado.']);
    $this->put("/p/{$this->receiverToken}/recebido", ['draw_version' => 1])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Avisamos quem tirou você que o presente chegou.']);
});
