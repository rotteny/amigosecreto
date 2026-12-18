<script setup lang="ts">
import { MapPin, Users, X } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { initialOf } from '@/lib/format';
import type { OrganizerParticipant } from '@/types';

defineProps<{
    participants: OrganizerParticipant[];
    canRemove: boolean;
}>();

defineEmits<{ remove: [participant: OrganizerParticipant] }>();

function wishesLabel(count: number): string {
    return count === 1 ? '1 desejo' : `${count} desejos`;
}
</script>

<template>
    <section aria-labelledby="participantes" class="flex flex-col gap-4">
        <h2 id="participantes" class="font-display text-[22px] font-medium">
            Quem entrou
            <span class="text-base text-ink-subtle"
                >({{ participants.length }})</span
            >
        </h2>

        <div
            v-if="!participants.length"
            class="flex flex-col items-center gap-2 rounded-tile bg-cream px-6 py-10 text-center"
        >
            <Users class="size-7 text-ink-subtle" aria-hidden="true" />
            <p class="text-[15px] text-ink-muted">
                Ninguém entrou ainda. Envie o convite para começar.
            </p>
        </div>

        <ul
            v-else
            class="m-0 grid list-none grid-cols-[repeat(auto-fill,minmax(260px,1fr))] gap-3 p-0"
        >
            <li
                v-for="person in participants"
                :key="person.id"
                class="flex items-center gap-3 rounded-tile border border-line-soft bg-white py-2.5 pr-2 pl-3.5"
            >
                <span
                    aria-hidden="true"
                    class="grid size-10 shrink-0 place-items-center rounded-full bg-rose font-display text-[17px] text-brand-dark"
                >
                    {{ initialOf(person.name) }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-[15px] font-medium">
                        {{ person.name }}
                    </p>
                    <p
                        v-if="person.wishes_count !== null"
                        class="flex flex-wrap items-center gap-x-3 text-[13px] text-ink-subtle"
                    >
                        <span>{{ wishesLabel(person.wishes_count) }}</span>
                        <span
                            v-if="person.has_address !== null"
                            class="inline-flex items-center gap-1"
                        >
                            <MapPin class="size-3.5" aria-hidden="true" />
                            {{
                                person.has_address
                                    ? 'Com endereço'
                                    : 'Sem endereço'
                            }}
                        </span>
                    </p>
                </div>
                <Button
                    v-if="canRemove"
                    type="button"
                    variant="ghost"
                    size="icon"
                    :aria-label="`Remover ${person.name}`"
                    @click="$emit('remove', person)"
                >
                    <X class="size-4 text-ink-subtle" />
                </Button>
            </li>
        </ul>
    </section>
</template>
