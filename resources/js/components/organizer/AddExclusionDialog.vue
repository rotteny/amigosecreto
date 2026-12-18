<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import AppDialog from '@/components/feedback/AppDialog.vue';
import FormField from '@/components/form/FormField.vue';
import SubmitButton from '@/components/form/SubmitButton.vue';
import { inputBase } from '@/components/form/fieldStyles';
import { Button } from '@/components/ui/button';
import { urls } from '@/lib/urls';
import type { OrganizerParticipant } from '@/types';

const props = defineProps<{
    token: string;
    participants: OrganizerParticipant[];
}>();

const open = defineModel<boolean>('open', { default: false });

const form = useForm({ participant_a_id: '', participant_b_id: '' });

const samePerson = computed(
    () =>
        form.participant_a_id !== '' &&
        form.participant_a_id === form.participant_b_id,
);
const ready = computed(
    () =>
        form.participant_a_id !== '' &&
        form.participant_b_id !== '' &&
        !samePerson.value,
);

watch(open, (value) => {
    if (value) {
        form.reset();
        form.clearErrors();
    }
});

function submit(): void {
    form.post(urls.organizerExclusions(props.token), {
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
        title="Nova restrição"
        description="Escolha duas pessoas que não podem se tirar. Vale nos dois sentidos."
    >
        <form
            id="form-restricao"
            class="flex flex-col gap-4"
            @submit.prevent="submit"
        >
            <FormField
                v-for="field in [
                    { key: 'participant_a_id', label: 'Primeira pessoa' },
                    { key: 'participant_b_id', label: 'Segunda pessoa' },
                ] as const"
                :key="field.key"
                v-slot="{ id, describedBy, invalid }"
                :label="field.label"
                :error="
                    form.errors[field.key] ??
                    (field.key === 'participant_b_id' && samePerson
                        ? 'Escolha duas pessoas diferentes.'
                        : undefined)
                "
            >
                <select
                    :id="id"
                    v-model="form[field.key]"
                    :class="inputBase"
                    :aria-invalid="invalid"
                    :aria-describedby="describedBy"
                >
                    <option value="" disabled>Escolha</option>
                    <option v-for="p in participants" :key="p.id" :value="p.id">
                        {{ p.name }}
                    </option>
                </select>
            </FormField>
        </form>
        <template #footer>
            <Button variant="outline" type="button" @click="open = false"
                >Cancelar</Button
            >
            <SubmitButton
                form="form-restricao"
                :processing="form.processing"
                :disabled="!ready"
            >
                Adicionar restrição
            </SubmitButton>
        </template>
    </AppDialog>
</template>
