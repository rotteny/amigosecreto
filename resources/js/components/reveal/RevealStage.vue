<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue';
import EnvelopeSeal from '@/components/reveal/EnvelopeSeal.vue';
import { Button } from '@/components/ui/button';

const emit = defineEmits<{ revealed: [] }>();

const stage = ref<'closed' | 'count'>('closed');
const n = ref(3);
let timer: ReturnType<typeof setInterval> | undefined;

function start(): void {
    stage.value = 'count';
    n.value = 3;
    timer = setInterval(() => {
        n.value -= 1;

        if (n.value <= 0) {
            clearInterval(timer);
            emit('revealed');
        }
    }, 850);
}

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
                        ? 'Seu amigo secreto está aqui dentro.'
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

        <p
            v-if="stage === 'count'"
            role="status"
            aria-live="polite"
            class="animate-count font-display text-[88px] leading-none font-medium text-brand"
        >
            {{ n }}
        </p>

        <div v-else class="flex flex-col items-center gap-3.5">
            <Button type="button" size="lg" @click="start"
                >Revelar meu amigo secreto</Button
            >
            <p class="text-[13px] text-ink-subtle">
                Confira longe de olhares curiosos.
            </p>
        </div>
    </div>
</template>
