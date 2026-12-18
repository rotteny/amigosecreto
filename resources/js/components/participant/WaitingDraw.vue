<script setup lang="ts">
import { Hourglass } from '@lucide/vue';
</script>

<template>
    <div class="flex items-start gap-4 rounded-panel bg-rose p-5 sm:p-6">
        <span
            class="grid size-11 shrink-0 place-items-center rounded-full bg-white text-brand-dark"
        >
            <Hourglass class="size-5" aria-hidden="true" />
        </span>
        <div class="flex flex-col gap-1">
            <h2 class="font-display text-xl font-medium">
                Esperando o sorteio
            </h2>
            <p class="text-[15px] leading-relaxed text-ink-muted">
                Quando quem organiza sortear, é só voltar aqui pelo seu link
                para ver quem você tirou. Enquanto isso, monte a sua lista de
                desejos e deixe o endereço pronto.
            </p>
        </div>
    </div>
</template>
