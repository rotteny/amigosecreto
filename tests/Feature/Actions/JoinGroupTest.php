<?php

use App\Actions\JoinGroup;
use App\Exceptions\JoinRefused;
use App\Exceptions\RuleViolation;
use App\Exceptions\WrongGroupPassword;
use App\Models\Group;
use App\Models\Participant;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Support\Facades\Event;

function tryToJoin(Group $group, string $name = 'Ana', ?string $password = null): void
{
    app(JoinGroup::class)->handle($group->code, $name, $password);
}

/** Muda o grupo depois das checagens prévias e antes da checagem dentro da transação. */
function changeGroupWhenTransactionBegins(Group $group, array $changes): void
{
    Event::listen(TransactionBeginning::class, fn () => Group::query()->whereKey($group->id)->update($changes));
}

test('entra e recebe um token que o banco não guarda', function () {
    $group = createGroup()->group;
    [$joined] = joinMany($group, '  Ana   Maria ');

    expect($joined->participant->name)->toBe('Ana Maria')
        ->and($joined->participant->token_hash)->toBe(hash('sha256', $joined->token))
        ->and(Participant::findByToken($joined->token)?->is($joined->participant))->toBeTrue();
});

test('código desconhecido é recusado', function () {
    app(JoinGroup::class)->handle('XXXXXX', 'Ana');
})->throws(JoinRefused::class, 'Nenhum grupo encontrado');

test('nome repetido é recusado sem diferenciar maiúsculas, acentuadas ou não', function () {
    $group = createGroup()->group;
    joinMany($group, 'José Ávila');

    tryToJoin($group, 'JOSÉ  ÁVILA');
})->throws(JoinRefused::class, 'Já existe alguém');

test('o mesmo nome pode existir em grupos diferentes', function () {
    joinMany(createGroup()->group, 'Ana');
    joinMany(createGroup()->group, 'Ana');

    expect(Participant::query()->count())->toBe(2);
});

test('a senha do grupo é exigida', function () {
    $group = createGroup(password: 'segredo')->group;

    expect(fn () => tryToJoin($group))->toThrow(WrongGroupPassword::class)
        ->and(fn () => tryToJoin($group, password: 'errada'))->toThrow(WrongGroupPassword::class);

    tryToJoin($group, password: 'segredo');
    expect($group->participants()->count())->toBe(1);
});

test('o prazo vale até o fim do dia', function () {
    $deadline = today()->addDays(3);
    $group = createGroup(joinDeadline: $deadline->toDateString())->group;

    $this->travelTo($deadline->endOfDay());
    tryToJoin($group);

    $this->travelTo($deadline->addDay()->startOfDay());
    expect(fn () => tryToJoin($group, 'Bia'))->toThrow(JoinRefused::class, 'prazo');
});

test('a regra é conferida de novo dentro da transação', function (array $changes) {
    $group = createGroup()->group;
    changeGroupWhenTransactionBegins($group, $changes);

    expect(fn () => tryToJoin($group))->toThrow(RuleViolation::class)
        ->and(Participant::query()->count())->toBe(0);
})->with([
    'trancado' => [['locked_at' => '2026-12-18 10:00:00']],
    'sorteado' => [['drawn_at' => '2026-12-18 10:00:00']],
    'prazo vencido' => [['join_deadline' => '2020-01-01 00:00:00']],
    'senha nova' => [['password_hash' => password_hash('outra', PASSWORD_BCRYPT, ['cost' => 4])]],
]);
