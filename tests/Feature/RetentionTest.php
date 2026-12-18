<?php

use App\Models\Group;
use App\Models\Message;
use App\Models\Participant;
use App\Models\Wish;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

test('apaga o grupo e tudo ligado a ele 30 dias após o evento', function () {
    $expired = Group::factory()->create(['event_date' => today()->subDays(30)]);
    $recent = Group::factory()->create(['event_date' => today()->subDays(29)]);

    foreach ([$expired, $recent] as $group) {
        [$a, $b] = Participant::factory()->for($group)->count(2)->create()->sortBy('id')->values();
        $group->exclusions()->create(['participant_a_id' => $a->id, 'participant_b_id' => $b->id]);
        Wish::factory()->for($a)->create();
        Message::factory()->for($a, 'receiver')->create();
    }

    $this->artisan('groups:purge')->expectsOutput('Grupos apagados: 1')->assertSuccessful();

    expect(Group::query()->sole()->is($recent))->toBeTrue()
        ->and(Participant::query()->count())->toBe(2);

    foreach (['exclusions', 'wishes', 'messages'] as $table) {
        expect(DB::table($table)->count())->toBe(1);
    }
});

test('apaga endereço e rastreio 10 dias após o evento e mantém o resto', function () {
    $delivery = ['address' => 'Rua A', 'delivery_notes' => 'Fundos', 'tracking_code' => 'BR1'];
    $past = Participant::factory()->for(Group::factory()->state(['event_date' => today()->subDays(10)]))->create($delivery);
    $recent = Participant::factory()->for(Group::factory()->state(['event_date' => today()->subDays(9)]))->create($delivery);

    $this->artisan('groups:purge')->assertSuccessful();

    expect($past->fresh()->only(array_keys($delivery)))->toBe(['address' => null, 'delivery_notes' => null, 'tracking_code' => null])
        ->and($past->fresh()->name)->toBe($past->name)
        ->and($recent->fresh()->only(array_keys($delivery)))->toBe($delivery);
});

test('nenhum grupo passa de 13 meses, mesmo com a data adiada', function () {
    $old = Group::factory()->create(['event_date' => today()->addMonth()]);
    Group::query()->whereKey($old->id)->update(['created_at' => now()->subMonths(13)]);
    $newer = Group::factory()->create();
    Group::query()->whereKey($newer->id)->update(['created_at' => now()->subMonths(13)->addDay()]);

    $this->artisan('groups:purge')->assertSuccessful();

    expect(Group::query()->sole()->is($newer))->toBeTrue();
});

test('a limpeza do cache apaga só o que venceu', function () {
    $directory = storage_path('framework/testing/cache-'.Str::random(8));
    config(['cache.stores.file.path' => $directory]);
    $cache = Cache::build(['driver' => 'file', 'path' => $directory]);
    $cache->put('vencida', 1, 60);
    $cache->put('ativa', 7, 3600);
    $this->travel(10)->minutes();

    $this->artisan('cache:prune-expired')->assertSuccessful();

    $remaining = array_map(fn ($file) => $file->getContents(), File::allFiles($directory));
    File::deleteDirectory($directory);
    expect($remaining)->toHaveCount(1)->and($remaining[0])->toContain('i:7;');
});

test('o expurgo está agendado', function () {
    $this->artisan('schedule:list')->expectsOutputToContain('groups:purge')->expectsOutputToContain('cache:prune-expired')->assertSuccessful();
});
