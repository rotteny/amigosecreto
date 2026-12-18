<?php

namespace App\Actions;

use App\Domain\Vault\Vault;
use App\Models\Participant;
use SensitiveParameter;

/**
 * Abre o envelope com o token do link e acha quem a pessoa tirou. Só lê, e o resultado
 * não pode ir para sessão, cache nem log: quem precisar dele abre o envelope de novo.
 */
final readonly class FindMatch
{
    public function __construct(private Vault $vault) {}

    /** Null se o sorteio não foi feito. */
    public function handle(Participant $giver, #[SensitiveParameter] string $token): ?Participant
    {
        if ($giver->sealed_match === null) {
            return null;
        }

        $payload = $this->vault->open($giver->vaultKeys(), $giver->sealed_match, $token);

        return Participant::query()->where('group_id', $giver->group_id)->findOrFail($payload->receiverId);
    }
}
