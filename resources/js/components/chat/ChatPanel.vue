<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { MessageCircle, Send } from '@lucide/vue';
import { computed, onBeforeUnmount, useId, useTemplateRef, watch } from 'vue';
import ChatMessageList from '@/components/chat/ChatMessageList.vue';
import { chatThemes } from '@/components/chat/chatThemes';
import SubmitButton from '@/components/form/SubmitButton.vue';
import { reloadMatch } from '@/composables/useDrawnMatch';
import { useElementVisible } from '@/composables/useElementVisible';
import { urls } from '@/lib/urls';
import type { Message, MessageSide } from '@/types';

const props = defineProps<{
    token: string;
    side: MessageSide;
    messages: Message[];
    drawVersion: number;
}>();
const emit = defineEmits<{ 'visible-change': [visible: boolean] }>();

const theme = computed(() => chatThemes[props.side]);
const fieldId = useId();
const messageList = useTemplateRef('messageList');
const form = useForm({ side: props.side, body: '' });

function send(): void {
    form.side = props.side;
    form.transform((d) => ({ ...d, draw_version: props.drawVersion })).post(
        urls.messages(props.token),
        {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('body');

                if (props.side === 'giver') {
                    reloadMatch();
                }
            },
        },
    );
}

/** O que importa e a lista de mensagens estar na area visivel, nao o painel todo. */
const visible = useElementVisible(messageList);

watch(visible, (value) => emit('visible-change', value), { immediate: true });
onBeforeUnmount(() => emit('visible-change', false));
</script>

<template>
    <section
        :id="`chat-${side}`"
        tabindex="-1"
        :aria-labelledby="`${fieldId}-t`"
        class="flex flex-col gap-4 rounded-panel border-2 p-4 outline-offset-4 sm:p-5"
        :class="theme.frame"
    >
        <header class="flex flex-col gap-1.5">
            <span
                class="inline-flex items-center gap-1.5 self-start rounded-full px-3 py-1 text-xs font-semibold tracking-[0.06em] uppercase"
                :class="theme.badgeClass"
            >
                <MessageCircle class="size-3.5" aria-hidden="true" />
                {{ theme.badge }}
            </span>
            <h3 :id="`${fieldId}-t`" class="font-display text-xl font-medium">
                {{ theme.title }}
            </h3>
            <p class="text-[13px] text-ink-muted">{{ theme.subtitle }}</p>
        </header>

        <ChatMessageList
            ref="messageList"
            :messages="messages"
            :side="side"
            :theme="theme"
        />

        <form class="flex flex-col gap-2" @submit.prevent="send">
            <label
                :for="fieldId"
                class="text-[13px] font-semibold text-ink-soft"
                >{{ theme.fieldLabel }}</label
            >
            <div class="flex items-end gap-2">
                <textarea
                    :id="fieldId"
                    v-model="form.body"
                    rows="2"
                    maxlength="1000"
                    :placeholder="theme.placeholder"
                    autocomplete="off"
                    class="min-h-12 w-full min-w-0 flex-1 resize-y rounded-xl border border-line bg-white px-3.5 py-3 text-base text-ink placeholder:text-ink-subtle focus:border-brand sm:text-[15px]"
                />
                <SubmitButton
                    :variant="theme.button"
                    size="icon-lg"
                    :processing="form.processing"
                    :disabled="!form.body.trim()"
                    aria-label="Enviar mensagem"
                >
                    <Send />
                </SubmitButton>
            </div>
            <p
                v-if="form.errors.body || form.errors.side"
                role="alert"
                class="text-[13px] font-medium text-brand-dark"
            >
                {{ form.errors.body ?? form.errors.side }}
            </p>
        </form>
    </section>
</template>
