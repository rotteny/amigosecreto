<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { buttonVariants, Button } from '@/components/ui/button';
import { initialOf } from '@/lib/format';
import type { SavedGroup } from '@/lib/savedGroups';

defineProps<{ group: SavedGroup }>();
defineEmits<{ forget: [] }>();
</script>

<template>
    <li
        class="flex flex-wrap items-center gap-3 rounded-tile border border-line-soft bg-white p-3 pl-4"
    >
        <span
            aria-hidden="true"
            class="grid size-10 shrink-0 place-items-center rounded-full bg-rose font-display text-[17px] text-brand-dark"
        >
            {{ initialOf(group.name) }}
        </span>
        <div class="min-w-0 flex-1 basis-40">
            <p class="truncate text-[15px] font-medium">{{ group.name }}</p>
            <p class="text-[13px] text-ink-subtle">
                {{
                    group.role === 'organizer'
                        ? 'Você organiza'
                        : 'Você participa'
                }}
            </p>
        </div>
        <Link
            :href="group.path"
            :class="buttonVariants({ variant: 'brandOutline', size: 'sm' })"
        >
            Abrir
        </Link>
        <Button
            variant="ghost"
            size="icon"
            type="button"
            :aria-label="`Remover ${group.name} deste aparelho`"
            @click="$emit('forget')"
        >
            <Trash2 class="size-[18px] text-ink-subtle" />
        </Button>
    </li>
</template>
