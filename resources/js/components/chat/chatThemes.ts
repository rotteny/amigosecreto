import type { MessageSide } from '@/types';

export type ChatTheme = {
    title: string;
    subtitle: string;
    fieldLabel: string;
    placeholder: string;
    badge: string;
    empty: string;
    frame: string;
    badgeClass: string;
    mine: string;
    theirs: string;
    button: 'default' | 'pine';
};

/** `side` e o lado de quem esta escrevendo: giver (quem presenteia) ou receiver. */
export const chatThemes: Record<MessageSide, ChatTheme> = {
    giver: {
        title: 'Conversa com quem você tirou',
        subtitle: 'Essa pessoa não sabe que é você.',
        fieldLabel: 'Mensagem para quem você tirou',
        placeholder: 'Pergunte algo sem se entregar',
        badge: 'Você presenteia',
        empty: 'Nenhuma mensagem ainda. Dá para tirar dúvidas sobre o presente sem se entregar.',
        frame: 'border-brand bg-rose/40',
        badgeClass: 'bg-brand text-white',
        mine: 'bg-brand text-white',
        theirs: 'bg-white text-ink border border-rose-line',
        button: 'default',
    },
    receiver: {
        title: 'Conversa com quem tirou você',
        subtitle: 'Você não sabe quem é, e tudo bem.',
        fieldLabel: 'Resposta para quem tirou você',
        placeholder: 'Responda sem revelar pistas demais',
        badge: 'Você recebe',
        empty: 'Nenhuma mensagem ainda. Quem tirou você pode escrever aqui quando quiser.',
        frame: 'border-pine bg-pine-soft',
        badgeClass: 'bg-pine text-white',
        mine: 'bg-pine text-white',
        theirs: 'bg-white text-ink border border-pine-line',
        button: 'pine',
    },
};
