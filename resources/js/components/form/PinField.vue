<script setup lang="ts">
import FormField from '@/components/form/FormField.vue';
import SecretInput from '@/components/form/SecretInput.vue';
import { pinAttrs } from '@/lib/noAutofill';

defineProps<{
    label: string;
    name: string;
    error?: string;
    hint?: string;
}>();

const model = defineModel<string>({ default: '' });

function onlyDigits(event: Event): void {
    const input = event.target as HTMLInputElement;
    const digits = input.value.replace(/\D/g, '').slice(0, 6);

    if (digits !== input.value) {
        input.value = digits;
    }

    model.value = digits;
}
</script>

<template>
    <FormField
        v-slot="{ id, describedBy, invalid }"
        :label="label"
        :error="error"
        :hint="hint"
    >
        <SecretInput
            :id="id"
            :model-value="model"
            mask-with-css
            :invalid="invalid"
            :described-by="describedBy"
            :name="name"
            class="text-center font-display tracking-[0.5em] sm:tracking-[0.5em]"
            v-bind="pinAttrs"
            @input="onlyDigits"
        />
    </FormField>
</template>
