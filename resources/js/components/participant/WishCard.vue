<script setup lang="ts">
import { Pencil, Trash2 } from '@lucide/vue';
import WishLinks from '@/components/participant/WishLinks.vue';
import { Button } from '@/components/ui/button';
import type { Wish } from '@/types';

defineProps<{ wish: Wish; editable?: boolean }>();
defineEmits<{ edit: []; remove: [] }>();
</script>

<template>
    <li
        class="flex flex-col gap-2 rounded-tile border border-line-soft bg-white p-4"
    >
        <div class="flex items-start justify-between gap-2">
            <h3 class="min-w-0 text-[15px] font-semibold break-words">
                {{ wish.title }}
            </h3>
            <div v-if="editable" class="-mt-2 -mr-2 flex shrink-0">
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    :aria-label="`Editar ${wish.title}`"
                    @click="$emit('edit')"
                >
                    <Pencil class="size-4 text-ink-subtle" />
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    :aria-label="`Apagar ${wish.title}`"
                    @click="$emit('remove')"
                >
                    <Trash2 class="size-4 text-ink-subtle" />
                </Button>
            </div>
        </div>
        <p
            v-if="wish.description"
            class="text-sm leading-relaxed break-words whitespace-pre-line text-ink-muted"
        >
            {{ wish.description }}
        </p>
        <WishLinks :links="wish.links" />
    </li>
</template>
