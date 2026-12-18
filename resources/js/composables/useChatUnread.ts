import { useDocumentVisibility } from '@vueuse/core';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { lastOtherSideId, unreadMessages } from '@/lib/inboxNews';
import { readSeen, writeSeen } from '@/lib/chatSeen';
import type { SeenKind } from '@/lib/chatSeen';
import type { GiftStatus, Message, MessageSide, Receiving } from '@/types';

type Options = {
    token: () => string;
    drawVersion: () => number;
    receiving: () => Receiving | null;
    /** `null` enquanto a pessoa ainda nao revelou quem tirou. */
    giverMessages: () => Message[] | null;
    activeTab: () => string;
};

const KINDS: SeenKind[] = ['giver', 'receiver', 'gift'];

/**
 * Quantas novidades ha em cada aba e quando elas contam como lidas: so com a
 * pagina visivel e a conversa de fato na area visivel da tela. A marca "lida"
 * mora no localStorage (ver lib/chatSeen.ts).
 */
export function useChatUnread(options: Options) {
    const visibility = useDocumentVisibility();
    const pageVisible = computed(() => visibility.value === 'visible');
    const viewing = reactive<Record<MessageSide, boolean>>({
        giver: false,
        receiver: false,
    });
    const seen = reactive<Record<SeenKind, string | null>>({
        giver: null,
        receiver: null,
        gift: null,
    });
    const ready = ref(false);

    onMounted(async () => {
        const values = await Promise.all(
            KINDS.map((kind) =>
                readSeen(options.token(), options.drawVersion(), kind),
            ),
        );
        KINDS.forEach((kind, i) => (seen[kind] = values[i]));
        ready.value = true;
    });

    const giftStatus = computed<GiftStatus | null>(
        () => options.receiving()?.gift.status ?? null,
    );
    const lastId = computed(() => ({
        giver: lastOtherSideId(options.giverMessages() ?? [], 'giver'),
        receiver: lastOtherSideId(
            options.receiving()?.messages ?? [],
            'receiver',
        ),
    }));

    const giftNews = computed<GiftStatus | null>(() => {
        const status = giftStatus.value;
        const isNews = status === 'bought' || status === 'shipped';

        return ready.value && isNews && status !== seen.gift ? status : null;
    });

    const unread = computed(() => {
        if (!ready.value) {
            return { giver: 0, receiver: 0 };
        }

        const giver = options.giverMessages();

        return {
            giver: giver
                ? unreadMessages(giver, 'giver', seen.giver).length
                : 0,
            receiver:
                unreadMessages(
                    options.receiving()?.messages ?? [],
                    'receiver',
                    seen.receiver,
                ).length + (giftNews.value ? 1 : 0),
        };
    });
    const total = computed(() => unread.value.giver + unread.value.receiver);

    function commit(kind: SeenKind, value: string | null): void {
        if (value === null || seen[kind] === value) {
            return;
        }

        seen[kind] = value;
        void writeSeen(options.token(), options.drawVersion(), kind, value);
    }

    watch(
        [
            ready,
            pageVisible,
            () => viewing.giver,
            () => viewing.receiver,
            () => options.activeTab(),
            lastId,
            giftStatus,
        ],
        () => {
            if (!ready.value || !pageVisible.value) {
                return;
            }

            if (viewing.giver) {
                commit('giver', lastId.value.giver);
            }

            if (viewing.receiver) {
                commit('receiver', lastId.value.receiver);
            }

            if (options.activeTab() === 'receiver') {
                commit('gift', giftStatus.value);
            }
        },
        { immediate: true },
    );

    function setViewing(side: MessageSide, visible: boolean): void {
        viewing[side] = visible;
    }

    return { ready, pageVisible, viewing, unread, total, giftNews, setViewing };
}
