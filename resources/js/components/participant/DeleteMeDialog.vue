<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import ConfirmDialog from '@/components/feedback/ConfirmDialog.vue';
import { removeSavedGroup } from '@/lib/savedGroups';
import { pathFromUrl, urls } from '@/lib/urls';

const props = defineProps<{
    token: string;
    drawn: boolean;
    personalUrl: string;
}>();

const open = defineModel<boolean>('open', { default: false });
const busy = ref(false);

function remove(): void {
    busy.value = true;
    router.delete(urls.participantDelete(props.token), {
        preserveState: false,
        onSuccess: () => removeSavedGroup(pathFromUrl(props.personalUrl)),
        onFinish: () => {
            busy.value = false;
            open.value = false;
        },
    });
}
</script>

<template>
    <ConfirmDialog
        v-model:open="open"
        :title="drawn ? 'Apagar meus dados?' : 'Sair do grupo?'"
        :description="
            drawn ? 'O sorteio já foi feito.' : 'Você ainda não foi sorteado.'
        "
        :confirm-label="drawn ? 'Apagar meus dados' : 'Sair do grupo'"
        :processing="busy"
        @confirm="remove"
    >
        <p v-if="!drawn" class="text-[15px] leading-relaxed text-ink-muted">
            Você sai do grupo e tudo é apagado: nome, desejos, endereço e
            mensagens. Se quiser, pode entrar de novo depois.
        </p>
        <div
            v-else
            class="flex flex-col gap-2 text-[15px] leading-relaxed text-ink-muted"
        >
            <p>
                Apagamos seus desejos, endereço, detalhes da entrega, código de
                rastreio e a conversa com quem tirou você.
            </p>
            <p>
                <strong class="font-semibold text-ink">
                    Seu nome e as mensagens que você já enviou a quem tirou
                    ficam até o apagamento final do grupo.
                </strong>
                Tirá-los agora revelaria quem é o seu par. Para sair de vez,
                peça a quem organiza para desfazer o sorteio.
            </p>
        </div>
    </ConfirmDialog>
</template>
