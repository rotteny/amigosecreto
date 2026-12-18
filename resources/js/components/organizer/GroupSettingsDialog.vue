<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import AppDialog from '@/components/feedback/AppDialog.vue';
import SubmitButton from '@/components/form/SubmitButton.vue';
import GroupFields from '@/components/group/GroupFields.vue';
import { Button } from '@/components/ui/button';
import { urls } from '@/lib/urls';
import type { GroupSummary } from '@/types';

const props = defineProps<{ token: string; group: GroupSummary }>();
const open = defineModel<boolean>('open', { default: false });

function initial() {
    return {
        name: props.group.name,
        rules: props.group.rules ?? '',
        gift_value_cents: props.group.gift_value_cents,
        location: props.group.location ?? '',
        join_deadline: props.group.join_deadline ?? '',
        event_date: props.group.event_date,
    };
}

const form = useForm(initial());

watch(open, (value) => {
    if (value) {
        form.defaults(initial()).reset();
        form.clearErrors();
    }
});

function submit(): void {
    form.transform((d) => ({
        ...d,
        rules: d.rules.trim() || null,
        location: d.location.trim() || null,
        join_deadline: d.join_deadline || null,
    })).patch(urls.organizer(props.token), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    });
}
</script>

<template>
    <AppDialog
        v-model:open="open"
        title="Editar dados do grupo"
        description="Dá para mudar tudo até a hora do sorteio."
    >
        <form id="form-editar-grupo" @submit.prevent="submit">
            <GroupFields v-model="form" :errors="form.errors" />
        </form>
        <template #footer>
            <Button variant="outline" type="button" @click="open = false"
                >Cancelar</Button
            >
            <SubmitButton
                form="form-editar-grupo"
                :processing="form.processing"
            >
                Salvar
            </SubmitButton>
        </template>
    </AppDialog>
</template>
