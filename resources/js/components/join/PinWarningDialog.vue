<script setup lang="ts">
import AppDialog from '@/components/feedback/AppDialog.vue';
import SubmitButton from '@/components/form/SubmitButton.vue';
import { Button } from '@/components/ui/button';

defineProps<{ processing: boolean }>();

const open = defineModel<boolean>('open', { default: false });
const emit = defineEmits<{ confirm: [] }>();
</script>

<template>
    <AppDialog
        v-model:open="open"
        title="Anote o seu PIN"
        description="O PIN não pode ser recuperado. Se esquecer, não há como ver quem você tirou."
    >
        <p class="text-[15px] leading-relaxed text-ink-muted">
            Nem o organizador nem o site guardam o seu PIN. Anote em um lugar
            seguro e guarde junto com o seu link pessoal.
        </p>
        <template #footer>
            <Button variant="outline" type="button" @click="open = false">
                Voltar e conferir
            </Button>
            <SubmitButton
                type="button"
                :processing="processing"
                @click="emit('confirm')"
            >
                Entendi, entrar no grupo
            </SubmitButton>
        </template>
    </AppDialog>
</template>
