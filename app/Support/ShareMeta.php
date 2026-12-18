<?php

namespace App\Support;

use App\Models\Group;

/**
 * Metatags de compartilhamento (Open Graph e Twitter Card), escritas no HTML do servidor
 * porque os robôs de prévia não rodam JavaScript. Só carrega o nome do grupo: nunca nome de
 * participante nem quem tirou quem. Links com token não levam og:url.
 */
final readonly class ShareMeta
{
    public const int IMAGE_WIDTH = 1200;

    public const int IMAGE_HEIGHT = 630;

    public const string IMAGE_TYPE = 'image/png';

    public const string ORGANIZER_IMAGE = '/images/share/organizador.png';

    public const string PARTICIPANT_IMAGE = '/images/share/participante.png';

    public const string INVITE_IMAGE = '/images/share/convite.png';

    public const string DEFAULT_DESCRIPTION = 'Amigo secreto da turma, sorteado em segundos. Só o seu link mostra quem você tirou.';

    private const array PUBLIC_ROUTES = ['home', 'privacy', 'join.show'];

    public function __construct(
        public string $title,
        public string $description,
        public string $image,
        public string $imageAlt,
        public ?string $url = null,
    ) {}

    public static function default(): self
    {
        return new self(
            title: (string) config('app.name'),
            description: self::DEFAULT_DESCRIPTION,
            image: asset(self::INVITE_IMAGE),
            imageAlt: 'Caixa Secreta, amigo secreto da turma',
            url: self::currentPublicUrl(),
        );
    }

    public static function organizer(Group $group): self
    {
        return new self(
            title: $group->name.' · Painel do organizador',
            description: 'Link secreto de quem organiza. Guarde e não compartilhe: ele dá acesso ao painel do grupo.',
            image: asset(self::ORGANIZER_IMAGE),
            imageAlt: 'Painel do organizador da Caixa Secreta',
        );
    }

    public static function participant(Group $group): self
    {
        $drawn = $group->isDrawn();

        return new self(
            title: $group->name.($drawn ? ' · Seu amigo secreto já saiu' : ' · Seu link pessoal'),
            description: $drawn
                ? 'Abra o envelope e descubra quem você tirou. Este link é só seu: não compartilhe.'
                : 'Monte sua lista de desejos enquanto o sorteio não sai. Este link é só seu: não compartilhe.',
            image: asset(self::PARTICIPANT_IMAGE),
            imageAlt: 'Link pessoal de participante da Caixa Secreta',
        );
    }

    public static function invite(Group $group): self
    {
        return new self(
            title: 'Convite: '.$group->name,
            description: self::inviteDescription($group),
            image: asset(self::INVITE_IMAGE),
            imageAlt: 'Convite para um amigo secreto na Caixa Secreta',
            url: route('join.show', $group->code),
        );
    }

    /** Com senha, só o nome do grupo: é tudo que a tela de entrar mostra a quem ainda não entrou. */
    private static function inviteDescription(Group $group): string
    {
        if ($group->joinBlock() !== null) {
            return 'As entradas deste grupo estão encerradas.';
        }

        $details = $group->hasPassword() ? '' : self::exchangeSummary($group);

        return trim($details.' Entre no amigo secreto com o código '.$group->code.'.');
    }

    private static function exchangeSummary(Group $group): string
    {
        $summary = 'Troca em '.$group->event_date->format('d/m');

        if ($group->gift_value_cents !== null) {
            $summary .= ', presentes de até '.self::money($group->gift_value_cents);
        }

        return $summary.'.';
    }

    private static function money(int $cents): string
    {
        $decimals = $cents % 100 === 0 ? 0 : 2;

        return 'R$ '.number_format($cents / 100, $decimals, ',', '.');
    }

    private static function currentPublicUrl(): ?string
    {
        return request()->routeIs(...self::PUBLIC_ROUTES) ? url()->current() : null;
    }
}
