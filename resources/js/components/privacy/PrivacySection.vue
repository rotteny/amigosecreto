<script setup lang="ts">
defineProps<{ title: string }>();
</script>

<template>
    <section
        class="flex flex-col gap-3 text-[15px] leading-relaxed text-ink-muted"
    >
        <h2 class="font-display text-2xl font-medium text-ink">{{ title }}</h2>
        <slot />
    </section>
</template>
