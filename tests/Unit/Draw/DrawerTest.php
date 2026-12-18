<?php

use App\Domain\Draw\Drawer;
use App\Domain\Draw\DrawPool;
use App\Exceptions\DrawImpossible;
use App\Exceptions\NotEnoughParticipants;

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

test('encontra a única solução possível', function () {
    $exclusions = [['p1', 'p3'], ['p1', 'p4'], ['p2', 'p3'], ['p2', 'p4']];

    $pairs = (new Drawer)->draw(DrawPool::make(people(4), $exclusions));
    ksort($pairs);

    expect($pairs)->toBe(['p1' => 'p2', 'p2' => 'p1', 'p3' => 'p4', 'p4' => 'p3']);
});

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
