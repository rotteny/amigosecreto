<?php

use App\Actions\AddExclusion;
use App\Actions\DrawGroup;
use App\Actions\GroupDetails;
use App\Actions\JoinGroup;
use App\Actions\RemoveExclusion;
use App\Actions\RemoveParticipant;
use App\Actions\SetGroupLock;
use App\Actions\SetGroupPassword;
use App\Actions\UpdateGroup;
use App\Exceptions\GroupAlreadyDrawn;
use App\Exceptions\InvalidExclusion;
use App\Exceptions\JoinRefused;
use App\Exceptions\WrongGroupPassword;
use Illuminate\Database\Eloquent\ModelNotFoundException;

beforeEach(function () {
    $this->group = createGroup()->group;
    [$this->ana, $this->bia, $this->caio, $this->duda] = array_map(
        fn ($joined) => $joined->participant,
        joinMany($this->group, 'Ana', 'Bia', 'Caio', 'Duda'),
    );
});

test('o organizador edita os dados do grupo', function () {
    app(UpdateGroup::class)->handle($this->group, new GroupDetails(
        name: 'Família',
        eventDate: '2026-12-24',
        rules: 'Nada de meias',
        giftValueCents: 5000,
        location: 'Casa da avó',
        joinDeadline: '2026-12-20',
    ));

    $group = $this->group->fresh();
    expect($group->only(['name', 'rules', 'gift_value_cents', 'location']))->toBe([
        'name' => 'Família', 'rules' => 'Nada de meias', 'gift_value_cents' => 5000, 'location' => 'Casa da avó',
    ])
        ->and($group->event_date->toDateString())->toBe('2026-12-24')
        ->and($group->join_deadline->toDateString())->toBe('2026-12-20');
});

test('trancar impede novas entradas e destrancar libera', function () {
    app(SetGroupLock::class)->handle($this->group, true);
    expect(fn () => joinMany($this->group, 'Eva'))->toThrow(JoinRefused::class, 'trancado');

    app(SetGroupLock::class)->handle($this->group, false);
    joinMany($this->group, 'Eva');
    expect($this->group->participants()->count())->toBe(5);
});

test('a senha pode ser trocada e removida', function () {
    app(SetGroupPassword::class)->handle($this->group, 'nova');
    expect(fn () => joinMany($this->group, 'Eva'))->toThrow(WrongGroupPassword::class);
    app(JoinGroup::class)->handle($this->group->code, 'Eva', 'nova');

    app(SetGroupPassword::class)->handle($this->group, null);
    joinMany($this->group, 'Fabi');
    expect($this->group->fresh()->hasPassword())->toBeFalse();
});

test('remover participante leva junto as exclusões dele', function () {
    app(AddExclusion::class)->handle($this->group, $this->ana->id, $this->bia->id);
    app(RemoveParticipant::class)->handle($this->group, $this->ana->id);

    expect($this->group->participants()->count())->toBe(3)
        ->and($this->group->exclusions()->count())->toBe(0);
});

test('a exclusão é simétrica e não duplica', function () {
    $first = app(AddExclusion::class)->handle($this->group, $this->bia->id, $this->ana->id);
    $second = app(AddExclusion::class)->handle($this->group, $this->ana->id, $this->bia->id);

    expect($second->is($first))->toBeTrue()
        ->and($first->participant_a_id < $first->participant_b_id)->toBeTrue();

    app(RemoveExclusion::class)->handle($this->group, $first->id);
    expect($this->group->exclusions()->count())->toBe(0);
});

test('exclusão inválida é recusada', function () {
    [$stranger] = joinMany(createGroup()->group, 'Zeca');
    $add = app(AddExclusion::class);

    expect(fn () => $add->handle($this->group, $this->ana->id, $this->ana->id))->toThrow(InvalidExclusion::class)
        ->and(fn () => $add->handle($this->group, $this->ana->id, $stranger->participant->id))->toThrow(InvalidExclusion::class);
});

test('não alcança participante nem exclusão de outro grupo', function () {
    $other = createGroup()->group;
    $exclusion = app(AddExclusion::class)->handle($this->group, $this->ana->id, $this->bia->id);

    expect(fn () => app(RemoveParticipant::class)->handle($other, $this->ana->id))->toThrow(ModelNotFoundException::class)
        ->and(fn () => app(RemoveExclusion::class)->handle($other, $exclusion->id))->toThrow(ModelNotFoundException::class);
});

test('depois do sorteio o grupo não muda', function () {
    $exclusion = app(AddExclusion::class)->handle($this->group, $this->ana->id, $this->bia->id);
    app(DrawGroup::class)->handle($this->group);

    expect(fn () => app(RemoveParticipant::class)->handle($this->group, $this->ana->id))->toThrow(GroupAlreadyDrawn::class)
        ->and(fn () => app(AddExclusion::class)->handle($this->group, $this->ana->id, $this->caio->id))->toThrow(GroupAlreadyDrawn::class)
        ->and(fn () => app(RemoveExclusion::class)->handle($this->group, $exclusion->id))->toThrow(GroupAlreadyDrawn::class)
        ->and(fn () => app(SetGroupLock::class)->handle($this->group, false))->toThrow(GroupAlreadyDrawn::class)
        ->and(fn () => joinMany($this->group, 'Eva'))->toThrow(JoinRefused::class, 'sorteio');
});
