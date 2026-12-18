<?php

namespace App\Support;

use App\Actions\OpenedMatch;
use App\Exceptions\VaultClosed;
use App\Models\Group;
use App\Models\Participant;
use Illuminate\Contracts\Session\Session;

/**
 * Cofre aberto, só na sessão cifrada. Vale por 30 minutos, para um participante e
 * uma versão do sorteio; as três coisas são conferidas a cada uso.
 */
final readonly class VaultSession
{
    public const int TTL_MINUTES = 30;

    public function __construct(private Session $session) {}

    public function open(Participant $giver, OpenedMatch $match): void
    {
        $this->session->put($this->key($giver), [
            'receiver_id' => $match->receiver->id,
            'draw_version' => $match->drawVersion,
            'expires_at' => now()->addMinutes(self::TTL_MINUTES)->getTimestamp(),
        ]);
    }

    public function close(Participant $giver): void
    {
        $this->session->forget($this->key($giver));
    }

    /** Quem $giver tirou, ou null se o cofre está fechado, vencido ou é de outro sorteio. */
    public function receiver(Participant $giver, Group $group): ?Participant
    {
        /** @var array{receiver_id: string, draw_version: int, expires_at: int}|null $opened */
        $opened = $this->session->get($this->key($giver));

        if ($opened === null) {
            return null;
        }

        $isValid = $group->isDrawn()
            && $opened['draw_version'] === $group->draw_version
            && $opened['expires_at'] > now()->getTimestamp();

        if (! $isValid) {
            $this->close($giver);

            return null;
        }

        return $group->participants()->find($opened['receiver_id']);
    }

    /** @throws VaultClosed */
    public function receiverOrFail(Participant $giver, Group $group): Participant
    {
        return $this->receiver($giver, $group) ?? throw new VaultClosed;
    }

    private function key(Participant $giver): string
    {
        return "vault.{$giver->id}";
    }
}
