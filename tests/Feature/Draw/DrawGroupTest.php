<?php

use App\Actions\AddExclusion;
use App\Actions\DrawGroup;
use App\Actions\JoinedParticipant;
use App\Actions\OpenVault;
use App\Actions\UndoDraw;
use App\Enums\GiftStatus;
use App\Exceptions\DrawImpossible;
use App\Exceptions\GroupNotDrawn;
use App\Exceptions\NotEnoughParticipants;
use App\Exceptions\VaultNotOpened;
use App\Models\Group;
use App\Models\Message;
use App\Models\Participant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * @param  list<JoinedParticipant>  $joined
 * @return array<string, Participant> quem foi tirado, por id de quem presenteia
 */
function openAll(array $joined): array
{
    $matches = [];

    foreach ($joined as $one) {
        $opened = app(OpenVault::class)->handle($one->participant->fresh(), $one->token, TEST_PIN);
        $matches[$one->participant->id] = $opened->receiver;
    }

    return $matches;
}

/** @return array<string, list<array<string, mixed>>> todas as linhas, por tabela */
function dumpDatabase(): array
{
    return collect(Schema::getTableListing(schemaQualified: false))
        ->mapWithKeys(fn (string $table): array => [
            $table => DB::table($table)->get()->map(fn (object $row): array => (array) $row)->all(),
        ])
        ->all();
}

beforeEach(function () {
    $this->group = createGroup()->group;
    $this->joined = joinMany($this->group, 'Ana', 'Bia', 'Caio', 'Duda', 'Eva');
});

test('cada pessoa abre só o próprio envelope e o conjunto é um sorteio válido', function () {
    app(DrawGroup::class)->handle($this->group);

    $matches = openAll($this->joined);
    $receiverIds = array_map(fn (Participant $receiver): string => $receiver->id, $matches);
    $group = $this->group->fresh();

    expect(array_unique($receiverIds))->toHaveCount(5)
        ->and(array_filter($receiverIds, fn (string $id, string $giver): bool => $id === $giver, ARRAY_FILTER_USE_BOTH))->toBe([])
        ->and($group->isDrawn())->toBeTrue()
        ->and($group->isLocked())->toBeTrue()
        ->and($group->draw_version)->toBe(1);
});

test('PIN ou token errado não revela nada', function () {
    app(DrawGroup::class)->handle($this->group);
    [$ana, $bia] = $this->joined;
    $open = app(OpenVault::class);

    expect(fn () => $open->handle($ana->participant->fresh(), $ana->token, '000000'))->toThrow(VaultNotOpened::class)
        ->and(fn () => $open->handle($ana->participant->fresh(), $bia->token, TEST_PIN))->toThrow(VaultNotOpened::class);
});

test('antes do sorteio não há o que abrir', function () {
    openAll($this->joined);
})->throws(GroupNotDrawn::class);

test('três participantes bastam e dois não', function () {
    $three = createGroup()->group;
    $joined = joinMany($three, 'Ana', 'Bia', 'Caio');
    app(DrawGroup::class)->handle($three);
    expect(openAll($joined))->toHaveCount(3);

    $two = createGroup()->group;
    joinMany($two, 'Ana', 'Bia');
    expect(fn () => app(DrawGroup::class)->handle($two))->toThrow(NotEnoughParticipants::class)
        ->and($two->fresh()->isDrawn())->toBeFalse();
});

test('respeita as exclusões do grupo', function () {
    [$ana, $bia] = $this->joined;
    app(AddExclusion::class)->handle($this->group, $ana->participant->id, $bia->participant->id);

    for ($round = 0; $round < 20; $round++) {
        app(DrawGroup::class)->handle($this->group);
        $matches = openAll([$ana, $bia]);

        expect($matches[$ana->participant->id]->name)->not->toBe('Bia')
            ->and($matches[$bia->participant->id]->name)->not->toBe('Ana');
    }
});

test('sorteio impossível traz os nomes e não altera o grupo', function () {
    [$ana, $bia, $caio, $duda, $eva] = array_map(fn ($one) => $one->participant->id, $this->joined);

    foreach ([$bia, $caio, $duda, $eva] as $other) {
        app(AddExclusion::class)->handle($this->group, $ana, $other);
    }

    expect(fn () => app(DrawGroup::class)->handle($this->group))->toThrow(DrawImpossible::class, 'Ana')
        ->and($this->group->fresh()->draw_version)->toBe(0)
        ->and($this->group->fresh()->isLocked())->toBeFalse();
});

