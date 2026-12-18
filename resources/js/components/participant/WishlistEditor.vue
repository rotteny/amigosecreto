<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/feedback/ConfirmDialog.vue';
import WishCard from '@/components/participant/WishCard.vue';
import WishFormDialog from '@/components/participant/WishFormDialog.vue';
import { Button } from '@/components/ui/button';
import { urls } from '@/lib/urls';
import type { Wish } from '@/types';

const props = defineProps<{ token: string; wishes: Wish[] }>();

const formOpen = ref(false);
const editing = ref<Wish | null>(null);
const deleting = ref<Wish | null>(null);
const confirmOpen = ref(false);
const busy = ref(false);

function openForm(wish: Wish | null): void {
    editing.value = wish;
    formOpen.value = true;
}

function askDelete(wish: Wish): void {
    deleting.value = wish;
    confirmOpen.value = true;
}

function doDelete(): void {
    if (!deleting.value) {
        return;
    }

    busy.value = true;
    router.delete(urls.wish(props.token, deleting.value.id), {
        preserveScroll: true,
        onFinish: () => {
            busy.value = false;
            confirmOpen.value = false;
        },
    });
}
</script>

<template>
    <section aria-labelledby="desejos" class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="desejos" class="font-display text-[22px] font-medium">
                Minha lista de desejos
            </h2>
            <Button
                type="button"
                variant="brandOutline"
                size="sm"
                @click="openForm(null)"
            >
                <Plus />
                Adicionar desejo
            </Button>
        </div>
        <p
            v-if="!wishes.length"
            class="rounded-tile bg-cream px-5 py-6 text-[15px] text-ink-muted"
        >
            Você ainda não pediu nada. Uma lista ajuda muito quem tirou você.
        </p>
        <ul v-else class="m-0 flex list-none flex-col gap-3 p-0">
            <WishCard
                v-for="wish in wishes"
                :key="wish.id"
                :wish="wish"
                editable
                @edit="openForm(wish)"
                @remove="askDelete(wish)"
            />
        </ul>

        <WishFormDialog
            v-model:open="formOpen"
            :token="token"
            :wish="editing"
        />
        <ConfirmDialog
            v-model:open="confirmOpen"
            :title="`Apagar “${deleting?.title ?? ''}”?`"
            description="O desejo some da sua lista."
            confirm-label="Apagar"
            :processing="busy"
            @confirm="doDelete"
        />
    </section>
</template>
