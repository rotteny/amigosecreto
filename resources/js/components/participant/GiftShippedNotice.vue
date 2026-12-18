<script setup lang="ts">
import { ref } from 'vue';
import SubmitButton from '@/components/form/SubmitButton.vue';
import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    trackingCode: string | null;
    processing: boolean;
    error?: string;
}>();
const emit = defineEmits<{ save: []; undo: [] }>();

/** O texto do campo: o pai guarda, porque e ele que envia ao servidor. */
const draft = defineModel<string>('draft', { default: '' });
const editing = ref(false);

function startEditing(): void {
    draft.value = props.trackingCode ?? '';
    editing.value = true;
}

function save(): void {
    editing.value = false;
    emit('save');
}
</script>

<template>
    <div class="flex flex-col gap-3">
        <p class="text-sm leading-relaxed text-ink-muted">
            Você avisou que enviou. Falta a pessoa confirmar que recebeu.
        </p>
        <p v-if="trackingCode" class="text-sm text-ink-muted">
            Código de rastreio:
            <strong class="text-ink select-all">{{ trackingCode }}</strong>
        </p>
        <template v-if="editing">
            <TextField
                v-model="draft"
                label="Código de rastreio"
                maxlength="50"
                optional
                placeholder="Ex.: AA123456789BR"
                :error="error"
            />
            <div class="flex flex-wrap gap-2">
                <SubmitButton :processing="processing" @click="save">
                    Salvar código
                </SubmitButton>
                <Button variant="ghost" @click="editing = false">
                    Cancelar
                </Button>
            </div>
        </template>
        <div v-else class="flex flex-wrap gap-x-2">
            <Button
                variant="link"
                size="sm"
                class="px-0"
                :disabled="processing"
                @click="startEditing"
            >
                {{ trackingCode ? 'Corrigir código' : 'Adicionar código' }}
            </Button>
            <Button
                variant="link"
                size="sm"
                class="px-2"
                :disabled="processing"
                @click="emit('undo')"
            >
                Desfazer envio
            </Button>
        </div>
    </div>
</template>
