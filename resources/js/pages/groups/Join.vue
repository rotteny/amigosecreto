<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import CenteredCard from '@/components/layout/CenteredCard.vue';
import CodeLookupForm from '@/components/join/CodeLookupForm.vue';
import JoinBlocked from '@/components/join/JoinBlocked.vue';
import JoinPrivacyNote from '@/components/join/JoinPrivacyNote.vue';
import JoinForm from '@/components/join/JoinForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { JoinPageProps } from '@/types';

defineProps<JoinPageProps>();
</script>

<template>
    <Head title="Entrar no grupo" />

    <AppLayout>
        <CenteredCard>
            <template v-if="group && group.joinable && code">
                <header class="flex flex-col gap-2">
                    <p
                        class="text-[13px] font-semibold tracking-[0.04em] text-brand-dark uppercase"
                    >
                        Código {{ code }}
                    </p>
                    <h1
                        class="font-display text-[clamp(30px,5vw,40px)] leading-tight font-medium tracking-[-0.02em]"
                    >
                        Entrar em {{ group.name }}
                    </h1>
                    <p class="text-[15px] leading-relaxed text-ink-muted">
                        Ao entrar, você recebe um link pessoal. É por ele que
                        você vê quem tirou depois do sorteio, então guarde bem.
                    </p>
                </header>
                <JoinForm :code="code" :has-password="group.has_password" />
                <JoinPrivacyNote />
            </template>

            <template v-else-if="group">
                <h1
                    class="font-display text-[clamp(30px,5vw,40px)] leading-tight font-medium"
                >
                    {{ group.name }}
                </h1>
                <JoinBlocked :group-name="group.name" :reason="group.reason" />
            </template>

            <template v-else>
                <header class="flex flex-col gap-2">
                    <h1
                        class="font-display text-[clamp(30px,5vw,40px)] leading-tight font-medium tracking-[-0.02em]"
                    >
                        Entrar com código
                    </h1>
                    <p
                        v-if="code"
                        role="alert"
                        class="text-[15px] font-medium text-brand-dark"
                    >
                        Não encontramos nenhum grupo com o código {{ code }}.
                        Confira e tente de novo.
                    </p>
                </header>
                <CodeLookupForm :initial-code="code" />
            </template>
        </CenteredCard>
    </AppLayout>
</template>
