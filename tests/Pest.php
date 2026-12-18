<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

use App\Actions\CreatedGroup;
use App\Actions\CreateGroup;
use App\Actions\FindMatch;
use App\Actions\GroupDetails;
use App\Actions\JoinedParticipant;
use App\Actions\JoinGroup;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Group;

function createGroup(?string $password = null, ?string $joinDeadline = null): CreatedGroup
{
    return app(CreateGroup::class)->handle(
        new GroupDetails('Firma', today()->addMonth()->toDateString(), joinDeadline: $joinDeadline),
        $password,
    );
}

/** @return list<JoinedParticipant> */
function joinMany(Group $group, string ...$names): array
{
    return array_values(array_map(
        fn (string $name): JoinedParticipant => app(JoinGroup::class)->handle($group->code, $name),
        $names,
    ));
}

/** @return array<string, mixed> props da página do organizador */
function organizerProps(CreatedGroup $created): array
{
    return test()->get("/o/{$created->adminToken}")->assertOk()->inertiaProps();
}

/** @return array<string, mixed> props da página do participante */
function participantProps(JoinedParticipant $joined): array
{
    return test()->get("/p/{$joined->token}")->assertOk()->inertiaProps();
}

/** @return array<string, mixed>|null a prop opcional, pedida como a tela pede ao revelar */
function revealMatch(string $token): ?array
{
    return test()->get("/p/{$token}", [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request()),
        'X-Inertia-Partial-Component' => 'participant/Show',
        'X-Inertia-Partial-Data' => 'match',
    ])->assertOk()->json('props.match');
}

/** @return array<string, string> id de quem foi tirado por id de quem presenteia, direto dos envelopes */
function realPairs(JoinedParticipant ...$joined): array
{
    $pairs = [];

    foreach ($joined as $one) {
        $pairs[$one->participant->id] = (string) app(FindMatch::class)->handle($one->participant->fresh(), $one->token)?->id;
    }

    return $pairs;
}
