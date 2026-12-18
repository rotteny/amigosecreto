<script setup lang="ts">
import FormField from '@/components/form/FormField.vue';
import SecretInput from '@/components/form/SecretInput.vue';
import { secretAttrs } from '@/lib/noAutofill';

defineProps<{
    label: string;
    name: string;
    error?: string;
    hint?: string;
    optional?: boolean;
}>();

const model = defineModel<string>({ default: '' });
</script>

<template>
    <FormField
        v-slot="{ id, describedBy, invalid }"
        :label="label"
        :error="error"
        :hint="hint"
        :optional="optional"
    >
        <SecretInput
            :id="id"
            v-model="model"
            :invalid="invalid"
            :described-by="describedBy"
            :name="name"
            maxlength="72"
            v-bind="secretAttrs"
        />
    </FormField>
</template>
