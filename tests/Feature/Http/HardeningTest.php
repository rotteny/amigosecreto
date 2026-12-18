<?php

use App\Actions\AddExclusion;
use App\Exceptions\DrawImpossible;
use App\Models\Group;
use App\Models\Participant;
use App\Models\Wish;
use App\Support\ClientSource;
use App\Support\PasswordAttempts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->created = createGroup(password: 'segredo-da-firma');
    $this->code = $this->created->group->code;
});

/** Tenta entrar a partir de um IP e devolve o erro do campo senha, ou null se entrou. */
function joinFrom(string $ip, string $code, string $password): ?string
{
    static $sequence = 0;
    $response = test()->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post('/entrar', ['code' => $code, 'name' => 'Pessoa '.++$sequence, 'password' => $password]);
    // A sessão grava os erros em JSON; aqui eles já chegam como array.
    $error = data_get($response->getSession()->get('errors'), 'default.messages.password.0');
    test()->flushSession();

    return $error;
}

test('a rede que erra muito a senha é barrada, e quem tem a senha entra de outro lugar', function () {
    for ($i = 0; $i < PasswordAttempts::MAX_ERRORS; $i++) {
        expect(joinFrom('10.0.0.1', $this->code, 'errada'))->toBe('Senha do grupo incorreta.');
    }

    expect(joinFrom('10.0.0.1', $this->code, 'segredo-da-firma'))->toContain('Muitas senhas erradas')
        ->and(joinFrom('10.0.0.2', $this->code, 'segredo-da-firma'))->toBeNull();

    $this->travel(PasswordAttempts::SOURCE_WINDOW_SECONDS + 1)->seconds();
    expect(joinFrom('10.0.0.1', $this->code, 'segredo-da-firma'))->toBeNull();
});

test('com o grupo sob ataque, cada rede pode errar menos, mas a senha certa continua entrando', function () {
    for ($i = 0; $i < PasswordAttempts::ATTACK_THRESHOLD; $i++) {
        joinFrom("10.1.0.{$i}", $this->code, 'errada');
    }

    for ($i = 0; $i < PasswordAttempts::MAX_ERRORS_UNDER_ATTACK; $i++) {
        expect(joinFrom('10.2.0.1', $this->code, 'errada'))->toBe('Senha do grupo incorreta.');
    }

    expect(joinFrom('10.2.0.1', $this->code, 'errada'))->toContain('Muitas senhas erradas')
        ->and(joinFrom('10.2.0.2', $this->code, 'segredo-da-firma'))->toBeNull();
});

test('o limite conta o /64 inteiro no IPv6 e separa endereços IPv4', function () {
    $source = fn (string $ip): string => ClientSource::of(Request::create('/', server: ['REMOTE_ADDR' => $ip]));

    expect($source('2001:db8:1:2::1'))->toBe($source('2001:db8:1:2:ffff:ffff:ffff:ffff'))
        ->not->toBe($source('2001:db8:1:3::1'))
        ->and($source('10.0.0.1'))->not->toBe($source('10.0.0.2'))
        ->and($source('::ffff:10.0.0.1'))->toBe($source('10.0.0.1'))->not->toBe($source('::ffff:10.0.0.2'))
        ->and($source('10.0.0.1'))->toMatch('/^[0-9a-f]{64}$/');

    for ($i = 1; $i <= 5; $i++) {
        $this->withServerVariables(['REMOTE_ADDR' => "2001:db8:1:2::{$i}"])->post('/grupos')->assertRedirect();
    }
    $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:1:2::99'])->post('/grupos')->assertTooManyRequests();
});

test('X-Forwarded-For só vale quando vem de proxy confiável', function (?string $proxies, int $status) {
    config(['trustedproxy.proxies' => $proxies]);

    for ($i = 1; $i <= 5; $i++) {
        $this->post('/grupos', [], ['X-Forwarded-For' => "203.0.113.{$i}"])->assertRedirect();
    }

    $this->post('/grupos', [], ['X-Forwarded-For' => '203.0.113.99'])->assertStatus($status);
})->with([[null, 429], ['127.0.0.1', 302]]);

