<script setup lang="ts">
import ChatPanel from '@/components/chat/ChatPanel.vue';
import GiftStatusReceiver from '@/components/participant/GiftStatusReceiver.vue';
import type { Receiving } from '@/types';

defineProps<{
    token: string;
    receiving: Receiving;
    drawVersion: number;
}>();
const emit = defineEmits<{ 'visible-change': [visible: boolean] }>();
</script>

<template>
    <div class="flex flex-col gap-8 py-2">
        <p class="text-[15px] leading-relaxed text-ink-muted">
            Alguém do grupo tirou você. Aqui você conversa com essa pessoa sem
            saber quem é.
        </p>
        <GiftStatusReceiver
            :token="token"
            :gift="receiving.gift"
            :draw-version="drawVersion"
        />
        <ChatPanel
            :token="token"
            side="receiver"
            :messages="receiving.messages"
            :draw-version="drawVersion"
            @visible-change="emit('visible-change', $event)"
        />
    </div>
</template>
