<script setup lang="ts">
import FormField from '@/components/form/FormField.vue';
import { inputBase } from '@/components/form/fieldStyles';
import { plainTextAttrs } from '@/lib/noAutofill';

defineOptions({ inheritAttrs: false });

defineProps<{
    label: string;
    error?: string;
    hint?: string;
    optional?: boolean;
    srOnlyLabel?: boolean;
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
        :sr-only-label="srOnlyLabel"
    >
        <input
            :id="id"
            v-model="model"
            :class="inputBase"
            :aria-invalid="invalid"
            :aria-describedby="describedBy"
            v-bind="{ ...plainTextAttrs, ...$attrs }"
        />
    </FormField>
</template>
