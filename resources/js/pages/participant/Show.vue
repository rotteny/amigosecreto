<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import SecretLinkDialog from '@/components/group/SecretLinkDialog.vue';
import MyDataTab from '@/components/participant/MyDataTab.vue';
import ParticipantTabs from '@/components/participant/ParticipantTabs.vue';
import WaitingDraw from '@/components/participant/WaitingDraw.vue';
import { useRememberGroup } from '@/composables/useRememberGroup';
import AppLayout from '@/layouts/AppLayout.vue';
import { tokenFromUrl } from '@/lib/urls';
import type { ParticipantPageProps } from '@/types';

const props = defineProps<ParticipantPageProps>();

const token = computed(() => tokenFromUrl(props.personal_url));
const { isNewOnDevice } = useRememberGroup(
    () => props.group.name,
    'participant',
    () => props.personal_url,
);

const showLinkDialog = ref(props.just_joined);
const unreadTotal = ref(0);
const pageTitle = computed(() =>
    unreadTotal.value > 0
        ? `(${unreadTotal.value}) ${props.group.name}`
        : props.group.name,
);

watch(isNewOnDevice, (value) => {
    if (value) {
        showLinkDialog.value = true;
    }
});
</script>

<template>
    <Head :title="pageTitle" />

    <AppLayout :user-name="me.name">
        <div
            class="mx-auto flex w-full max-w-3xl flex-col gap-8 px-5 py-[clamp(24px,5vw,64px)] sm:px-10"
        >
            <header class="flex flex-col gap-2">
                <p
                    class="text-[13px] font-semibold tracking-[0.04em] text-brand-dark uppercase"
                >
                    {{ group.name }}
                </p>
                <h1
                    class="font-display text-[clamp(30px,4.5vw,44px)] leading-[1.1] font-medium tracking-[-0.02em] break-words"
                >
                    {{ group.drawn ? 'Sorteio feito' : 'Você está dentro' }}
                </h1>
            </header>

            <template v-if="group.drawn">
                <ParticipantTabs
                    :key="group.draw_version"
                    :token="token"
                    :page="$props"
                    @unread="unreadTotal = $event"
                />
            </template>
            <template v-else>
                <WaitingDraw />
                <MyDataTab
                    :token="token"
                    :group="group"
                    :me="me"
                    :participants="participants"
                    :exclusions="exclusions"
                    :personal-url="personal_url"
                />
            </template>
        </div>

        <SecretLinkDialog
            v-model:open="showLinkDialog"
            title="Guarde o seu link secreto"
            description="É por ele que você volta para ver quem tirou. Se perder o link, não há como recuperar: guarde ou envie para você mesmo."
            :url="personal_url"
            whatsapp-text="Meu link do amigo secreto (secreto, só meu):"
            whatsapp-label="Enviar para mim no WhatsApp"
        />
    </AppLayout>
</template>
