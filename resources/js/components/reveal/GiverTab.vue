<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import ChatPanel from '@/components/chat/ChatPanel.vue';
import GiftStatusGiver from '@/components/participant/GiftStatusGiver.vue';
import MatchCard from '@/components/reveal/MatchCard.vue';
import MatchDetails from '@/components/reveal/MatchDetails.vue';
import RevealStage from '@/components/reveal/RevealStage.vue';
import VaultLocked from '@/components/reveal/VaultLocked.vue';
import { hasSeenReveal, markRevealSeen } from '@/lib/revealSeen';
import { urls } from '@/lib/urls';
import { usePreferredReducedMotion } from '@vueuse/core';
import type { GroupSummary, Vault } from '@/types';

const props = defineProps<{
    token: string;
    group: GroupSummary;
    vault: Vault;
}>();

const revealed = ref(false);
const checked = ref(false);
const hiding = ref(false);
const reducedMotion = usePreferredReducedMotion();

onMounted(async () => {
    const seen = await hasSeenReveal(
        props.group.code,
        props.group.draw_version,
    );

    revealed.value = seen || reducedMotion.value === 'reduce';
    checked.value = true;

    if (revealed.value) {
        void markRevealSeen(props.group.code, props.group.draw_version);
    }
});

function onRevealed(): void {
    revealed.value = true;
    void markRevealSeen(props.group.code, props.group.draw_version);
}

function hide(): void {
    hiding.value = true;
    router.delete(urls.vault(props.token), {
        preserveScroll: true,
        onFinish: () => {
            hiding.value = false;
        },
    });
}
</script>

<template>
    <div class="flex flex-col gap-10 py-2">
        <VaultLocked v-if="!vault.open || !vault.match" :token="token" />

        <template v-else-if="checked">
            <RevealStage v-if="!revealed" @revealed="onRevealed" />
            <template v-else>
                <MatchCard
                    :name="vault.match.name"
                    :group="group"
                    :hiding="hiding"
                    @hide="hide"
                />
                <MatchDetails :match="vault.match" />
                <GiftStatusGiver :token="token" :gift="vault.match.gift" />
                <ChatPanel
                    :token="token"
                    side="giver"
                    :messages="vault.match.messages"
                />
            </template>
        </template>
    </div>
</template>
