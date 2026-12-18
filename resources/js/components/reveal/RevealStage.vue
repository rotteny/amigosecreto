<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import EnvelopeSeal from '@/components/reveal/EnvelopeSeal.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

const props = defineProps<{
    ready: boolean;
    /** True enquanto o servidor busca o par; ao terminar sem par, volta ao envelope fechado. */
    loading: boolean;
    instant?: boolean;
}>();
const emit = defineEmits<{ start: []; revealed: [] }>();

const stage = ref<'closed' | 'count'>('closed');
const n = ref(3);
const countDone = ref(false);
let timer: ReturnType<typeof setInterval> | undefined;

function finishIfReady(): void {
    if (countDone.value && props.ready) {
        emit('revealed');
    }
}

function start(): void {
    emit('start');

    if (props.instant) {
        countDone.value = true;
        stage.value = 'count';
        finishIfReady();

        return;
    }

    stage.value = 'count';
    n.value = 3;
    countDone.value = false;
    timer = setInterval(() => {
        n.value -= 1;

        if (n.value <= 0) {
            clearInterval(timer);
            countDone.value = true;
            finishIfReady();
        }
    }, 850);
}

function backToClosed(): void {
    clearInterval(timer);
    countDone.value = false;
    stage.value = 'closed';
    toast.error('Não deu para abrir o envelope. Tente de novo.', {
        id: 'reveal-failed',
    });
}

watch(() => props.ready, finishIfReady);
watch(
    () => props.loading,
    (isLoading, wasLoading) => {
        if (wasLoading && !isLoading && !props.ready) {
            backToClosed();
        }
    },
);
onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <div class="flex flex-col items-center gap-7 text-center">
        <div class="flex flex-col items-center gap-2.5">
            <h2
                class="font-display text-[clamp(28px,4.5vw,44px)] leading-[1.12] font-medium tracking-[-0.02em]"
            >
                {{
                    stage === 'closed'
                        ? instant
                            ? 'Seu amigo secreto está guardado.'
                            : 'Seu amigo secreto está aqui dentro.'
                        : 'Prepare-se…'
                }}
            </h2>
            <p
                class="max-w-[460px] text-[15px] leading-relaxed text-ink-muted sm:text-base"
            >
                {{
                    stage === 'closed'
                        ? 'O sorteio já foi feito. Quando quiser, abra o envelope.'
                        : 'Segure a surpresa por mais um instante.'
                }}
            </p>
        </div>

        <EnvelopeSeal :shaking="stage === 'count'" />

        <template v-if="stage === 'count'">
            <p
                v-if="!countDone"
                role="status"
                aria-live="polite"
                class="animate-count font-display text-[88px] leading-none font-medium text-brand"
            >
                {{ n }}
            </p>
            <p
                v-else
                role="status"
                class="flex items-center gap-2 text-sm text-ink-muted"
            >
                <Spinner class="size-4" />
                Abrindo o envelope…
            </p>
        </template>

        <div v-else class="flex flex-col items-center gap-3.5">
            <Button type="button" size="lg" @click="start">
                {{ instant ? 'Ver novamente' : 'Revelar meu amigo secreto' }}
            </Button>
            <p class="text-[13px] text-ink-subtle">
                Confira longe de olhares curiosos.
            </p>
        </div>
    </div>
</template>
