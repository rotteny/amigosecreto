<?php

namespace App\Actions;

use App\Domain\Vault\Vault;
use App\Exceptions\GroupNotDrawn;
use App\Exceptions\VaultNotOpened;
use App\Models\Participant;
use SensitiveParameter;

/** Só lê: abrir o cofre não pode deixar rastro no banco. */
final readonly class OpenVault
{
    public function __construct(private Vault $vault) {}

    /**
     * @throws GroupNotDrawn
     * @throws VaultNotOpened
     */
    public function handle(
        Participant $participant,
        #[SensitiveParameter] string $token,
        #[SensitiveParameter] string $pin,
    ): OpenedMatch {
        if ($participant->sealed_match === null) {
            throw new GroupNotDrawn;
        }

        $payload = $this->vault->open($participant->vaultKeys(), $participant->sealed_match, $token, $pin);
        $receiver = Participant::query()
            ->where('group_id', $participant->group_id)
            ->findOrFail($payload->receiverId);

        return new OpenedMatch($receiver, $payload->drawVersion);
    }
}
