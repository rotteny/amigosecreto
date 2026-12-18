<?php

use App\Domain\Draw\Drawer;
use App\Domain\Draw\DrawPool;
use App\Exceptions\DrawImpossible;
use App\Exceptions\DrawPredictable;
use App\Exceptions\NotEnoughParticipants;
use Random\Engine\Mt19937;
use Random\Randomizer;

/** @return array<string, string> */
function people(int $count): array
{
    $ids = array_map(fn (int $number): string => "p{$number}", range(1, $count));

    return array_combine($ids, array_map(fn (string $id): string => "Pessoa {$id}", $ids));
}

/**
 * Só permite tirar um vizinho na roda: quatro soluções entre n! permutações.
 *
 * @return list<array{string, string}>
 */
function exclusionsLeavingOnlyNeighbours(int $count): array
{
    $exclusions = [];

    for ($a = 1; $a <= $count; $a++) {
        for ($b = $a + 1; $b <= $count; $b++) {
            if (! in_array($b - $a, [1, $count - 1], true)) {
                $exclusions[] = ["p{$a}", "p{$b}"];
            }
        }
    }

    return $exclusions;
}

function expectValidDraw(DrawPool $pool, array $pairs): void
{
    $ids = $pool->ids();
    $givers = array_keys($pairs);
    $receivers = array_values($pairs);
    sort($ids);
    sort($givers);
    sort($receivers);

    expect($givers)->toBe($ids)->and($receivers)->toBe($ids);

    foreach ($pairs as $giver => $receiver) {
        expect($receiver)->not->toBe($giver)
            ->and($pool->allows($giver, $receiver))->toBeTrue();
    }
}

test('1.000 sorteios seguidos são válidos', function (int $count, array $exclusions) {
    $pool = DrawPool::make(people($count), $exclusions);
    $drawer = new Drawer;

    for ($round = 0; $round < 1000; $round++) {
        expectValidDraw($pool, $drawer->draw($pool));
    }
})->with([
    'sem exclusões' => [10, []],
    'três participantes' => [3, []],
    'casais que não se tiram' => [10, [['p1', 'p2'], ['p3', 'p4'], ['p5', 'p6'], ['p7', 'p8'], ['p9', 'p10']]],
]);

test('1.000 sorteios em que a rejeição falha ainda terminam com solução', function () {
    $pool = DrawPool::make(people(16), exclusionsLeavingOnlyNeighbours(16));
    $drawer = new Drawer;

    for ($round = 0; $round < 1000; $round++) {
        expectValidDraw($pool, $drawer->draw($pool));
    }
});

/**
 * Força bruta: quem, entre todos os sorteios válidos, só aparece com um destino.
 *
 * @return list<string>|null null se não há sorteio válido
 */
function forcedByBruteForce(DrawPool $pool): ?array
{
    $ids = $pool->ids();
    $receivers = [];

    $assign = function (array $pairs, array $left) use (&$assign, &$receivers, $ids, $pool): void {
        $giver = $ids[count($pairs)] ?? null;

        if ($giver === null) {
            foreach ($pairs as $from => $to) {
                $receivers[$from][$to] = true;
            }

            return;
        }

        foreach ($left as $index => $receiver) {
            if ($pool->allows($giver, $receiver)) {
                $assign([...$pairs, $giver => $receiver], array_diff_key($left, [$index => true]));
            }
        }
    };
    $assign([], $ids);

    return $receivers === [] ? null : array_keys(array_filter($receivers, fn (array $options): bool => count($options) === 1));
}

test('recusa o sorteio em que o par de alguém já é conhecido', function () {
    $everyoneButTwo = array_map(fn (int $number): array => ['p1', "p{$number}"], range(3, 10));
    $pool = DrawPool::make(people(10), $everyoneButTwo);
    $drawer = new Drawer;

    $feasibility = $drawer->check($pool);
    expect($feasibility->feasible)->toBeFalse()
        ->and($feasibility->blockedNames)->toBe([])
        ->and($feasibility->forcedNames)->toContain('Pessoa p1')
        ->and(fn () => $drawer->draw($pool))->toThrow(DrawPredictable::class, 'Pessoa p1');
});

