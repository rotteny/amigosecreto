<script setup lang="ts">
import { CalendarDays, MapPin, Wallet } from '@lucide/vue';
import { computed } from 'vue';
import { countdownLabel, formatLongDate, formatMoney } from '@/lib/format';
import type { GroupSummary } from '@/types';

const props = defineProps<{
    group: GroupSummary;
    participants: string[];
    exclusions?: { a: string; b: string }[];
}>();

const countdown = computed(() => countdownLabel(props.group.event_date));
</script>

<template>
    <section
        aria-labelledby="grupo"
        class="flex flex-col gap-5 rounded-panel border border-line-soft bg-white p-5 sm:p-6"
    >
        <h2 id="grupo" class="font-display text-[22px] font-medium">
            Sobre o grupo
        </h2>
        <div class="grid grid-cols-1 gap-2 text-sm min-[480px]:grid-cols-3">
            <div class="rounded-xl bg-cream p-3">
                <CalendarDays
                    class="mb-1 size-4 text-brand"
                    aria-hidden="true"
                />
                <strong class="block text-[15px] font-semibold">{{
                    formatLongDate(group.event_date)
                }}</strong>
                <span class="text-ink-subtle">{{ countdown }}</span>
            </div>
            <div class="rounded-xl bg-cream p-3">
                <Wallet class="mb-1 size-4 text-brand" aria-hidden="true" />
                <strong class="block text-[15px] font-semibold">{{
                    formatMoney(group.gift_value_cents)
                }}</strong>
                <span class="text-ink-subtle">Valor</span>
            </div>
            <div v-if="group.location" class="rounded-xl bg-cream p-3">
                <MapPin class="mb-1 size-4 text-brand" aria-hidden="true" />
                <strong class="block text-[15px] font-semibold break-words">{{
                    group.location
                }}</strong>
                <span class="text-ink-subtle">Local</span>
            </div>
        </div>
        <div v-if="group.rules" class="flex flex-col gap-1.5">
            <h3 class="text-sm font-semibold text-ink-soft">Regras</h3>
            <p
                class="text-sm leading-relaxed break-words whitespace-pre-line text-ink-muted"
            >
                {{ group.rules }}
            </p>
        </div>
        <div
            v-if="exclusions?.length || group.draw_version > 0"
            class="flex flex-col gap-1.5 text-[13px] text-ink-subtle"
        >
            <p v-if="exclusions?.length">
                Restrições do grupo:
                <template v-for="(item, i) in exclusions" :key="i">
                    {{ i > 0 ? '; ' : '' }}{{ item.a }} e {{ item.b }} não se
                    tiram </template
                >.
            </p>
            <p v-if="group.draw_version > 0">
                {{
                    group.draw_version === 1
                        ? 'O sorteio foi feito 1 vez.'
                        : `O sorteio foi feito ${group.draw_version} vezes.`
                }}
            </p>
        </div>
        <div class="flex flex-col gap-2">
            <h3 class="text-sm font-semibold text-ink-soft">
                Quem participa ({{ participants.length }})
            </h3>
            <ul class="m-0 flex list-none flex-wrap gap-2 p-0">
                <li
                    v-for="name in participants"
                    :key="name"
                    class="rounded-full border border-line-soft bg-cream px-3 py-1.5 text-[13px]"
                >
                    {{ name }}
                </li>
            </ul>
        </div>
    </section>
</template>
