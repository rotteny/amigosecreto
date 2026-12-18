<?php

use App\Actions\DrawGroup;
use App\Models\Participant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->logPath = storage_path('framework/testing/par-'.Str::random(8).'.log');
    config([
        'logging.default' => 'single',
        'logging.channels.single.path' => $this->logPath,
        'logging.channels.single.level' => 'debug',
    ]);
    $this->created = createGroup();
    $this->joined = joinMany($this->created->group, 'Zeferino', 'Wanderleia', 'Ambrosio', 'Hortencia');
});

afterEach(fn () => File::delete($this->logPath));

/** Nada que ligue uma pessoa a outra: nem nome, nem id, nem token. */
function expectLogWithoutPairs(string $path, array $joined): void
{
    $log = File::exists($path) ? File::get($path) : '';

    foreach ($joined as $one) {
        expect($log)->not->toContain($one->participant->name)
            ->not->toContain($one->participant->id)
            ->not->toContain($one->token);
    }
}

test('sortear, revelar e mandar mensagem não levam o par para o log', function () {
    app(DrawGroup::class)->handle($this->created->group);
    [$ana] = $this->joined;
    $receiver = Participant::query()->findOrFail(realPairs($ana)[$ana->participant->id]);

    revealMatch($ana->token);
    $this->post("/p/{$ana->token}/mensagens", ['draw_version' => 1, 'side' => 'giver', 'body' => 'Oi'])->assertRedirect();
    $this->put("/p/{$ana->token}/presente", ['draw_version' => 1, 'status' => 'bought'])->assertRedirect();

    expectLogWithoutPairs($this->logPath, $this->joined);
    expect(File::exists($this->logPath) ? File::get($this->logPath) : '')->not->toContain($receiver->name);
});

test('uma exceção no meio do sorteio não leva o par para o log', function () {
    DB::listen(fn ($query) => str_contains($query->sql, 'sealed_match') && throw new LogicException('falha ao selar'));

    $this->post("/o/{$this->created->adminToken}/sorteio");

    $log = File::exists($this->logPath) ? File::get($this->logPath) : '';
    expect($log)->toContain('falha ao selar');
    expectLogWithoutPairs($this->logPath, $this->joined);
});
