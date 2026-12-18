<script setup lang="ts">
import AppFooter from '@/components/brand/AppFooter.vue';
import AppHeader from '@/components/brand/AppHeader.vue';
import { Toaster } from '@/components/ui/sonner';

defineProps<{ userName?: string }>();
</script>

<template>
    <div class="flex min-h-screen flex-col bg-white text-ink">
        <a
            href="#conteudo"
            class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-3"
        >
            Ir para o conteúdo
        </a>
        <AppHeader :user-name="userName" />
        <main id="conteudo" class="flex flex-1 flex-col">
            <slot />
        </main>
        <AppFooter />
        <Toaster position="top-center" />
    </div>
</template>
