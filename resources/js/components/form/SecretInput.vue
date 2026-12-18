<script setup lang="ts">
import { Eye, EyeOff } from '@lucide/vue';
import { ref } from 'vue';
import { inputBase } from '@/components/form/fieldStyles';

defineOptions({ inheritAttrs: false });

defineProps<{
    id: string;
    invalid?: boolean;
    describedBy?: string;
}>();

const model = defineModel<string>({ default: '' });
const visible = ref(false);
</script>

<template>
    <div class="relative">
        <input
            :id="id"
            v-model="model"
            :type="visible ? 'text' : 'password'"
            :class="[inputBase, 'pr-12']"
            :aria-invalid="invalid"
            :aria-describedby="describedBy"
            v-bind="$attrs"
        />
        <button
            type="button"
            class="absolute top-0 right-0 grid size-12 place-items-center rounded-xl text-ink-subtle hover:text-ink"
            :aria-label="visible ? 'Ocultar' : 'Mostrar'"
            :aria-pressed="visible"
            @click="visible = !visible"
        >
            <EyeOff v-if="visible" class="size-[18px]" />
            <Eye v-else class="size-[18px]" />
        </button>
    </div>
</template>
