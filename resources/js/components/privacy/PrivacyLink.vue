<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { urls } from '@/lib/urls';
</script>

<template>
    <Link
        :href="urls.privacy()"
        class="font-medium text-brand-dark underline underline-offset-2 hover:text-brand-deep"
    >
        <slot>Privacidade</slot>
    </Link>
</template>
