<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Lock } from '@lucide/vue';
import TextAreaField from '@/components/form/TextAreaField.vue';
import SubmitButton from '@/components/form/SubmitButton.vue';
import PrivacyLink from '@/components/privacy/PrivacyLink.vue';
import { urls } from '@/lib/urls';

const props = defineProps<{
    token: string;
    address: string | null;
    deliveryNotes: string | null;
}>();

const form = useForm({
    address: props.address ?? '',
    delivery_notes: props.deliveryNotes ?? '',
});

function submit(): void {
    form.transform((d) => ({
        address: d.address.trim() || null,
        delivery_notes: d.delivery_notes.trim() || null,
    })).put(urls.delivery(props.token), { preserveScroll: true });
}
</script>

<template>
    <section aria-labelledby="entrega" class="flex flex-col gap-4">
        <div class="flex flex-col gap-1">
            <h2 id="entrega" class="font-display text-[22px] font-medium">
                Minha entrega
            </h2>
            <p
                class="flex items-start gap-2 text-sm leading-relaxed text-ink-muted"
            >
                <Lock class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                <span
                    >Só quem tirou você vê o endereço. Nem o organizador.
                    <PrivacyLink>Privacidade</PrivacyLink>.</span
                >
            </p>
        </div>
        <form class="flex flex-col gap-4" @submit.prevent="submit">
            <TextAreaField
                v-model="form.address"
                label="Endereço para os Correios"
                maxlength="500"
                optional
                optional-text="opcional, só se o presente for enviado"
                placeholder="Rua, número, bairro, cidade, estado e CEP"
                :error="form.errors.address"
            />
            <TextAreaField
                v-model="form.delivery_notes"
                label="Detalhes da entrega"
                maxlength="1000"
                optional
                placeholder="Ex.: Apto 302, interfone quebrado, ligar ao chegar"
                hint="Não inclua informações de saúde."
                :error="form.errors.delivery_notes"
            />
            <SubmitButton
                class="self-start"
                :processing="form.processing"
                variant="brandOutline"
            >
                Salvar entrega
            </SubmitButton>
        </form>
    </section>
</template>
