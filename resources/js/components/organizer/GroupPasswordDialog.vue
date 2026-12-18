<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import AppDialog from '@/components/feedback/AppDialog.vue';
import PasswordField from '@/components/form/PasswordField.vue';
import SubmitButton from '@/components/form/SubmitButton.vue';
import { Button } from '@/components/ui/button';
import { urls } from '@/lib/urls';

const props = defineProps<{ token: string; hasPassword: boolean }>();
const open = defineModel<boolean>('open', { default: false });

const form = useForm({ password: '' });

watch(open, (value) => {
    if (value) {
        form.reset();
        form.clearErrors();
    }
});

function save(): void {
    form.put(urls.organizerPassword(props.token), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    });
}

function remove(): void {
    form.transform(() => ({ password: null })).put(
        urls.organizerPassword(props.token),
        {
            preserveScroll: true,
            onSuccess: () => {
                open.value = false;
            },
        },
    );
}
</script>

<template>
    <AppDialog
        v-model:open="open"
        :title="hasPassword ? 'Trocar ou remover a senha' : 'Definir uma senha'"
        description="Quem for entrar no grupo vai precisar da senha. Combine com o pessoal fora do site."
    >
        <form id="form-senha" @submit.prevent="save">
            <PasswordField
                v-model="form.password"
                name="gs-org-k3"
                label="Nova senha"
                hint="Mínimo de 8 caracteres."
                :error="form.errors.password"
            />
        </form>
        <template #footer>
            <Button
                v-if="hasPassword"
                type="button"
                variant="destructive"
                :disabled="form.processing"
                @click="remove"
            >
                Remover senha
            </Button>
            <SubmitButton
                form="form-senha"
                :processing="form.processing"
                :disabled="form.password.length < 8"
            >
                Salvar senha
            </SubmitButton>
        </template>
    </AppDialog>
</template>
