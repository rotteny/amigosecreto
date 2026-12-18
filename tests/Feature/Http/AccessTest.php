<?php

use App\Actions\AddExclusion;
use App\Domain\Vault\SecretToken;
use App\Models\Group;
use App\Models\Wish;

beforeEach(function () {
    $this->created = createGroup();
    [$this->ana, $this->bia] = joinMany($this->created->group, 'Ana', 'Bia', 'Caio');
    $this->other = createGroup();
});

test('token desconhecido, malformado ou trocado de lado é 404 com a página de erro', function (Closure $path) {
    $this->get($path($this))->assertNotFound()
        ->assertInertia(fn ($page) => $page->component('Error')->where('status', 404));
})->with([
    'organizador desconhecido' => [fn () => '/o/'.SecretToken::generate()],
    'participante desconhecido' => [fn () => '/p/'.SecretToken::generate()],
    'malformado' => [fn () => '/p/abc'],
    'participante como organizador' => [fn ($test) => "/o/{$test->ana->token}"],
    'organizador como participante' => [fn ($test) => "/p/{$test->created->adminToken}"],
    'código do grupo' => [fn ($test) => "/o/{$test->created->group->code}"],
    'rota inexistente' => [fn () => '/nada'],
]);

test('o organizador não alcança participante nem exclusão de outro grupo', function () {
    $exclusion = app(AddExclusion::class)->handle($this->created->group, $this->ana->participant->id, $this->bia->participant->id);
    $url = "/o/{$this->other->adminToken}";

    $this->delete("{$url}/participantes/{$this->ana->participant->id}")->assertNotFound();
    $this->delete("{$url}/exclusoes/{$exclusion->id}")->assertNotFound();
    $this->delete("{$url}/exclusoes/99999999999999999999999")->assertNotFound();
    $this->post("{$url}/exclusoes", [
        'participant_a_id' => $this->ana->participant->id, 'participant_b_id' => $this->bia->participant->id,
    ])->assertSessionHasErrors('participant_a_id');

    expect($this->created->group->participants()->count())->toBe(3)
        ->and($this->created->group->exclusions()->count())->toBe(1)
        ->and($this->other->group->exclusions()->count())->toBe(0);
});

test('ninguém altera o desejo de outra pessoa, nem do mesmo grupo', function () {
    $wish = Wish::factory()->for($this->ana->participant)->create(['title' => 'Livro']);

    $this->patch("/p/{$this->bia->token}/desejos/{$wish->id}", ['title' => 'Meia'])->assertNotFound();
    $this->delete("/p/{$this->bia->token}/desejos/{$wish->id}")->assertNotFound();
    expect($wish->fresh()->title)->toBe('Livro');

    $this->patch("/p/{$this->ana->token}/desejos/{$wish->id}", ['title' => 'Caneca'])->assertRedirect();
    expect($wish->fresh()->title)->toBe('Caneca');
    $this->delete("/p/{$this->ana->token}/desejos/{$wish->id}")->assertRedirect();
    expect(Wish::query()->count())->toBe(0);
});

test('o link pessoal deixa de valer quando a pessoa é removida', function () {
    $this->delete("/o/{$this->created->adminToken}/participantes/{$this->ana->participant->id}")->assertRedirect();

    $this->get("/p/{$this->ana->token}")->assertNotFound();
});

test('as ações do organizador funcionam pelo link', function () {
    $url = "/o/{$this->created->adminToken}";

    $this->patch($url, ['name' => 'Novo', 'event_date' => today()->toDateString(), 'location' => 'Praça'])->assertRedirect($url);
    $this->put("{$url}/senha", ['password' => 'segredo-da-firma'])->assertRedirect($url);
    $this->put("{$url}/trava", ['locked' => true])->assertRedirect($url);
    $this->post("{$url}/exclusoes", [
        'participant_a_id' => $this->ana->participant->id, 'participant_b_id' => $this->bia->participant->id,
    ])->assertRedirect($url);

    $props = organizerProps($this->created);
    expect($props['group']['name'])->toBe('Novo')
        ->and($props['group']['location'])->toBe('Praça')
        ->and($props['group']['has_password'])->toBeTrue()
        ->and($props['group']['locked'])->toBeTrue()
        ->and($props['exclusions'])->toHaveCount(1)
        ->and($props['feasibility'])->toBe(['feasible' => false, 'blocked_names' => ['Ana', 'Bia'], 'forced_names' => []]);

    $this->post("{$url}/sorteio")->assertRedirect($url);
    $flash = $this->get($url)->inertiaPage()['flash']['toast'];
    expect($flash['type'])->toBe('error')->and($flash['message'])->toContain('Ana, Bia');

    $this->delete("{$url}/exclusoes/{$props['exclusions'][0]['id']}")->assertRedirect($url);
    $this->put("{$url}/senha", ['password' => null])->assertRedirect($url);
    $this->post("{$url}/sorteio")->assertRedirect($url);
    expect(organizerProps($this->created)['group']['drawn'])->toBeTrue();

    $this->delete("{$url}/sorteio")->assertRedirect($url);
    expect(organizerProps($this->created)['group'])->toMatchArray(['drawn' => false, 'has_password' => false]);
});

test('código inexistente mostra a página de entrada sem grupo', function () {
    $this->get('/entrar/XXXXXX')->assertOk()->assertInertia(fn ($page) => $page->where('group', null));
    $this->get('/entrar')->assertOk()->assertInertia(fn ($page) => $page->where('code', null)->where('group', null));
});

test('depois do evento dá para editar o grupo sem mexer na data', function () {
    Group::query()->whereKey($this->created->group->id)->update(['event_date' => today()->subDays(3)]);
    $url = "/o/{$this->created->adminToken}";

    $this->patch($url, ['name' => 'Novo', 'event_date' => today()->subDays(3)->toDateString()])->assertSessionHasNoErrors();
    $this->patch($url, ['name' => 'Novo', 'event_date' => today()->subDays(4)->toDateString()])->assertSessionHasErrors('event_date');
});
