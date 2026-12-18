<?php

use App\Models\Group;
use App\Models\Message;
use App\Models\Participant;
use App\Models\Wish;
use Illuminate\Support\Facades\DB;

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

test('o expurgo está agendado', function () {
    $this->artisan('schedule:list')->expectsOutputToContain('groups:purge')->assertSuccessful();
});

test('dados de entrega e mensagens ficam cifrados no banco', function () {
    $participant = Participant::factory()->create(['address' => 'Rua das Flores, 10', 'delivery_notes' => 'Sem interfone']);
    $message = Message::factory()->for($participant, 'receiver')->create(['body' => 'Qual o seu tamanho?']);

    $row = DB::table('participants')->first();
    expect($row->address)->not->toContain('Flores')
        ->and($row->delivery_notes)->not->toContain('interfone')
        ->and(DB::table('messages')->value('body'))->not->toContain('tamanho')
        ->and($participant->fresh()->address)->toBe('Rua das Flores, 10')
        ->and($message->fresh()->body)->toBe('Qual o seu tamanho?');
});
