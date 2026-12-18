<script setup lang="ts">
import BrandMark from '@/components/brand/BrandMark.vue';

defineProps<{ shaking?: boolean }>();
</script>

<template>
    <div
        aria-hidden="true"
        class="relative h-[196px] w-[300px] max-w-full shrink-0 origin-[50%_90%] rounded-[16px] border-[1.5px] border-seal-line bg-white shadow-envelope sm:h-[220px] sm:w-[340px] sm:rounded-[18px]"
        :class="{ 'animate-shake': shaking }"
    >
        <svg
            class="absolute inset-0 size-full"
            viewBox="0 0 340 220"
            preserveAspectRatio="none"
        >
            <path
                d="M2 4 L170 122 L338 4"
                fill="none"
                stroke="#E9CFD1"
                stroke-width="1.5"
            />
            <path
                d="M2 216 L130 98 M338 216 L210 98"
                fill="none"
                stroke="#F3E3E4"
                stroke-width="1.5"
            />
        </svg>
        <span
            class="absolute top-[55%] left-1/2 grid size-[60px] -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full border-2 border-seal-line bg-rose shadow-seal"
        >
            <BrandMark :size="40" />
        </span>
    </div>
</template>
