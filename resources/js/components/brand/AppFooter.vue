<script setup lang="ts">
import PrivacyLink from '@/components/privacy/PrivacyLink.vue';
</script>

<template>
    <footer
        class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 px-5 py-6 text-[13px] text-ink-subtle sm:px-[clamp(20px,5vw,80px)]"
    >
        <span>Amigo Secreto · feito para o fim de ano</span>
        <span class="flex flex-wrap items-center gap-x-5 gap-y-1">
            <PrivacyLink class="inline-flex min-h-11 items-center" />
            <span>Gorila Software House</span>
        </span>
    </footer>
</template>
