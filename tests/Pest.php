<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

use App\Actions\CreatedGroup;
use App\Actions\CreateGroup;
use App\Actions\GroupDetails;
use App\Actions\JoinedParticipant;
use App\Actions\JoinGroup;
use App\Models\Group;

const TEST_PIN = '123456';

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
        fn (string $name): JoinedParticipant => app(JoinGroup::class)->handle($group->code, $name, TEST_PIN),
        $names,
    ));
}
