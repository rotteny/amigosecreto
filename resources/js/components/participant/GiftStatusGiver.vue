<script setup lang="ts">
import GiftShippedNotice from '@/components/participant/GiftShippedNotice.vue';
import GiftStepper from '@/components/participant/GiftStepper.vue';
import SubmitButton from '@/components/form/SubmitButton.vue';
import TextField from '@/components/form/TextField.vue';
import { useGiftUpdate } from '@/composables/useGiftUpdate';
import type { Gift } from '@/types';

const props = defineProps<{
    token: string;
    gift: Gift;
    drawVersion: number;
}>();

const { form, shown, mark } = useGiftUpdate(
    () => props.token,
    () => props.drawVersion,
    () => props.gift,
);
</script>

<template>
    <section aria-labelledby="presente-dar" class="flex flex-col gap-4">
        <header class="flex flex-col gap-1">
            <h3 id="presente-dar" class="font-display text-xl font-medium">
                Avise sobre o presente
            </h3>
            <p class="text-[13px] text-ink-muted">
                Quem você tirou vê o andamento, sem saber que é você.
            </p>
        </header>
        <GiftStepper :status="shown.status" tone="brand" />

        <p
            v-if="shown.status === 'received'"
            class="text-sm font-medium text-brand-dark"
        >
            Presente recebido. Missão cumprida.
        </p>
        <GiftShippedNotice
            v-else-if="shown.status === 'shipped'"
            v-model:draft="form.tracking_code"
            :tracking-code="shown.tracking_code"
            :processing="form.processing"
            :error="form.errors.tracking_code"
            @save="mark('shipped')"
            @undo="mark('bought')"
        />
        <div v-else-if="shown.status === 'bought'" class="flex flex-col gap-3">
            <TextField
                v-model="form.tracking_code"
                label="Código de rastreio"
                maxlength="50"
                optional
                placeholder="Ex.: AA123456789BR"
                hint="Para envio pelos Correios. A pessoa vai ver este código. Vai entregar em mãos? Não precisa marcar."
                :error="form.errors.tracking_code"
            />
            <SubmitButton
                class="self-start"
                :disabled="form.processing"
                @click="mark('shipped')"
            >
                Avisar que enviei
            </SubmitButton>
        </div>
        <SubmitButton
            v-else
            class="self-start"
            :processing="form.processing"
            @click="mark('bought')"
        >
            Avisar que já comprei
        </SubmitButton>

        <p
            v-if="form.errors.status"
            role="alert"
            class="text-[13px] font-medium text-brand-dark"
        >
            {{ form.errors.status }}
        </p>
    </section>
</template>
