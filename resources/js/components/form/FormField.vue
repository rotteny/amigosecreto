<script setup lang="ts">
import { computed, useId } from 'vue';

const props = defineProps<{
    label: string;
    error?: string;
    hint?: string;
    optional?: boolean;
    /** Substitui o "(opcional)" padrao. */
    optionalText?: string;
    srOnlyLabel?: boolean;
}>();

const id = useId();
const hintId = computed(() => (props.hint ? `${id}-hint` : undefined));
const errorId = computed(() => (props.error ? `${id}-erro` : undefined));
const describedBy = computed(
    () => [hintId.value, errorId.value].filter(Boolean).join(' ') || undefined,
);
</script>

<template>
    <div class="flex min-w-0 flex-col gap-2">
        <label
            :for="id"
            :class="
                srOnlyLabel
                    ? 'sr-only'
                    : 'text-[13px] font-medium text-ink-soft'
            "
        >
            {{ label }}
            <span v-if="optional" class="font-normal text-ink-subtle">
                ({{ optionalText ?? 'opcional' }})
            </span>
        </label>
        <slot :id="id" :described-by="describedBy" :invalid="!!error" />
        <p
            v-if="hint"
            :id="hintId"
            class="text-[13px] leading-snug text-ink-subtle"
        >
            {{ hint }}
        </p>
        <p
            v-if="error"
            :id="errorId"
            role="alert"
            class="text-[13px] leading-snug font-medium text-brand-dark"
        >
            {{ error }}
        </p>
    </div>
</template>
