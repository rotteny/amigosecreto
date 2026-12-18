<script setup lang="ts">
import { Button } from '@/components/ui/button';
import type { ButtonVariants } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

withDefaults(
    defineProps<{
        processing?: boolean;
        variant?: ButtonVariants['variant'];
        size?: ButtonVariants['size'];
        disabled?: boolean;
    }>(),
    { processing: false, variant: 'default', size: 'default', disabled: false },
);
</script>

<template>
    <Button
        :variant="variant"
        :size="size"
        :disabled="disabled || processing"
        :aria-busy="processing"
    >
        <Spinner v-if="processing" class="size-4" />
        <slot />
    </Button>
</template>
