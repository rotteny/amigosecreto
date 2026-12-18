<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import StepList from '@/components/home/StepList.vue';
import SecretLinkCard from '@/components/group/SecretLinkCard.vue';
import SecretLinkDialog from '@/components/group/SecretLinkDialog.vue';
import AddExclusionDialog from '@/components/organizer/AddExclusionDialog.vue';
import DrawPanel from '@/components/organizer/DrawPanel.vue';
import ExclusionsPanel from '@/components/organizer/ExclusionsPanel.vue';
import GroupPasswordDialog from '@/components/organizer/GroupPasswordDialog.vue';
import GroupSettingsDialog from '@/components/organizer/GroupSettingsDialog.vue';
import InvitePanel from '@/components/organizer/InvitePanel.vue';
import OrganizerDialogs from '@/components/organizer/OrganizerDialogs.vue';
import ParticipantList from '@/components/organizer/ParticipantList.vue';
import SettingsPanel from '@/components/organizer/SettingsPanel.vue';
import { useOrganizerActions } from '@/composables/useOrganizerActions';
import { useRememberGroup } from '@/composables/useRememberGroup';
import AppLayout from '@/layouts/AppLayout.vue';
import { pathFromUrl, tokenFromUrl } from '@/lib/urls';
import type { OrganizerPageProps } from '@/types';

const props = defineProps<OrganizerPageProps>();

const token = computed(() => tokenFromUrl(props.admin_url));
const actions = useOrganizerActions(tokenFromUrl(props.admin_url));
const { isNewOnDevice } = useRememberGroup(
    () => props.group.name,
    'organizer',
    () => props.admin_url,
);

const showLinkDialog = ref(false);
const showEdit = ref(false);
const showPassword = ref(false);
const showExclusion = ref(false);

watch(isNewOnDevice, (value) => {
    showLinkDialog.value = value;
});

const editable = computed(() => !props.group.drawn);
const canJoin = computed(() => editable.value && !props.group.locked);
</script>

<template>
    <Head :title="group.name" />

    <AppLayout>
        <div
            class="mx-auto grid w-full max-w-[1200px] gap-x-12 gap-y-8 px-5 py-[clamp(24px,5vw,64px)] sm:px-10 lg:grid-cols-[minmax(0,1fr)_360px]"
        >
            <header class="flex min-w-0 flex-col gap-3 lg:col-start-1">
                <StepList :current="group.drawn ? 3 : 2" />
                <p
                    class="text-[13px] font-semibold tracking-[0.04em] text-brand-dark uppercase"
                >
                    Painel do organizador
                </p>
                <h1
                    class="font-display text-[clamp(32px,4vw,44px)] leading-[1.1] font-medium tracking-[-0.02em] break-words"
                >
                    {{ group.name }}
                </h1>
            </header>

            <div
                class="flex min-w-0 flex-col gap-8 lg:col-start-1 lg:row-start-2"
            >
                <InvitePanel
                    v-if="editable"
                    :code="group.code"
                    :join-url="join_url"
                    :group-name="group.name"
                    :can-join="canJoin"
                />
            </div>

            <div class="lg:col-start-2 lg:row-span-4 lg:row-start-1">
                <DrawPanel
                    :group="group"
                    :count="participants.length"
                    :min-participants="min_participants"
                    :feasibility="feasibility"
                    :processing="actions.processing.value"
                    @draw="actions.confirmDraw.value = true"
                    @undo="actions.confirmUndo.value = true"
                />
            </div>

            <div class="flex min-w-0 flex-col gap-8 lg:col-start-1">
                <ParticipantList
                    :participants="participants"
                    :can-remove="editable"
                    @remove="actions.askRemove"
                />
                <ExclusionsPanel
                    :exclusions="exclusions"
                    :editable="editable"
                    :can-add="participants.length >= 2"
                    @add="showExclusion = true"
                    @remove="actions.askRemoveExclusion"
                />
                <SettingsPanel
                    :group="group"
                    :editable="editable"
                    @edit="showEdit = true"
                    @password="showPassword = true"
                    @toggle-lock="actions.toggleLock(group)"
                    @delete-group="actions.confirmDeleteGroup.value = true"
                />
                <section
                    aria-labelledby="meu-link"
                    class="flex flex-col gap-3 border-t border-line-faint pt-6"
                >
                    <h2
                        id="meu-link"
                        class="font-display text-[22px] font-medium"
                    >
                        Seu link de organizador
                    </h2>
                    <p class="text-sm leading-relaxed text-ink-muted">
                        Este link é secreto: quem tiver ele controla o grupo.
                        Guarde em um lugar seguro.
                    </p>
                    <SecretLinkCard
                        :url="admin_url"
                        copy-message="Link do organizador copiado."
                    />
                </section>
            </div>
        </div>

        <SecretLinkDialog
            v-model:open="showLinkDialog"
            title="Guarde o link do organizador"
            description="É por ele que você volta para sortear e ajustar o grupo. Quem tiver o link manda no grupo, então não compartilhe."
            :url="admin_url"
            whatsapp-text="Link do organizador do amigo secreto (secreto, só meu):"
            whatsapp-label="Enviar para mim no WhatsApp"
        />
        <OrganizerDialogs
            :actions="actions"
            :count="participants.length"
            :admin-path="pathFromUrl(admin_url)"
            :group-name="group.name"
        />
        <GroupSettingsDialog
            v-model:open="showEdit"
            :token="token"
            :group="group"
        />
        <GroupPasswordDialog
            v-model:open="showPassword"
            :token="token"
            :has-password="group.has_password"
        />
        <AddExclusionDialog
            v-model:open="showExclusion"
            :token="token"
            :participants="participants"
        />
    </AppLayout>
</template>
