<script setup lang="ts">
import ConfirmDialog from '@/components/feedback/ConfirmDialog.vue';
import TypedConfirmDialog from '@/components/feedback/TypedConfirmDialog.vue';
import type { useOrganizerActions } from '@/composables/useOrganizerActions';

defineProps<{
    actions: ReturnType<typeof useOrganizerActions>;
    count: number;
    adminPath: string;
    groupName: string;
}>();
</script>

<template>
    <ConfirmDialog
        v-model:open="actions.confirmDraw.value"
        title="Realizar o sorteio?"
        :description="`${count} pessoas vão entrar no sorteio. Depois dele, o grupo fica trancado e ninguém é removido sem desfazer o sorteio.`"
        confirm-label="Sortear agora"
        :processing="actions.processing.value"
        @confirm="actions.doDraw()"
    />
    <ConfirmDialog
        v-model:open="actions.confirmUndo.value"
        title="Desfazer o sorteio?"
        description="Isso apaga os pares, todas as mensagens e o status dos presentes. Dá para sortear de novo depois."
        confirm-label="Desfazer sorteio"
        :processing="actions.processing.value"
        @confirm="actions.doUndo()"
    />
    <ConfirmDialog
        v-model:open="actions.confirmRemove.value"
        :title="`Remover ${actions.removing.value?.name ?? 'a pessoa'}?`"
        description="Ela perde o acesso, e os desejos e o endereço dela são apagados. Se quiser, ela pode entrar de novo com um novo PIN."
        confirm-label="Remover"
        :processing="actions.processing.value"
        @confirm="actions.doRemove()"
    />
    <ConfirmDialog
        v-model:open="actions.confirmRemoveExclusion.value"
        title="Apagar essa restrição?"
        description="Essas duas pessoas poderão se tirar no sorteio."
        confirm-label="Apagar"
        :processing="actions.processing.value"
        @confirm="actions.doRemoveExclusion()"
    />
    <TypedConfirmDialog
        v-model:open="actions.confirmDeleteGroup.value"
        title="Apagar o grupo?"
        description="O grupo inteiro é apagado na hora: participantes, desejos, endereços, mensagens e sorteio. Não dá para desfazer."
        confirm-label="Apagar grupo"
        :expected="groupName"
        field-label="Digite o nome do grupo para confirmar"
        :processing="actions.processing.value"
        :error="actions.deleteError.value"
        @confirm="actions.doDeleteGroup(adminPath, $event)"
    />
</template>
