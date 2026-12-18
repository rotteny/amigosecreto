<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import BrandMark from '@/components/brand/BrandMark.vue';
import CenteredCard from '@/components/layout/CenteredCard.vue';
import { buttonVariants } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { urls } from '@/lib/urls';
import type { ErrorPageProps } from '@/types';

const props = defineProps<ErrorPageProps>();

const copy = computed(() => {
    switch (props.status) {
        case 404:
            return {
                title: 'Esse link não funciona mais',
                text: 'Ele pode ter sido digitado errado ou o grupo já foi apagado. Os grupos saem do ar 30 dias depois da data da troca.',
            };
        case 403:
            return {
                title: 'Você não pode abrir isso',
                text: 'Esse endereço não é seu. Use o link pessoal que você recebeu ao entrar no grupo.',
            };
        case 419:
            return {
                title: 'A página expirou',
                text: 'Ficou muito tempo aberta. Volte ao início e tente de novo.',
            };
        case 429:
            return {
                title: 'Muitas tentativas',
                text: 'Espere alguns minutos e tente de novo.',
            };
        default:
            return {
                title: 'Algo deu errado do nosso lado',
                text: 'Tente de novo em instantes.',
            };
    }
});
</script>

<template>
    <Head :title="copy.title" />

    <AppLayout>
        <CenteredCard>
            <div class="flex flex-col items-start gap-5">
                <BrandMark :size="64" />
                <p class="font-display text-[15px] text-brand">
                    Erro {{ status }}
                </p>
                <h1
                    class="font-display text-[clamp(30px,5vw,40px)] leading-tight font-medium tracking-[-0.02em]"
                >
                    {{ copy.title }}
                </h1>
                <p class="text-base leading-relaxed text-ink-muted">
                    {{ copy.text }}
                </p>
                <div class="flex flex-wrap gap-3">
                    <Link
                        :href="urls.home()"
                        :class="buttonVariants({ size: 'lg' })"
                    >
                        Ir para o início
                    </Link>
                    <Link
                        :href="urls.myGroups()"
                        :class="
                            buttonVariants({ variant: 'outline', size: 'lg' })
                        "
                    >
                        Meus grupos
                    </Link>
                </div>
            </div>
        </CenteredCard>
    </AppLayout>
</template>
