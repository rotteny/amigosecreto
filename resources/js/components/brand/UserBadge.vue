<script setup lang="ts">
import { firstName, initialOf } from '@/lib/format';

defineProps<{ name: string }>();
</script>

<template>
    <div class="flex items-center gap-3 text-sm text-ink-soft">
        <span class="hidden sm:inline">
            Olá,
            <strong class="font-semibold text-ink">{{
                firstName(name)
            }}</strong>
        </span>
        <span
            class="grid size-9 place-items-center rounded-full bg-rose font-display text-base text-brand-dark"
            role="img"
            :aria-label="name"
        >
            {{ initialOf(name) }}
        </span>
    </div>
</template>