test('o grupo para de aceitar gente no limite de pessoas', function () {
    Participant::factory()->for($this->created->group)->count(Group::MAX_PARTICIPANTS - 1)
        ->sequence(fn ($sequence) => ['name' => "Pessoa {$sequence->index}"])->create();

    $this->post('/entrar', ['code' => $this->code, 'name' => 'Última', 'password' => 'segredo-da-firma'])->assertSessionHasNoErrors();
    $this->post('/entrar', ['code' => $this->code, 'name' => 'Sobrou', 'password' => 'segredo-da-firma'])->assertSessionHasErrors('code');

    expect($this->created->group->participants()->count())->toBe(Group::MAX_PARTICIPANTS);
    $this->get("/entrar/{$this->code}")->assertInertia(fn ($page) => $page->where('group.joinable', false));
});

test('a lista de desejos tem limite', function () {
    $token = basename($this->post('/entrar', ['code' => $this->code, 'name' => 'Ana', 'password' => 'segredo-da-firma'])->headers->get('Location'));
    Wish::factory()->for(Participant::findByToken($token))->count(Participant::MAX_WISHES)->create();

    $this->post("/p/{$token}/desejos", ['title' => 'Mais um'])->assertRedirect("/p/{$token}");

    expect(Wish::query()->count())->toBe(Participant::MAX_WISHES)
        ->and($this->get("/p/{$token}")->inertiaPage()['flash']['toast']['type'])->toBe('error');
});

test('o organizador vê quem teria o par conhecido, e os participantes veem as exclusões', function () {
    $created = createGroup();
    $joined = joinMany($created->group, 'Ana', 'Bia', 'Caio', 'Duda', 'Eva');

    foreach (array_slice($joined, 2) as $other) {
        app(AddExclusion::class)->handle($created->group, $joined[0]->participant->id, $other->participant->id);
    }

    $feasibility = organizerProps($created)['feasibility'];
    expect($feasibility['feasible'])->toBeFalse()
        ->and($feasibility['blocked_names'])->toBe([])
        ->and($feasibility['forced_names'])->toContain('Ana');

    $this->post("/o/{$created->adminToken}/sorteio")->assertRedirect();
    expect(organizerProps($created)['group']['drawn'])->toBeFalse();

    $exclusions = participantProps($joined[1])['exclusions'];
    expect($exclusions)->toHaveCount(3)
        ->and(array_keys($exclusions[0]))->toBe(['a', 'b'])
        ->and([$exclusions[0]['a'], $exclusions[0]['b']])->toContain('Ana');
});

test('a data do evento cabe no teto de guarda', function () {
    $this->post('/grupos', ['name' => 'G', 'event_date' => today()->addYear()->addDay()->toDateString()])->assertSessionHasErrors('event_date');
    $this->post('/grupos', ['name' => 'G', 'event_date' => today()->addYear()->toDateString()])->assertSessionHasNoErrors();
});

test('HSTS só em produção com HTTPS', function () {
    $this->get('https://localhost/')->assertHeaderMissing('Strict-Transport-Security');

    app()->detectEnvironment(fn () => 'production');
    $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
    $this->get('https://localhost/')->assertHeader('Strict-Transport-Security');
});

test('o log de erros não leva dados pessoais', function () {
    $path = storage_path('framework/testing/log-'.Str::random(8).'.log');
    config(['logging.default' => 'single', 'logging.channels.single.path' => $path]);

    try {
        DB::table('participants')->insert(['name' => 'Nome-Secreto', 'address' => 'Endereco-Secreto']);
    } catch (Throwable $exception) {
        report($exception);
    }
    report(new DrawImpossible(['Nome-Secreto']));
    try {
        (fn (string $name) => throw new LogicException('falha'))('Nome-Secreto');
    } catch (Throwable $exception) {
        report($exception);
    }

    $log = File::get($path);
    File::delete($path);
    expect($log)->toContain('Falha no banco de dados')->toContain('falha')
        ->not->toContain('Nome-Secr')->not->toContain('Endereco-S');
});

test('a checagem de deploy avisa sem falhar', function () {
    config(['amigosecreto.privacy_contact' => null]);

    $this->artisan('deploy:check')->expectsOutputToContain('PRIVACY_CONTACT')->assertSuccessful();
});
