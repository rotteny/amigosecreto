<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { TabsContent, TabsList, TabsRoot, TabsTrigger } from 'reka-ui';
import { nextTick, ref, watch } from 'vue';
import MyDataTab from '@/components/participant/MyDataTab.vue';
import TabUnreadBadge from '@/components/participant/TabUnreadBadge.vue';
import GiverTab from '@/components/reveal/GiverTab.vue';
import ReceiverTab from '@/components/reveal/ReceiverTab.vue';
import { useChatUnread } from '@/composables/useChatUnread';
import { useDrawnMatch } from '@/composables/useDrawnMatch';
import { useNewsToast } from '@/composables/useNewsToast';
import { useVisiblePolling } from '@/composables/useVisiblePolling';
import { refreshProps } from '@/lib/partialRefresh';
import type { MessageSide, ParticipantPageProps } from '@/types';

const props = defineProps<{ token: string; page: ParticipantPageProps }>();
const emit = defineEmits<{ unread: [total: number] }>();

const tab = ref('giver');
const giverRevealed = ref(false);
const { match, loading, load } = useDrawnMatch(() => props.page.match);
const giverMessages = () =>
    giverRevealed.value ? (match.value?.messages ?? null) : null;

const inbox = useChatUnread({
    token: () => props.token,
    drawVersion: () => props.page.group.draw_version,
    receiving: () => props.page.receiving,
    giverMessages,
    activeTab: () => tab.value,
});

/** Abre a aba e leva ate o chat; o conteudo da aba pode levar um quadro para montar. */
async function openChat(side: MessageSide): Promise<void> {
    tab.value = side;

    for (let attempt = 0; attempt < 10; attempt++) {
        await nextTick();
        const chat = document.getElementById(`chat-${side}`);

        if (chat) {
            chat.scrollIntoView({ block: 'center' });
            chat.focus({ preventScroll: true });

            return;
        }

        await new Promise((resolve) => requestAnimationFrame(resolve));
    }
}

useNewsToast({
    ready: () => inbox.ready.value,
    receiving: () => props.page.receiving,
    giverMessages,
    isViewing: (side) => inbox.pageVisible.value && inbox.viewing[side],
    isViewingGift: () => inbox.pageVisible.value && tab.value === 'receiver',
    open: openChat,
});

const inertiaPage = usePage();

/** Atualizacao automatica: so `receiving`, e `match` apenas depois de revelado. */
useVisiblePolling(
    async () => {
        const keys = giverRevealed.value
            ? ['receiving', 'match']
            : ['receiving'];
        const result = await refreshProps(inertiaPage, keys);

        if (result.outcome === 'throttled') {
            return result.retryAfterMs;
        }

        return result.outcome === 'failed' ? 30_000 : undefined;
    },
    { enabled: () => inbox.ready.value },
);

watch(inbox.total, (total) => emit('unread', total), { immediate: true });

const base =
    'relative min-h-11 flex-1 whitespace-nowrap rounded-full border-2 border-transparent px-1 text-[13px] sm:px-3 sm:text-sm font-semibold text-ink-muted transition-colors hover:bg-cream';
</script>

<template>
    <TabsRoot v-model="tab" class="flex flex-col gap-6">
        <TabsList
            aria-label="Áreas"
            class="flex gap-0.5 rounded-full border border-line-soft bg-white p-1 sm:gap-1"
        >
            <TabsTrigger
                value="giver"
                :class="[
                    base,
                    'data-[state=active]:border-brand data-[state=active]:bg-brand data-[state=active]:text-white',
                ]"
            >
                Quem eu tirei
                <TabUnreadBadge :count="inbox.unread.value.giver" />
            </TabsTrigger>
            <TabsTrigger
                value="receiver"
                :class="[
                    base,
                    'data-[state=active]:border-pine data-[state=active]:bg-pine data-[state=active]:text-white',
                ]"
            >
                Quem me tirou
                <TabUnreadBadge
                    :count="inbox.unread.value.receiver"
                    :includes-gift="!!inbox.giftNews.value"
                />
            </TabsTrigger>
            <TabsTrigger
                value="mine"
                :class="[
                    base,
                    'data-[state=active]:border-ink data-[state=active]:bg-ink data-[state=active]:text-white',
                ]"
            >
                Meus dados
            </TabsTrigger>
        </TabsList>

        <TabsContent value="giver" class="outline-offset-4">
            <GiverTab
                v-model:revealed="giverRevealed"
                :token="token"
                :group="page.group"
                :match="match"
                :loading="loading"
                :load="load"
                @visible-change="inbox.setViewing('giver', $event)"
            />
        </TabsContent>
        <TabsContent value="receiver" class="outline-offset-4">
            <ReceiverTab
                v-if="page.receiving"
                :token="token"
                :receiving="page.receiving"
                :draw-version="page.group.draw_version"
                @visible-change="inbox.setViewing('receiver', $event)"
            />
        </TabsContent>
        <TabsContent value="mine" class="outline-offset-4">
            <MyDataTab
                :token="token"
                :group="page.group"
                :me="page.me"
                :participants="page.participants"
                :exclusions="page.exclusions"
                :personal-url="page.personal_url"
            />
        </TabsContent>
    </TabsRoot>
</template>
