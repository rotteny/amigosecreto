<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { ref } from 'vue';
import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';
import { urls } from '@/lib/urls';

const code = ref('');

function go(): void {
    router.visit(urls.join(code.value.trim() || null));
}
</script>

<template>
    <form
        class="flex flex-wrap items-end gap-3 rounded-tile border border-line-soft p-5"
        @submit.prevent="go"
    >
        <div class="min-w-40 flex-1">
            <TextField
                v-model="code"
                label="Já tem um código de grupo?"
                placeholder="K7M2QX"
                maxlength="6"
                class="font-medium tracking-[0.2em] uppercase"
            />
        </div>
        <Button type="submit" variant="brandOutline">
            Entrar com código
            <ArrowRight />
        </Button>
    </form>
</template>
