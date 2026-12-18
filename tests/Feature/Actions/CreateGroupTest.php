<?php

use App\Models\Group;
use App\Support\GroupCode;

test('cria o grupo guardando só os hashes dos segredos', function () {
    $created = createGroup(password: 'segredo');
    $group = $created->group->fresh();

    expect($group->code)->toMatch('/^['.GroupCode::ALPHABET.']{6}$/')
        ->and($group->admin_token_hash)->toBe(hash('sha256', $created->adminToken))
        ->and($group->password_hash)->not->toBe('segredo')
        ->and($group->draw_version)->toBe(0)
        ->and($group->isDrawn())->toBeFalse()
        ->and(Group::findByAdminToken($created->adminToken)?->is($group))->toBeTrue()
        ->and(Group::findByAdminToken('outro'))->toBeNull()
        ->and(Group::findByCode(' '.strtolower($group->code).' ')?->is($group))->toBeTrue();
});
