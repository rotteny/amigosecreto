<script setup lang="ts">
import { Ban, Plus, X } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { Exclusion } from '@/types';

defineProps<{ exclusions: Exclusion[]; editable: boolean; canAdd: boolean }>();
defineEmits<{ add: []; remove: [exclusion: Exclusion] }>();
</script>

<template>
    <section
        aria-labelledby="restricoes"
        class="flex flex-col gap-3 border-t border-line-faint pt-6"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="restricoes" class="font-display text-[22px] font-medium">
                Restrições
            </h2>
            <Button
                v-if="editable"
                type="button"
                variant="brandOutline"
                size="sm"
                :disabled="!canAdd"
                @click="$emit('add')"
            >
                <Plus />
                Adicionar restrição
            </Button>
        </div>
        <p class="text-sm text-ink-muted">
            Pares que não podem se tirar, nos dois sentidos.
            <template v-if="editable && !canAdd">
                Precisa de pelo menos 2 pessoas no grupo.
            </template>
        </p>
        <p v-if="!exclusions.length" class="text-sm text-ink-subtle">
            Nenhuma restrição.
        </p>
        <ul v-else class="m-0 flex list-none flex-wrap gap-2.5 p-0">
            <li
                v-for="item in exclusions"
                :key="item.id"
                class="inline-flex min-h-9 items-center gap-2.5 rounded-full border border-line-soft bg-cream py-1 pr-4 pl-4 text-sm has-[button]:pr-1"
            >
                {{ item.a.name }}
                <Ban class="size-4 shrink-0 text-brand" aria-hidden="true" />
                {{ item.b.name }}
                <Button
                    v-if="editable"
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    class="rounded-full"
                    :aria-label="`Apagar restrição entre ${item.a.name} e ${item.b.name}`"
                    @click="$emit('remove', item)"
                >
                    <X class="size-4 text-ink-subtle" />
                </Button>
            </li>
        </ul>
    </section>
</template>
