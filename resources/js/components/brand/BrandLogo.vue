<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import BrandMark from '@/components/brand/BrandMark.vue';
import { urls } from '@/lib/urls';
</script>

<template>
    <Link
        :href="urls.home()"
        class="flex min-h-11 items-center gap-2.5 text-ink no-underline"
    >
        <BrandMark :size="34" />
        <span
            class="font-display text-[19px] font-semibold tracking-[-0.01em] sm:text-[22px]"
        >
            Amigo Secreto
        </span>
    </Link>
</template>
