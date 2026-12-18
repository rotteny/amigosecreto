<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import GroupFields from '@/components/group/GroupFields.vue';
import PasswordField from '@/components/form/PasswordField.vue';
import SubmitButton from '@/components/form/SubmitButton.vue';
import StarMark from '@/components/brand/StarMark.vue';
import StepList from '@/components/home/StepList.vue';
import { urls } from '@/lib/urls';

const form = useForm({
    name: '',
    rules: '',
    gift_value_cents: null as number | null,
    location: '',
    join_deadline: '',
    event_date: '',
    password: '',
});

function submit(): void {
    form.transform((data) => ({
        ...data,
        rules: data.rules.trim() || null,
        location: data.location.trim() || null,
        join_deadline: data.join_deadline || null,
        password: data.password || null,
    })).post(urls.createGroup(), {
        onSuccess: () => form.reset('password'),
    });
}
</script>

<template>
    <section
        aria-labelledby="criar"
        class="relative flex min-w-0 flex-col gap-6 rounded-card border border-line-soft bg-white p-6 shadow-card sm:p-[clamp(24px,4vw,44px)]"
    >
        <StarMark
            :size="34"
            class="absolute -top-3.5 right-9 hidden sm:block"
        />
        <StepList :current="1" />
        <h2
            id="criar"
            class="font-display text-[30px] font-medium tracking-[-0.01em]"
        >
            Criar grupo
        </h2>
        <form class="flex flex-col gap-[18px]" @submit.prevent="submit">
            <GroupFields v-model="form" :errors="form.errors" />
            <PasswordField
                v-model="form.password"
                name="gs-grupo-k1"
                label="Senha do grupo"
                hint="Mínimo de 8 caracteres. Quem entrar vai precisar dela. Combine com o pessoal fora do site."
                optional
                :error="form.errors.password"
            />
            <SubmitButton
                size="lg"
                class="mt-1.5 w-full"
                :processing="form.processing"
            >
                Criar grupo
                <ArrowRight />
            </SubmitButton>
            <p class="text-center text-[13px] text-ink-subtle">
                Você pode editar tudo até a hora do sorteio.
            </p>
        </form>
    </section>
</template>
