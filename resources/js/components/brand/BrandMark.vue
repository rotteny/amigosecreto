<script setup lang="ts">
withDefaults(defineProps<{ size?: number }>(), { size: 36 });
</script>

<template>
    <img
        src="/images/logo.png"
        alt=""
        :width="size"
        :height="size"
        class="shrink-0 object-contain"
    />
</template>
