<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Plus, X } from '@lucide/vue';
import { computed, watch } from 'vue';
import AppDialog from '@/components/feedback/AppDialog.vue';
import SubmitButton from '@/components/form/SubmitButton.vue';
import TextAreaField from '@/components/form/TextAreaField.vue';
import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';
import { urls } from '@/lib/urls';
import type { Wish } from '@/types';

const MAX_LINKS = 5;

const props = defineProps<{ token: string; wish: Wish | null }>();
const open = defineModel<boolean>('open', { default: false });

const form = useForm({ title: '', description: '', links: [] as string[] });
/** Posicao original de cada link enviado (os vazios saem antes do envio). */
let sentLinkPositions: number[] = [];
const editing = computed(() => props.wish !== null);

watch(open, (value) => {
    if (!value) {
        return;
    }

    form.defaults({
        title: props.wish?.title ?? '',
        description: props.wish?.description ?? '',
        links: [...(props.wish?.links ?? [])],
    }).reset();
    form.clearErrors();
});

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    };

    form.transform((d) => {
        const sent = d.links
            .map((link, position) => ({ url: link.trim(), position }))
            .filter((link) => link.url !== '');

        sentLinkPositions = sent.map((link) => link.position);

        return {
            title: d.title.trim(),
            description: d.description.trim() || null,
            links: sent.map((link) => link.url),
        };
    });

    if (props.wish) {
        form.patch(urls.wish(props.token, props.wish.id), options);
    } else {
        form.post(urls.wishes(props.token), options);
    }
}

function linkError(index: number): string | undefined {
    const errors = form.errors as Record<string, string>;
    const sentIndex = sentLinkPositions.indexOf(index);

    return sentIndex === -1 ? undefined : errors[`links.${sentIndex}`];
}
</script>

<template>
    <AppDialog
        v-model:open="open"
        :title="editing ? 'Editar desejo' : 'Novo desejo'"
        description="Quem tirou você vai ver isso. Quanto mais claro, mais fácil acertar."
    >
        <form
            id="form-desejo"
            class="flex flex-col gap-4"
            @submit.prevent="submit"
        >
            <TextField
                v-model="form.title"
                label="O que você quer ganhar"
                placeholder="Ex.: Caneca térmica 500 ml"
                maxlength="120"
                required
                :error="form.errors.title"
            />
            <TextAreaField
                v-model="form.description"
                label="Detalhes"
                maxlength="1000"
                optional
                placeholder="Ex.: De preferência preta"
                hint="Não inclua informações de saúde."
                :error="form.errors.description"
            />
            <div class="flex flex-col gap-3">
                <div
                    v-for="(_, index) in form.links"
                    :key="index"
                    class="flex items-start gap-2"
                >
                    <div class="min-w-0 flex-1">
                        <TextField
                            v-model="form.links[index]"
                            :label="`Link de compra ${index + 1}`"
                            type="url"
                            maxlength="2048"
                            placeholder="https://"
                            :error="linkError(index)"
                        />
                    </div>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        class="mt-[26px]"
                        :aria-label="`Tirar link ${index + 1}`"
                        @click="form.links.splice(index, 1)"
                    >
                        <X class="size-4" />
                    </Button>
                </div>
                <Button
                    v-if="form.links.length < MAX_LINKS"
                    type="button"
                    variant="outline"
                    size="sm"
                    class="self-start"
                    @click="form.links.push('')"
                >
                    <Plus />
                    Adicionar link de compra
                </Button>
            </div>
        </form>
        <template #footer>
            <Button variant="outline" type="button" @click="open = false"
                >Cancelar</Button
            >
            <SubmitButton
                form="form-desejo"
                :processing="form.processing"
                :disabled="!form.title.trim()"
            >
                Salvar desejo
            </SubmitButton>
        </template>
    </AppDialog>
</template>
