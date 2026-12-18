<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Copy, PackageCheck } from '@lucide/vue';
import { ref } from 'vue';
import GiftStepper from '@/components/participant/GiftStepper.vue';
import SubmitButton from '@/components/form/SubmitButton.vue';
import { Button } from '@/components/ui/button';
import { copyToClipboard } from '@/lib/share';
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
                >Seu presente foi comprado.</template
            >
            <template v-else-if="gift.status === 'shipped'"
                >Seu presente está a caminho.</template
            >
            <template v-else>Você confirmou que recebeu. Aproveite.</template>
        </p>
        <div
            v-if="gift.tracking_code && gift.status !== 'received'"
            class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink-muted"
        >
            <span>
                Código de rastreio:
                <strong class="text-ink select-all">{{
                    gift.tracking_code
                }}</strong>
            </span>
            <Button
                variant="outline"
                size="sm"
                @click="copyToClipboard(gift.tracking_code, 'Código copiado.')"
            >
                <Copy />
                Copiar código
            </Button>
        </div>
        <div v-if="gift.status !== 'received'" class="flex flex-col gap-2">
            <SubmitButton
                variant="pine"
                class="self-start"
                :processing="busy"
                @click="confirmReceived"
            >
                <PackageCheck />
                Confirmar que recebi
            </SubmitButton>
            <p class="text-[13px] text-ink-subtle">
                Avisa quem tirou você que o presente chegou. Só confirme depois
                de receber.
            </p>
        </div>
    </section>
</template>
