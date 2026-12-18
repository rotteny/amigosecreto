<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import GiftStepper from '@/components/participant/GiftStepper.vue';
import SubmitButton from '@/components/form/SubmitButton.vue';
import TextField from '@/components/form/TextField.vue';
import { reloadMatch } from '@/composables/useDrawnMatch';
import { urls } from '@/lib/urls';
import type { Gift } from '@/types';

const props = defineProps<{
    token: string;
    gift: Gift;
    drawVersion: number;
}>();

const form = useForm({
    status: 'bought' as 'bought' | 'shipped',
    tracking_code: props.gift.tracking_code ?? '',
});

function mark(status: 'bought' | 'shipped'): void {
    form.transform((d) => ({
        draw_version: props.drawVersion,
        status,
        tracking_code:
            status === 'shipped' ? d.tracking_code.trim() || null : null,
    })).put(urls.gift(props.token), {
        preserveScroll: true,
        onSuccess: reloadMatch,
    });
}
</script>

<template>
    <section aria-labelledby="presente-dar" class="flex flex-col gap-4">
        <h3 id="presente-dar" class="font-display text-xl font-medium">
            Status do presente
        </h3>
        <GiftStepper :status="gift.status" tone="brand" />
        <p
            v-if="gift.status === 'received'"
            class="text-sm font-medium text-brand-dark"
        >
            Presente recebido. Missão cumprida.
        </p>
        <template v-else>
            <TextField
                v-model="form.tracking_code"
                label="Código de rastreio"
                maxlength="50"
                optional
                placeholder="Ex.: AA123456789BR"
                :error="form.errors.tracking_code"
            />
            <div class="flex flex-wrap gap-2">
                <SubmitButton
                    type="button"
                    variant="outline"
                    :disabled="gift.status !== 'none'"
                    :processing="form.processing"
                    @click="mark('bought')"
                >
                    Já comprei
                </SubmitButton>
                <SubmitButton
                    type="button"
                    :disabled="gift.status === 'none'"
                    :processing="form.processing"
                    @click="mark('shipped')"
                >
                    Já enviei
                </SubmitButton>
            </div>
            <p
                v-if="gift.status === 'none'"
                class="text-[13px] text-ink-subtle"
            >
                Marque “Já comprei” primeiro. Depois, avise quando enviar.
            </p>
            <p
                v-if="form.errors.status"
                role="alert"
                class="text-[13px] font-medium text-brand-dark"
            >
                {{ form.errors.status }}
            </p>
        </template>
    </section>
</template>
