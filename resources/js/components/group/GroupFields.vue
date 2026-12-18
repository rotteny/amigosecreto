<script setup lang="ts">
import MoneyField from '@/components/form/MoneyField.vue';
import TextAreaField from '@/components/form/TextAreaField.vue';
import TextField from '@/components/form/TextField.vue';
import type { GroupFormData } from '@/types';

defineProps<{ errors: Partial<Record<keyof GroupFormData, string>> }>();

const data = defineModel<GroupFormData>({ required: true });
</script>

<template>
    <div class="flex flex-col gap-[18px]">
        <TextField
            v-model="data.name"
            label="Nome do grupo"
            placeholder="Ex.: Natal da Firma"
            maxlength="80"
            required
            :error="errors.name"
        />
        <div class="grid grid-cols-1 gap-4 min-[420px]:grid-cols-2">
            <TextField
                v-model="data.event_date"
                type="date"
                label="Data da troca"
                required
                :error="errors.event_date"
            />
            <MoneyField
                v-model="data.gift_value_cents"
                label="Valor do presente"
                :error="errors.gift_value_cents"
                optional
            />
        </div>
        <TextField
            v-model="data.location"
            label="Local da troca"
            maxlength="150"
            placeholder="Ex.: Casa da vó"
            optional
            :error="errors.location"
        />
        <TextAreaField
            v-model="data.rules"
            label="Regras do grupo"
            maxlength="2000"
            placeholder="Ex.: Presente de até R$ 80, sem bebida alcoólica."
            optional
            :error="errors.rules"
        />
        <TextField
            v-model="data.join_deadline"
            type="date"
            label="Prazo para entrar"
            hint="Depois dessa data ninguém novo entra. Dá para mudar depois."
            optional
            :error="errors.join_deadline"
        />
    </div>
</template>
