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
    $this->post("/p/{$this->ana->token}/mensagens", ['side' => 'giver', 'body' => 'Qual o seu tamanho?'])->assertRedirect();
    $this->post("/p/{$this->receiverToken}/mensagens", ['side' => 'receiver', 'body' => 'M'])->assertRedirect();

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
    $this->put("/p/{$this->ana->token}/presente", ['status' => 'shipped', 'tracking_code' => 'BR1'])->assertRedirect();
    $this->put("/p/{$this->receiverToken}/recebido")->assertRedirect();
    $this->put("/p/{$this->ana->token}/presente", ['status' => 'bought'])->assertRedirect();

    expect($this->receiver->fresh()->gift_status->value)->toBe('received');
});

test('quem presenteia não pode marcar como recebido', function () {
    $this->put("/p/{$this->ana->token}/presente", ['status' => 'received'])->assertSessionHasErrors('status');
});

test('antes do sorteio não há conversa nem presente', function () {
    app(UndoDraw::class)->handle($this->created->group);
    $url = "/p/{$this->ana->token}";

    $this->post("{$url}/mensagens", ['side' => 'receiver', 'body' => 'Oi'])->assertRedirect($url);
    $this->post("{$url}/mensagens", ['side' => 'giver', 'body' => 'Oi'])->assertRedirect($url);
    $this->put("{$url}/presente", ['status' => 'bought'])->assertRedirect($url);
    $this->put("{$url}/recebido")->assertRedirect($url);

    expect($this->get($url)->inertiaPage()['flash']['toast'])->toBe(['type' => 'error', 'message' => 'O sorteio ainda não foi feito.'])
        ->and(Message::query()->count())->toBe(0)
        ->and(Participant::query()->where('gift_status', '!=', 'none')->count())->toBe(0);
});
