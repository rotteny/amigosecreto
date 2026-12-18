<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { PackageCheck } from '@lucide/vue';
import { ref } from 'vue';
import GiftStepper from '@/components/participant/GiftStepper.vue';
import SubmitButton from '@/components/form/SubmitButton.vue';
import { urls } from '@/lib/urls';
import type { Gift } from '@/types';

const props = defineProps<{
    token: string;
    gift: Gift;
    drawVersion: number;
}>();
const busy = ref(false);

function confirmReceived(): void {
    busy.value = true;
    router.put(
        urls.received(props.token),
        { draw_version: props.drawVersion },
        {
            preserveScroll: true,
            onFinish: () => {
                busy.value = false;
            },
        },
    );
}
</script>

<template>
    <section aria-labelledby="presente-receber" class="flex flex-col gap-4">
        <h3 id="presente-receber" class="font-display text-xl font-medium">
            Seu presente
        </h3>
        <GiftStepper :status="gift.status" tone="pine" />
        <p class="text-sm leading-relaxed text-ink-muted">
            <template v-if="gift.status === 'none'"
                >Ainda não há novidades sobre o seu presente.</template
            >
            <template v-else-if="gift.status === 'bought'"
                >Seu presente já foi comprado.</template
            >
            <template v-else-if="gift.status === 'shipped'">
                Seu presente está a caminho.
                <template v-if="gift.tracking_code">
                    Código de rastreio:
                    <strong class="select-all">{{ gift.tracking_code }}</strong>
                </template>
            </template>
            <template v-else>Você confirmou que recebeu. Aproveite.</template>
        </p>
        <SubmitButton
            v-if="gift.status !== 'received'"
            variant="pine"
            class="self-start"
            :processing="busy"
            @click="confirmReceived"
        >
            <PackageCheck />
            Recebi meu presente
        </SubmitButton>
    </section>
</template>
