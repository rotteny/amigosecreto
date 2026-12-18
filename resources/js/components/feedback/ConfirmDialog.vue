<script setup lang="ts">
import AppDialog from '@/components/feedback/AppDialog.vue';
import SubmitButton from '@/components/form/SubmitButton.vue';
import { Button } from '@/components/ui/button';

withDefaults(
    defineProps<{
        title: string;
        description: string;
        confirmLabel: string;
        cancelLabel?: string;
        processing?: boolean;
    }>(),
    { cancelLabel: 'Cancelar', processing: false },
);

const open = defineModel<boolean>('open', { default: false });
const emit = defineEmits<{ confirm: [] }>();
</script>

<template>
    <AppDialog v-model:open="open" :title="title" :description="description">
        <slot />
        <template #footer>
            <Button variant="outline" type="button" @click="open = false">
                {{ cancelLabel }}
            </Button>
            <SubmitButton
                type="button"
                :processing="processing"
                @click="emit('confirm')"
            >
                {{ confirmLabel }}
            </SubmitButton>
        </template>
    </AppDialog>
</template>
