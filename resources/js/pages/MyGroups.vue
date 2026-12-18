<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import ConfirmDialog from '@/components/feedback/ConfirmDialog.vue';
import SavedGroupCard from '@/components/groups/SavedGroupCard.vue';
import CenteredCard from '@/components/layout/CenteredCard.vue';
import { buttonVariants } from '@/components/ui/button';
import { useSavedGroups } from '@/composables/useSavedGroups';
import AppLayout from '@/layouts/AppLayout.vue';
import { urls } from '@/lib/urls';
import type { SavedGroup } from '@/lib/savedGroups';
import { toast } from 'vue-sonner';

const { groups, forget } = useSavedGroups();
const target = ref<SavedGroup | null>(null);
const confirming = ref(false);

function ask(group: SavedGroup): void {
    target.value = group;
    confirming.value = true;
}

function confirmForget(): void {
    if (target.value) {
        forget(target.value.path);
        toast.success('Grupo removido deste aparelho.');
    }

    confirming.value = false;
}
</script>

<template>
    <Head title="Meus grupos" />

    <AppLayout>
        <CenteredCard>
            <header class="flex flex-col gap-2">
                <h1
                    class="font-display text-[clamp(30px,5vw,40px)] leading-tight font-medium tracking-[-0.02em]"
                >
                    Meus grupos
                </h1>
                <p class="text-[15px] leading-relaxed text-ink-muted">
                    Esta lista fica só neste aparelho. Ela guarda os links
                    secretos, então não use em computador ou celular
                    compartilhado.
                </p>
            </header>

            <ul
                v-if="groups.length"
                class="m-0 flex list-none flex-col gap-3 p-0"
            >
                <SavedGroupCard
                    v-for="group in groups"
                    :key="group.path"
                    :group="group"
                    @forget="ask(group)"
                />
            </ul>

            <div
                v-else
                class="flex flex-col items-start gap-4 rounded-tile bg-cream p-6"
            >
                <p class="text-[15px] leading-relaxed text-ink-muted">
                    Nenhum grupo guardado aqui ainda. Os grupos aparecem
                    sozinhos quando você abre o seu link.
                </p>
                <div class="flex flex-wrap gap-3">
                    <Link :href="urls.home()" :class="buttonVariants()"
                        >Criar um grupo</Link
                    >
                    <Link
                        :href="urls.join()"
                        :class="buttonVariants({ variant: 'outline' })"
                    >
                        Entrar com código
                    </Link>
                </div>
            </div>
        </CenteredCard>

        <ConfirmDialog
            v-model:open="confirming"
            title="Remover deste aparelho?"
            description="O grupo continua existindo. Só o atalho some daqui. Guarde o seu link antes, se ainda precisar dele."
            confirm-label="Remover"
            @confirm="confirmForget"
        />
    </AppLayout>
</template>
