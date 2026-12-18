<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import PasswordField from '@/components/form/PasswordField.vue';
import SubmitButton from '@/components/form/SubmitButton.vue';
import TextField from '@/components/form/TextField.vue';
import { urls } from '@/lib/urls';

const props = defineProps<{ code: string; hasPassword: boolean }>();

const form = useForm({
    code: props.code,
    name: '',
    password: '',
});

function submit(): void {
    form.transform((data) => ({
        ...data,
        password: data.password || null,
    })).post(urls.submitJoin(), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <form class="flex flex-col gap-[18px]" @submit.prevent="submit">
        <TextField
            v-model="form.name"
            label="Seu nome"
            placeholder="Como o pessoal te chama"
            maxlength="60"
            required
            :error="form.errors.name"
        />
        <PasswordField
            v-if="hasPassword"
            v-model="form.password"
            name="gs-entrada-k2"
            label="Senha do grupo"
            :error="form.errors.password"
        />
        <SubmitButton
            size="lg"
            :processing="form.processing"
            :disabled="!form.name.trim()"
        >
            Entrar no grupo
        </SubmitButton>
    </form>
</template>
