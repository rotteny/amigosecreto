import type { GiftStatus, Message, MessageSide } from '@/types';

/** Mensagens do outro lado depois da ultima vista; sem marca (ou marca perdida), todas. */
export function unreadMessages(
    messages: Message[],
    mySide: MessageSide,
    lastSeenId: string | null,
): Message[] {
    const seenAt =
        lastSeenId === null
            ? -1
            : messages.findIndex((m) => String(m.id) === lastSeenId);

    return messages.filter((m, i) => i > seenAt && m.side !== mySide);
}

export function lastOtherSideId(
    messages: Message[],
    mySide: MessageSide,
): string | null {
    const last = messages.findLast((m) => m.side !== mySide);

    return last ? String(last.id) : null;
}

export type FreshNews = {
    /** Mensagens novas na aba "Quem me tirou" (de quem tirou voce). */
    receiverTab: number;
    /** Mensagens novas na aba "Quem eu tirei" (de quem voce tirou). */
    giverTab: number;
    gift: GiftStatus | null;
};

/** Texto do toast. Nunca leva o nome de ninguem: a tela pode estar a vista de outras pessoas. */
export function newsMessage(news: FreshNews): string {
    const chats = (news.receiverTab > 0 ? 1 : 0) + (news.giverTab > 0 ? 1 : 0);

    if (chats === 2 || (chats === 1 && news.gift)) {
        return 'Você tem novidades nas conversas';
    }

    if (news.receiverTab > 0) {
        return news.receiverTab > 1
            ? 'Quem tirou você mandou mensagens'
            : 'Quem tirou você mandou uma mensagem';
    }

    if (news.giverTab > 0) {
        return 'Quem você tirou respondeu';
    }

    return news.gift === 'shipped'
        ? 'Seu presente está a caminho'
        : 'Seu presente foi comprado';
}

/** Texto para leitor de tela do contador de uma aba. */
export function unreadLabel(count: number, includesGift: boolean): string {
    if (includesGift) {
        return count === 1 ? '1 novidade' : `${count} novidades`;
    }

    return count === 1 ? '1 mensagem nova' : `${count} mensagens novas`;
}
