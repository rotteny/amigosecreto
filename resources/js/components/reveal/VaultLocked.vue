<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { LockKeyhole } from '@lucide/vue';
import { ref } from 'vue';
import AppDialog from '@/components/feedback/AppDialog.vue';
import PinField from '@/components/form/PinField.vue';
import SubmitButton from '@/components/form/SubmitButton.vue';
import { Button } from '@/components/ui/button';
import { urls } from '@/lib/urls';

const props = defineProps<{ token: string }>();

const form = useForm({ pin: '' });
const tooMany = ref(false);

function open(): void {
    form.post(urls.vault(props.token), {
        preserveScroll: true,
        onHttpException: (response) => {
            if (response.status === 429) {
                tooMany.value = true;

                return false;
            }
        },
        onFinish: () => form.reset('pin'),
    });
}
</script>

<template>
    <div
        class="mx-auto flex w-full max-w-md flex-col items-center gap-6 text-center"
    >
        <span
            class="grid size-16 place-items-center rounded-full bg-rose text-brand-dark"
        >
            <LockKeyhole class="size-7" aria-hidden="true" />
        </span>
        <div class="flex flex-col gap-2">
            <h2
                class="font-display text-[clamp(28px,4.5vw,36px)] leading-tight font-medium"
            >
                O cofre está fechado
            </h2>
            <p class="text-[15px] leading-relaxed text-ink-muted">
                Digite o seu PIN para ver quem você tirou. O cofre fecha sozinho
                depois de 30 minutos.
            </p>
        </div>
        <form
            class="flex w-full flex-col gap-4 text-left"
            @submit.prevent="open"
        >
            <PinField
                v-model="form.pin"
                name="gs-cofre-p1"
                label="Seu PIN de 6 dígitos"
                :error="form.errors.pin"
            />
            <SubmitButton
                size="lg"
                :processing="form.processing"
                :disabled="form.pin.length !== 6"
            >
                Abrir o cofre
            </SubmitButton>
        </form>

        <AppDialog
            v-model:open="tooMany"
            title="Muitas tentativas"
            description="Por segurança, o cofre ficou bloqueado. Espere 15 minutos e tente de novo."
        >
            <template #footer>
                <Button type="button" @click="tooMany = false">Entendi</Button>
            </template>
        </AppDialog>
    </div>
</template>