test('os envelopes gravados têm todos o mesmo tamanho', function () {
    app(DrawGroup::class)->handle($this->group);

    $sizes = $this->group->participants()->pluck('sealed_match')->map(fn (string $sealed): int => strlen($sealed));

    expect($sizes->unique())->toHaveCount(1);
});

test('nenhuma linha do banco liga quem presenteia a quem recebe', function () {
    app(DrawGroup::class)->handle($this->group);
    $matches = openAll($this->joined);
    $tables = dumpDatabase();

    expect($tables)->toHaveKeys(['groups', 'participants', 'exclusions', 'wishes', 'messages']);

    foreach ($this->joined as $giver) {
        $receiver = $matches[$giver->participant->id];
        $giverTraces = [$giver->participant->id, $giver->participant->token_hash, $giver->participant->public_key];
        $receiverTraces = [$receiver->id, $receiver->token_hash, $receiver->public_key, $receiver->name];
        $receiverTraces = [...$receiverTraces, ...array_map(base64_encode(...), $receiverTraces), ...array_map(bin2hex(...), $receiverTraces)];

        foreach (array_merge(...array_values($tables)) as $row) {
            $content = implode("\n", array_map(strval(...), $row));

            if (Str::contains($content, $giverTraces)) {
                expect(Str::contains($content, $receiverTraces, ignoreCase: true))->toBeFalse();
            }
        }

        expect(base64_decode($giver->participant->fresh()->sealed_match))->not->toContain($receiver->id);
    }
});

test('abrir o cofre não escreve nada no banco', function () {
    app(DrawGroup::class)->handle($this->group);
    $before = dumpDatabase();
    openAll($this->joined);

    expect(dumpDatabase())->toBe($before);
});

test('o banco não tem tabela de sessão nem de cache', function () {
    expect(Schema::getTableListing(schemaQualified: false))
        ->toEqualCanonicalizing(['migrations', 'groups', 'participants', 'exclusions', 'wishes', 'messages']);
});

/** Deixa mensagem e presente como se a troca já tivesse começado. */
function startExchange(Group $group): void
{
    $group->participants->each(function (Participant $receiver): void {
        Message::factory()->for($receiver, 'receiver')->create();
        $receiver->update(['gift_status' => GiftStatus::Shipped, 'tracking_code' => 'BR123']);
    });
}

test('refazer troca os envelopes e limpa mensagens e presentes', function () {
    app(DrawGroup::class)->handle($this->group);
    $oldEnvelopes = $this->group->participants()->pluck('sealed_match');
    startExchange($this->group);

    app(DrawGroup::class)->handle($this->group);

    $participants = $this->group->participants()->get();
    expect($this->group->fresh()->draw_version)->toBe(2)
        ->and($participants->pluck('sealed_match')->intersect($oldEnvelopes))->toBeEmpty()
        ->and($participants->every(fn (Participant $one) => $one->gift_status === GiftStatus::None && $one->tracking_code === null))->toBeTrue()
        ->and(Message::query()->count())->toBe(0)
        ->and(openAll($this->joined))->toHaveCount(5);
});

test('refazer não toca em outro grupo', function () {
    $other = createGroup()->group;
    joinMany($other, 'Ana', 'Bia', 'Caio');
    app(DrawGroup::class)->handle($other);
    startExchange($other);
    $before = $other->participants()->get()->toBase()->map->getAttributes();

    app(DrawGroup::class)->handle($this->group);

    expect($other->participants()->get()->toBase()->map->getAttributes()->all())->toBe($before->all())
        ->and(Message::query()->count())->toBe(3);
});

test('desfazer limpa tudo, mantém o grupo trancado e nunca repete a versão', function () {
    app(DrawGroup::class)->handle($this->group);
    startExchange($this->group);

    app(UndoDraw::class)->handle($this->group);

    $group = $this->group->fresh();
    $participants = $group->participants()->get();
    expect($group->isDrawn())->toBeFalse()
        ->and($group->isLocked())->toBeTrue()
        ->and($group->draw_version)->toBe(1)
        ->and($participants->every(fn (Participant $one) => $one->sealed_match === null && $one->gift_status === GiftStatus::None && $one->tracking_code === null))->toBeTrue()
        ->and(Message::query()->count())->toBe(0);

    app(DrawGroup::class)->handle($this->group);
    expect($group->fresh()->draw_version)->toBe(2);
});
