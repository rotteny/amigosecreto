<?php

namespace App\Domain\Draw;

/**
 * Quem só tem um destino possível, considerando que todos precisam de um par.
 *
 * A partir de um sorteio válido, ligue cada pessoa a quem hoje tirou cada um dos destinos
 * que ela poderia ter. Trocar de destino só é possível ao longo de um ciclo; quem está
 * sozinho no próprio componente fortemente conexo não tem troca, e o par é previsível.
 * Um passe do algoritmo de Tarjan resolve o grupo todo, em tempo proporcional às regras.
 */
final class ForcedPairs
{
    private int $clock = 0;

    /** @var array<string, int> */
    private array $order = [];

    /** @var array<string, int> */
    private array $low = [];

    /** @var array<string, true> */
    private array $open = [];

    /** @var list<string> */
    private array $stack = [];

    /** @var list<string> */
    private array $forced = [];

    /** @param array<string, string> $giverOf */
    private function __construct(private readonly DrawPool $pool, private readonly array $giverOf) {}

    /**
     * @param  array<string, string>  $pairs  um sorteio válido qualquer
     * @return list<string>
     */
    public static function of(DrawPool $pool, array $pairs): array
    {
        $search = new self($pool, array_flip($pairs));

        foreach ($pool->ids() as $id) {
            if (! isset($search->order[$id])) {
                $search->visit($id);
            }
        }

        return $search->forced;
    }

    private function visit(string $id): void
    {
        $this->order[$id] = $this->low[$id] = $this->clock++;
        $this->stack[] = $id;
        $this->open[$id] = true;

        foreach ($this->giverOf as $receiver => $next) {
            if ($next === $id || ! $this->pool->allows($id, $receiver)) {
                continue;
            }

            if (! isset($this->order[$next])) {
                $this->visit($next);
                $this->low[$id] = min($this->low[$id], $this->low[$next]);
            } elseif (isset($this->open[$next])) {
                $this->low[$id] = min($this->low[$id], $this->order[$next]);
            }
        }

        if ($this->low[$id] === $this->order[$id]) {
            $this->closeComponent($id);
        }
    }

    private function closeComponent(string $root): void
    {
        $members = [];

        do {
            $member = (string) array_pop($this->stack);
            unset($this->open[$member]);
            $members[] = $member;
        } while ($member !== $root);

        if (count($members) === 1) {
            $this->forced[] = $root;
        }
    }
}
