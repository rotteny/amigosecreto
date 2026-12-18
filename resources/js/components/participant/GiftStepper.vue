<script setup lang="ts">
import { Check } from '@lucide/vue';
import type { GiftStatus } from '@/types';

const props = defineProps<{ status: GiftStatus; tone: 'brand' | 'pine' }>();

const steps: { key: GiftStatus; label: string }[] = [
    { key: 'bought', label: 'Comprado' },
    { key: 'shipped', label: 'Enviado' },
    { key: 'received', label: 'Recebido' },
];
const order: GiftStatus[] = ['none', 'bought', 'shipped', 'received'];

function reached(key: GiftStatus): boolean {
    return order.indexOf(props.status) >= order.indexOf(key);
}
</script>

<template>
    <ol
        class="m-0 flex list-none items-center gap-2 p-0 text-[13px] font-medium"
        aria-label="Andamento do presente"
    >
        <li
            v-for="(step, i) in steps"
            :key="step.key"
            class="flex items-center gap-2"
            :aria-current="status === step.key ? 'step' : undefined"
        >
            <span
                v-if="i > 0"
                aria-hidden="true"
                class="h-px w-4 bg-line sm:w-8"
            />
            <span
                class="grid size-6 place-items-center rounded-full border text-xs"
                :class="
                    reached(step.key)
                        ? tone === 'brand'
                            ? 'border-brand bg-brand text-white'
                            : 'border-pine bg-pine text-white'
                        : 'border-line bg-white text-ink-subtle'
                "
            >
                <Check
                    v-if="reached(step.key)"
                    class="size-3.5"
                    :stroke-width="3"
                />
                <template v-else>{{ i + 1 }}</template>
            </span>
            <span :class="reached(step.key) ? 'text-ink' : 'text-ink-subtle'">{{
                step.label
            }}</span>
        </li>
    </ol>
</template>
