<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import SubmitButton from '@/components/form/SubmitButton.vue';
import TextField from '@/components/form/TextField.vue';
import { urls } from '@/lib/urls';

const props = defineProps<{ token: string; name: string; drawn: boolean }>();

const form = useForm({ name: props.name });

function submit(): void {
    form.put(urls.participantName(props.token), { preserveScroll: true });
}
</script>

<template>
    <form class="flex flex-wrap items-end gap-3" @submit.prevent="submit">
        <div class="min-w-48 flex-1">
            <TextField
                v-model="form.name"
                label="Nome ou apelido"
                maxlength="60"
                required
                :disabled="drawn"
                :hint="
                    drawn
                        ? 'Depois do sorteio o nome não muda, porque quem tirou você depende dele.'
                        : undefined
                "
                :error="form.errors.name"
            />
        </div>
        <SubmitButton
            v-if="!drawn"
            variant="outline"
            :processing="form.processing"
            :disabled="!form.name.trim() || form.name.trim() === name"
        >
            Corrigir nome
        </SubmitButton>
    </form>
</template>
