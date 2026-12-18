<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { ref } from 'vue';
import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';
import { urls } from '@/lib/urls';

const props = defineProps<{ initialCode?: string | null }>();

const code = ref(props.initialCode ?? '');

function go(): void {
    router.visit(urls.join(code.value.trim() || null));
}
</script>

<template>
    <form class="flex flex-col gap-4" @submit.prevent="go">
        <TextField
            v-model="code"
            label="Código do grupo"
            placeholder="K7M2QX"
            maxlength="6"
            required
            hint="São 6 letras e números. Peça para quem organiza o grupo."
            class="font-medium tracking-[0.2em] uppercase"
        />
        <Button type="submit" size="lg">
            Continuar
            <ArrowRight />
        </Button>
    </form>
</template>
