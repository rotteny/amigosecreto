<script setup lang="ts">
import { ref, watch } from 'vue';
import TextField from '@/components/form/TextField.vue';
import { centsToInput, parseMoneyToCents } from '@/lib/format';

defineProps<{ label: string; error?: string; optional?: boolean }>();

const cents = defineModel<number | null>({ default: null });
const text = ref(centsToInput(cents.value));

watch(text, (value) => {
    cents.value = parseMoneyToCents(value);
});

watch(cents, (value) => {
    if (value !== parseMoneyToCents(text.value)) {
        text.value = centsToInput(value);
    }
});
</script>

<template>
    <TextField
        v-model="text"
        :label="label"
        :error="error"
        :optional="optional"
        inputmode="decimal"
        placeholder="R$ 80,00"
    />
</template>
