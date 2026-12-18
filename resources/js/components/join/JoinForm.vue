<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import PasswordField from '@/components/form/PasswordField.vue';
import PinField from '@/components/form/PinField.vue';
import SubmitButton from '@/components/form/SubmitButton.vue';
import TextField from '@/components/form/TextField.vue';
import PinWarningDialog from '@/components/join/PinWarningDialog.vue';
import { urls } from '@/lib/urls';

const props = defineProps<{ code: string; hasPassword: boolean }>();

const form = useForm({
    code: props.code,
    name: '',
    password: '',
    pin: '',
    pin_confirmation: '',
});

const confirming = ref(false);

const pinsMismatch = computed(
    () => form.pin_confirmation !== '' && form.pin !== form.pin_confirmation,
);
const pinsReady = computed(
    () => /^\d{6}$/.test(form.pin) && form.pin === form.pin_confirmation,
);
const confirmError = computed(
    () =>
        form.errors.pin_confirmation ??
        (pinsMismatch.value ? 'Os dois PINs precisam ser iguais.' : undefined),
);

function ask(): void {
    if (pinsReady.value) {
        confirming.value = true;
    }
}

function submit(): void {
    form.transform((data) => ({
        ...data,
        password: data.password || null,
    })).post(urls.submitJoin(), {
        onFinish: () => {
            confirming.value = false;
            form.reset('pin', 'pin_confirmation', 'password');
        },
    });
}
</script>

<template>
    <form class="flex flex-col gap-[18px]" @submit.prevent="ask">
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
        <PinField
            v-model="form.pin"
            name="gs-cod-a7"
            label="Crie um PIN de 6 dígitos"
            hint="O PIN não tem recuperação. Anote em um lugar seguro. Não vale sequência (123456) nem repetição (000000)."
            :error="form.errors.pin"
        />
        <PinField
            v-model="form.pin_confirmation"
            name="gs-cod-b9"
            label="Repita o PIN"
            :error="confirmError"
        />
        <SubmitButton size="lg" :disabled="!pinsReady || !form.name.trim()">
            Entrar no grupo
        </SubmitButton>
    </form>

    <PinWarningDialog
        v-model:open="confirming"
        :processing="form.processing"
        @confirm="submit"
    />
</template>
