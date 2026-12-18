<script setup lang="ts">
import { nextTick, useTemplateRef, watch } from 'vue';
import type { ChatTheme } from '@/components/chat/chatThemes';
import { formatDay } from '@/lib/format';
import type { Message, MessageSide } from '@/types';

const props = defineProps<{
    messages: Message[];
    side: MessageSide;
    theme: ChatTheme;
}>();

const list = useTemplateRef<HTMLElement>('list');
const NEAR_BOTTOM_PX = 80;
let followEnd = true;

/** Antes de a lista crescer: so acompanha o fim se a pessoa ja estava perto dele. */
watch(
    () => props.messages.length,
    () => {
        const el = list.value;
        followEnd =
            !el ||
            el.scrollHeight - el.scrollTop - el.clientHeight < NEAR_BOTTOM_PX;
    },
    { flush: 'pre' },
);

watch(
    () => props.messages.length,
    async () => {
        await nextTick();

        if (followEnd) {
            list.value?.scrollTo({ top: list.value.scrollHeight });
        }
    },
);
</script>

<template>
    <!-- A região fica sempre no DOM: leitor de tela só anuncia o que entra numa região que já existia. -->
    <div role="log" aria-live="polite" aria-label="Mensagens da conversa">
        <p v-if="!messages.length" class="text-sm text-ink-muted">
            {{ theme.empty }}
        </p>
        <ul
            v-else
            ref="list"
            class="m-0 flex max-h-80 list-none flex-col gap-2 overflow-y-auto p-0"
        >
            <li
                v-for="message in messages"
                :key="message.id"
                class="flex max-w-[85%] flex-col gap-0.5"
                :class="
                    message.side === side
                        ? 'items-end self-end'
                        : 'items-start self-start'
                "
            >
                <p
                    class="rounded-2xl px-3.5 py-2 text-sm leading-relaxed break-words whitespace-pre-line"
                    :class="message.side === side ? theme.mine : theme.theirs"
                >
                    {{ message.body }}
                </p>
                <span class="text-[11px] text-ink-subtle">
                    {{ message.side === side ? 'Você' : 'A outra pessoa' }} ·
                    {{ formatDay(message.created_at) }}
                </span>
            </li>
        </ul>
    </div>
</template>