test('a checagem de par forçado bate com a força bruta em grupos pequenos', function () {
    $randomizer = new Randomizer(new Mt19937(2026));
    $seen = ['impossível' => 0, 'forçado' => 0, 'livre' => 0];

    for ($round = 0; $round < 600; $round++) {
        $count = $randomizer->getInt(3, 6);
        $exclusions = [];

        for ($a = 1; $a <= $count; $a++) {
            for ($b = $a + 1; $b <= $count; $b++) {
                if ($randomizer->getInt(1, 100) <= 40) {
                    $exclusions[] = ["p{$a}", "p{$b}"];
                }
            }
        }

        $pool = DrawPool::make(people($count), $exclusions);
        $forced = forcedByBruteForce($pool);
        $feasibility = (new Drawer)->check($pool);

        expect($feasibility->blockedNames === [])->toBe($forced !== null)
            ->and($feasibility->forcedNames)->toBe($pool->namesOf($forced ?? []))
            ->and($feasibility->feasible)->toBe($forced === []);
        $seen[$forced === null ? 'impossível' : ($forced === [] ? 'livre' : 'forçado')]++;
    }

    expect(min($seen))->toBeGreaterThan(20);
});

test('grupos pequenos comuns e o grupo cheio continuam viáveis', function (int $count, array $exclusions) {
    $pool = DrawPool::make(people($count), $exclusions);

    expect((new Drawer)->check($pool)->feasible)->toBeTrue();
    expectValidDraw($pool, (new Drawer)->draw($pool));
})->with([
    'três sem exclusão' => [3, []],
    'dois casais' => [4, [['p1', 'p2'], ['p3', 'p4']]],
    'cem pessoas' => [100, []],
    'cem pessoas com muitas exclusões' => [100, exclusionsLeavingOnlyNeighbours(100)],
]);

test('com três pessoas os dois resultados possíveis aparecem em proporção parecida', function () {
    $pool = DrawPool::make(people(3));
    $drawer = new Drawer;
    $firstDrewSecond = 0;

    for ($round = 0; $round < 2000; $round++) {
        $firstDrewSecond += $drawer->draw($pool)['p1'] === 'p2' ? 1 : 0;
    }

    expect($firstDrewSecond)->toBeBetween(800, 1200);
});

test('recusa menos de três participantes', function (int $count) {
    (new Drawer)->draw(DrawPool::make(people($count)));
})->with([1, 2])->throws(NotEnoughParticipants::class);

test('sorteio impossível aponta só os nomes que travam', function (int $count, array $exclusions, array $blocked) {
    $pool = DrawPool::make(people($count), $exclusions);
    $drawer = new Drawer;

    $feasibility = $drawer->check($pool);
    expect($feasibility->feasible)->toBeFalse()
        ->and($feasibility->blockedNames)->toBe($blocked);

    try {
        $drawer->draw($pool);
        $this->fail('O sorteio deveria ser impossível.');
    } catch (DrawImpossible $exception) {
        expect($exception->blockedNames)->toBe($blocked)
            ->and($exception->getMessage())->toContain(implode(', ', $blocked));
    }
})->with([
    'ninguém sobra para uma pessoa' => [
        4, [['p1', 'p2'], ['p1', 'p3'], ['p1', 'p4']], ['Pessoa p1'],
    ],
    'duas pessoas disputam a mesma' => [
        3, [['p1', 'p2']], ['Pessoa p1', 'Pessoa p2'],
    ],
    'três pessoas disputam duas' => [
        5, [['p1', 'p2'], ['p1', 'p3'], ['p2', 'p3']], ['Pessoa p1', 'Pessoa p2', 'Pessoa p3'],
    ],
]);

test('a checagem reconhece grupo viável e grupo pequeno', function () {
    $drawer = new Drawer;

    $viable = $drawer->check(DrawPool::make(people(16), exclusionsLeavingOnlyNeighbours(16)));
    $small = $drawer->check(DrawPool::make(people(2)));

    expect($viable->feasible)->toBeTrue()
        ->and($viable->blockedNames)->toBe([])
        ->and($small->feasible)->toBeFalse()
        ->and($small->blockedNames)->toBe([]);
});

test('com 4 pessoas os 9 desarranjos saem com frequência parecida', function () {
    $pool = DrawPool::make(people(4), []);
    $drawer = new Drawer(randomizer: new Randomizer(new Mt19937(4)));
    $draws = 9000;
    $counts = [];

    for ($round = 0; $round < $draws; $round++) {
        $key = json_encode($drawer->draw($pool));
        $counts[$key] = ($counts[$key] ?? 0) + 1;
    }

    expect($counts)->toHaveCount(9)
        ->and(min($counts))->toBeGreaterThan(800)
        ->and(max($counts))->toBeLessThan(1200);
});
