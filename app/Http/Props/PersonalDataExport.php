<?php

namespace App\Http\Props;

use App\Models\Message;
use App\Models\Participant;
use App\Models\Wish;

/** Cópia dos dados da própria pessoa, sem nada que revele quem ela tirou a quem abrir o arquivo. */
final class PersonalDataExport
{
    private const string NOTICE = 'As mensagens que você enviou a quem tirou não estão aqui, porque poderiam revelar o par. Elas continuam no chat da sua página.';

    /** @return array<string, mixed> */
    public static function of(Participant $me): array
    {
        return [
            'nome' => $me->name,
            'desejos' => $me->wishes()->orderBy('id')->get()
                ->map(fn (Wish $wish): array => [
                    'titulo' => $wish->title,
                    'descricao' => $wish->description,
                    'links' => $wish->links,
                ])->all(),
            'entrega' => [
                'endereco' => $me->address,
                'detalhes' => $me->delivery_notes,
                'rastreio' => $me->tracking_code,
            ],
            'conversa_com_quem_me_tirou' => $me->messages()->orderBy('position')->get()
                ->map(fn (Message $message): array => ['lado' => $message->side->value, 'texto' => $message->body])
                ->all(),
            'aviso' => self::NOTICE,
        ];
    }
}
