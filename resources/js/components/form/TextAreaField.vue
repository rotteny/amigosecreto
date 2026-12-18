<script setup lang="ts">
import FormField from '@/components/form/FormField.vue';
import { inputBase } from '@/components/form/fieldStyles';

defineOptions({ inheritAttrs: false });

defineProps<{
    label: string;
    error?: string;
    hint?: string;
    optional?: boolean;
    optionalText?: string;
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
        :optional-text="optionalText"
    >
        <textarea
            :id="id"
            v-model="model"
            :class="[
                inputBase,
                'h-auto min-h-28 resize-y py-3 leading-relaxed',
            ]"
            :aria-invalid="invalid"
            :aria-describedby="describedBy"
            v-bind="$attrs"
        />
    </FormField>
</template>
