<script setup lang="ts">
import { usePreferredReducedMotion } from '@vueuse/core';
import { onMounted, ref } from 'vue';
import ChatPanel from '@/components/chat/ChatPanel.vue';
import GiftStatusGiver from '@/components/participant/GiftStatusGiver.vue';
import MatchCard from '@/components/reveal/MatchCard.vue';
import MatchDetails from '@/components/reveal/MatchDetails.vue';
import RevealStage from '@/components/reveal/RevealStage.vue';
import { useDrawnMatch } from '@/composables/useDrawnMatch';
import { hasSeenReveal, markRevealSeen } from '@/lib/revealSeen';
import type { DrawnMatch, GroupSummary } from '@/types';

const props = defineProps<{
    token: string;
    group: GroupSummary;
    match?: DrawnMatch | null;
}>();

const { match, loading, load } = useDrawnMatch(() => props.match);
const revealed = ref(false);
const seen = ref(false);
const reducedMotion = usePreferredReducedMotion();

onMounted(async () => {
    const seen_ = await hasSeenReveal(
        props.group.code,
        props.group.draw_version,
        props.token,
    );

    seen.value = seen_;

    if (seen_ || reducedMotion.value === 'reduce') {
        await load();
        revealed.value = true;
        void markRevealSeen(
            props.group.code,
            props.group.draw_version,
            props.token,
        );
    }
});

function onRevealed(): void {
    revealed.value = true;
    seen.value = true;
    void markRevealSeen(
        props.group.code,
        props.group.draw_version,
        props.token,
    );
}

/** "Esconder" so fecha na tela; o servidor nao guarda estado de abertura. */
function hide(): void {
    revealed.value = false;
}
</script>

<template>
    <div class="flex flex-col gap-10 py-2">
        <template v-if="revealed && match">
            <MatchCard :name="match.name" :group="group" @hide="hide" />
            <MatchDetails :match="match" />
            <GiftStatusGiver
                :token="token"
                :gift="match.gift"
                :draw-version="group.draw_version"
            />
            <ChatPanel
                :token="token"
                side="giver"
                :messages="match.messages"
                :draw-version="group.draw_version"
            />
        </template>
        <RevealStage
            v-else
            :ready="!!match"
            :loading="loading"
            :instant="seen || reducedMotion === 'reduce'"
            @start="load"
            @revealed="onRevealed"
        />
    </div>
</template>
