import { watch } from 'vue';
import { toast } from 'vue-sonner';
import { newsMessage } from '@/lib/inboxNews';
import type { FreshNews } from '@/lib/inboxNews';
import type { GiftStatus, Message, MessageSide, Receiving } from '@/types';

const TOAST_ID = 'chat-news';

type Options = {
    ready: () => boolean;
    receiving: () => Receiving | null;
    giverMessages: () => Message[] | null;
    isViewing: (side: MessageSide) => boolean;
    isViewingGift: () => boolean;
    open: (tab: MessageSide) => void;
};

function otherSideIds(
    messages: Message[] | null,
    mine: MessageSide,
): string[] | null {
    return messages
        ? messages.filter((m) => m.side !== mine).map((m) => String(m.id))
        : null;
}

/**
 * Um toast so por rodada de novidades (varias mensagens viram um aviso). O que ja
 * existia ao abrir a tela, ou ao revelar, nao gera toast: so o contador da aba.
 * Sem nome de ninguem no texto e sem toast quando a pessoa ja esta vendo a conversa.
 */
export function useNewsToast(options: Options): void {
    const known: Record<MessageSide, Set<string> | null> = {
        giver: null,
        receiver: null,
    };
    let knownGift: GiftStatus | null | undefined;

    function freshCount(side: MessageSide, ids: string[] | null): number {
        if (ids === null) {
            return 0;
        }

        const base = known[side];
        known[side] = new Set(ids);

        return base === null ? 0 : ids.filter((id) => !base.has(id)).length;
    }

    function freshGift(status: GiftStatus | null): GiftStatus | null {
        const changed = knownGift !== undefined && status !== knownGift;
        knownGift = status;

        return changed && (status === 'bought' || status === 'shipped')
            ? status
            : null;
    }

    watch(
        () => ({
            ready: options.ready(),
            giver: otherSideIds(options.giverMessages(), 'giver'),
            receiver: otherSideIds(
                options.receiving()?.messages ?? [],
                'receiver',
            ),
            gift: options.receiving()?.gift.status ?? null,
        }),
        (now) => {
            if (!now.ready) {
                return;
            }

            const news: FreshNews = {
                giverTab: freshCount('giver', now.giver),
                receiverTab: freshCount('receiver', now.receiver),
                gift: freshGift(now.gift),
            };

            if (options.isViewing('giver')) news.giverTab = 0;
            if (options.isViewing('receiver')) news.receiverTab = 0;
            if (options.isViewingGift()) news.gift = null;

            if (!news.giverTab && !news.receiverTab && !news.gift) {
                return;
            }

            const target = news.receiverTab || news.gift ? 'receiver' : 'giver';

            toast(newsMessage(news), {
                id: TOAST_ID,
                duration: 10_000,
                action: { label: 'Ver', onClick: () => options.open(target) },
            });
        },
        { immediate: true },
    );
}
