<script setup lang="ts">
import { computed } from 'vue';
import { unreadLabel } from '@/lib/inboxNews';

const props = defineProps<{ count: number; includesGift?: boolean }>();

const label = computed(() =>
    unreadLabel(props.count, props.includesGift ?? false),
);
const shown = computed(() => (props.count > 9 ? '9+' : String(props.count)));
</script>

<template>
    <template v-if="count > 0">
        <!-- Número visível para quem enxerga; texto completo para leitor de tela. -->
        <span
            aria-hidden="true"
            class="absolute -top-1 right-0 grid h-5 min-w-5 place-items-center rounded-full border-2 border-white bg-brand-deep px-1 text-[11px] leading-none font-bold text-white"
            >{{ shown }}</span
        >
        <span class="sr-only">, {{ label }}</span>
    </template>
</template>
