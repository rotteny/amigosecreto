<script setup lang="ts">
import { EyeOff } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { formatMoney, formatShortDate, initialOf } from '@/lib/format';
import type { GroupSummary } from '@/types';

defineProps<{ name: string; group: GroupSummary; hiding: boolean }>();
defineEmits<{ hide: [] }>();
</script>

<template>
    <section
        aria-label="Seu amigo secreto"
        class="mx-auto flex w-full max-w-[520px] animate-rise flex-col items-center gap-4 rounded-[24px] border border-line-soft bg-white p-6 text-center shadow-pop sm:gap-5 sm:rounded-card sm:p-10"
    >
        <p
            class="text-xs font-semibold tracking-[0.08em] text-brand-dark uppercase sm:text-[13px]"
        >
            Você tirou
        </p>
        <span
            aria-hidden="true"
            class="grid size-[68px] place-items-center rounded-full bg-rose font-display text-3xl text-brand-dark sm:size-[88px] sm:text-[38px]"
        >
            {{ initialOf(name) }}
        </span>
        <p
            class="-mt-1 font-display text-[clamp(34px,6vw,60px)] leading-none font-medium tracking-[-0.02em] break-words"
        >
            {{ name }}
        </p>
        <p class="text-sm text-ink-muted">
            Shhh! Só você sabe. Guarde segredo até a troca.
        </p>
        <div
            class="grid w-full grid-cols-3 gap-1.5 text-xs text-ink-subtle sm:gap-2 sm:text-[13px]"
        >
            <div class="rounded-xl bg-cream p-2.5 sm:p-3">
                <strong
                    class="block text-sm font-semibold text-ink sm:text-[15px]"
                    >{{ formatShortDate(group.event_date) }}</strong
                >Troca
            </div>
            <div class="rounded-xl bg-cream p-2.5 sm:p-3">
                <strong
                    class="block text-sm font-semibold text-ink sm:text-[15px]"
                    >{{
                        group.gift_value_cents === null
                            ? '-'
                            : formatMoney(group.gift_value_cents).replace(
                                  ',00',
                                  '',
                              )
                    }}</strong
                >Valor
            </div>
            <div class="rounded-xl bg-cream p-2.5 sm:p-3">
                <strong
                    class="block text-sm font-semibold break-words text-ink sm:text-[15px]"
                    >{{ group.location ?? '-' }}</strong
                >Local
            </div>
        </div>
        <Button
            type="button"
            variant="outline"
            :disabled="hiding"
            @click="$emit('hide')"
        >
            <EyeOff />
            Esconder e fechar o cofre
        </Button>
    </section>
</template>
