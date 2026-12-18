<script setup lang="ts">
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

defineProps<{
    title: string;
    description?: string;
}>();

const open = defineModel<boolean>('open', { default: false });
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="max-h-[92dvh] gap-5 overflow-y-auto rounded-3xl border-line-soft p-6 shadow-pop sm:max-w-md sm:p-8"
        >
            <DialogHeader class="gap-2 pr-8 text-left">
                <DialogTitle
                    class="font-display text-2xl leading-tight font-medium tracking-[-0.01em]"
                >
                    {{ title }}
                </DialogTitle>
                <DialogDescription
                    :class="
                        description
                            ? 'text-[15px] leading-relaxed text-ink-muted'
                            : 'sr-only'
                    "
                >
                    {{ description ?? title }}
                </DialogDescription>
            </DialogHeader>
            <slot />
            <div
                v-if="$slots.footer"
                class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end"
            >
                <slot name="footer" />
            </div>
        </DialogContent>
    </Dialog>
</template>
