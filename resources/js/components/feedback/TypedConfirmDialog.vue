<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import AppDialog from '@/components/feedback/AppDialog.vue';
import SubmitButton from '@/components/form/SubmitButton.vue';
import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    title: string;
    description: string;
    confirmLabel: string;
    /** Texto que a pessoa precisa digitar para liberar o botao. */
    expected: string;
    fieldLabel: string;
    processing?: boolean;
    error?: string;
}>();

const open = defineModel<boolean>('open', { default: false });
const emit = defineEmits<{ confirm: [typed: string] }>();

const typed = ref('');
const matches = computed(
    () =>
        typed.value.trim().toLocaleLowerCase('pt-BR') ===
        props.expected.trim().toLocaleLowerCase('pt-BR'),
);

watch(open, (value) => {
    if (value) {
        typed.value = '';
    }
});
</script>

<template>
    <AppDialog v-model:open="open" :title="title" :description="description">
        <slot />
        <form
            id="form-digitar"
            @submit.prevent="matches && emit('confirm', typed.trim())"
        >
            <TextField
                v-model="typed"
                :label="fieldLabel"
                :hint="`Digite exatamente: ${expected}`"
                :error="error"
            />
        </form>
        <template #footer>
            <Button variant="outline" type="button" @click="open = false"
                >Cancelar</Button
            >
            <SubmitButton
                form="form-digitar"
                :processing="processing"
                :disabled="!matches"
            >
                {{ confirmLabel }}
            </SubmitButton>
        </template>
    </AppDialog>
</template>
