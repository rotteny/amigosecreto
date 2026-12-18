<script setup lang="ts">
import { Mailbox } from '@lucide/vue';
import WishCard from '@/components/participant/WishCard.vue';
import type { DrawnMatch } from '@/types';

defineProps<{ match: DrawnMatch }>();
</script>

<template>
    <div class="flex flex-col gap-8">
        <section aria-labelledby="desejos-dele" class="flex flex-col gap-3">
            <h3 id="desejos-dele" class="font-display text-xl font-medium">
                Lista de desejos
            </h3>
            <p
                v-if="!match.wishes.length"
                class="rounded-tile bg-cream px-5 py-5 text-sm text-ink-muted"
            >
                Essa pessoa ainda não pediu nada. Use a conversa para perguntar.
            </p>
            <ul v-else class="m-0 flex list-none flex-col gap-3 p-0">
                <WishCard
                    v-for="wish in match.wishes"
                    :key="wish.id"
                    :wish="wish"
                />
            </ul>
        </section>

        <section aria-labelledby="entrega-dele" class="flex flex-col gap-3">
            <h3 id="entrega-dele" class="font-display text-xl font-medium">
                Entrega
            </h3>
            <div
                v-if="match.address || match.delivery_notes"
                class="flex flex-col gap-3 rounded-tile border border-line-soft bg-cream p-4"
            >
                <div v-if="match.address" class="flex items-start gap-3">
                    <Mailbox
                        class="mt-0.5 size-5 shrink-0 text-brand"
                        aria-hidden="true"
                    />
                    <div>
                        <p class="text-[13px] font-semibold text-ink-soft">
                            Endereço para os Correios
                        </p>
                        <p
                            class="text-[15px] leading-relaxed break-words whitespace-pre-line select-all"
                        >
                            {{ match.address }}
                        </p>
                    </div>
                </div>
                <div v-if="match.delivery_notes">
                    <p class="text-[13px] font-semibold text-ink-soft">
                        Detalhes da entrega
                    </p>
                    <p
                        class="text-[15px] leading-relaxed break-words whitespace-pre-line"
                    >
                        {{ match.delivery_notes }}
                    </p>
                </div>
            </div>
            <p
                v-else
                class="rounded-tile bg-cream px-5 py-5 text-sm text-ink-muted"
            >
                Essa pessoa ainda não cadastrou o endereço.
            </p>
        </section>
    </div>
</template>
