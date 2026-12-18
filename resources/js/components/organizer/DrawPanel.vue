<script setup lang="ts">
import { Gift } from '@lucide/vue';
import { computed } from 'vue';
import BrandMark from '@/components/brand/BrandMark.vue';
import StarMark from '@/components/brand/StarMark.vue';
import SubmitButton from '@/components/form/SubmitButton.vue';
import { Button } from '@/components/ui/button';
import { formatLongDate, formatMoney } from '@/lib/format';
import type { Feasibility, GroupSummary } from '@/types';

const props = defineProps<{
    group: GroupSummary;
    count: number;
    minParticipants: number;
    feasibility: Feasibility;
    processing: boolean;
}>();

defineEmits<{ draw: []; undo: [] }>();

const missing = computed(() =>
    Math.max(0, props.minParticipants - props.count),
);
const forced = computed(() => props.feasibility.forced_names ?? []);
const impossible = computed(
    () =>
        missing.value === 0 &&
        !props.feasibility.feasible &&
        !forced.value.length,
);
const predictable = computed(
    () => missing.value === 0 && forced.value.length > 0,
);
const reason = computed(() => {
    if (missing.value > 0) {
        return missing.value === 1
            ? `Falta 1 pessoa. O mínimo para sortear é ${props.minParticipants}.`
            : `Faltam ${missing.value} pessoas. O mínimo para sortear é ${props.minParticipants}.`;
    }

    if (predictable.value) {
        return 'O sorteio ficou previsível para algumas pessoas.';
    }

    return impossible.value
        ? 'Com as restrições de hoje o sorteio é impossível.'
        : null;
});
</script>

<template>
    <aside
        class="flex min-w-0 flex-col gap-5 rounded-panel border border-line-soft bg-white p-6 shadow-panel sm:p-8 lg:sticky lg:top-6"
    >
        <template v-if="!group.drawn">
            <h2 class="font-display text-2xl font-medium">Resumo</h2>
            <dl class="m-0 flex flex-col gap-3.5 text-[15px]">
                <div class="flex justify-between gap-3">
                    <dt class="text-ink-muted">Data da troca</dt>
                    <dd class="m-0 text-right font-medium">
                        {{ formatLongDate(group.event_date) }}
                    </dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-ink-muted">Valor</dt>
                    <dd class="m-0 text-right font-medium">
                        {{ formatMoney(group.gift_value_cents) }}
                    </dd>
                </div>
                <div v-if="group.location" class="flex justify-between gap-3">
                    <dt class="text-ink-muted">Local</dt>
                    <dd class="m-0 text-right font-medium">
                        {{ group.location }}
                    </dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-ink-muted">Participantes</dt>
                    <dd class="m-0 font-semibold text-brand-dark">
                        {{ count }}
                    </dd>
                </div>
            </dl>

            <SubmitButton
                size="lg"
                class="w-full"
                :processing="processing"
                :disabled="!!reason"
                :aria-describedby="reason ? 'motivo-sorteio' : undefined"
                @click="$emit('draw')"
            >
                <StarMark :size="18" class="text-white" />
                Realizar sorteio
            </SubmitButton>

            <div
                v-if="reason"
                id="motivo-sorteio"
                class="flex flex-col gap-2 rounded-tile bg-rose p-4 text-sm leading-relaxed text-brand-deep"
            >
                <p class="font-medium">{{ reason }}</p>
                <template v-if="predictable">
                    <p>
                        Quem só tem um destino possível:
                        <strong>{{ forced.join(', ') }}</strong>. Elas já
                        saberiam quem tiraram. Tire algumas restrições para
                        liberar.
                    </p>
                </template>
                <template v-if="impossible">
                    <p v-if="feasibility.blocked_names.length">
                        Quem trava o sorteio:
                        <strong>{{
                            feasibility.blocked_names.join(', ')
                        }}</strong
                        >.
                    </p>
                    <p>Apague alguma restrição desse grupo para liberar.</p>
                </template>
            </div>
            <p
                v-else
                class="text-center text-[13px] leading-relaxed text-ink-subtle"
            >
                Depois do sorteio, cada pessoa vê apenas o próprio amigo
                secreto. Nem você sabe.
            </p>
        </template>

        <template v-else>
            <div
                class="flex animate-pop flex-col items-center gap-3.5 text-center"
            >
                <BrandMark :size="72" />
                <h2 class="font-display text-[26px] font-medium">
                    Sorteio realizado!
                </h2>
                <p class="text-[15px] leading-relaxed text-ink-muted">
                    {{ count }} participantes já podem conferir quem tiraram. O
                    grupo está trancado.
                </p>
            </div>
            <p
                class="flex items-start gap-2 text-[13px] leading-relaxed text-ink-subtle"
            >
                <Gift class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                Para mudar alguém ou uma restrição, desfaça o sorteio. Isso
                apaga os pares, as mensagens e o status dos presentes.
            </p>
            <Button type="button" variant="destructive" @click="$emit('undo')">
                Desfazer sorteio
            </Button>
        </template>
    </aside>
</template>
