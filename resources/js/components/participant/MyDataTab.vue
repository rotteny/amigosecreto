<script setup lang="ts">
import SecretLinkCard from '@/components/group/SecretLinkCard.vue';
import DeliveryForm from '@/components/participant/DeliveryForm.vue';
import GroupInfoCard from '@/components/participant/GroupInfoCard.vue';
import PersonalDataPanel from '@/components/participant/PersonalDataPanel.vue';
import WishlistEditor from '@/components/participant/WishlistEditor.vue';
import type { ParticipantPageProps } from '@/types';

defineProps<{
    token: string;
    group: ParticipantPageProps['group'];
    me: ParticipantPageProps['me'];
    participants: string[];
    exclusions?: { a: string; b: string }[];
    personalUrl: string;
}>();
</script>

<template>
    <div class="flex flex-col gap-8">
        <GroupInfoCard
            :group="group"
            :participants="participants"
            :exclusions="exclusions"
        />
        <WishlistEditor :token="token" :wishes="me.wishes" />
        <DeliveryForm
            :token="token"
            :address="me.address"
            :delivery-notes="me.delivery_notes"
        />
        <PersonalDataPanel
            :token="token"
            :name="me.name"
            :drawn="group.drawn"
            :personal-url="personalUrl"
        />
        <section
            aria-labelledby="link-pessoal"
            class="flex flex-col gap-3 border-t border-line-faint pt-6"
        >
            <h2 id="link-pessoal" class="font-display text-[22px] font-medium">
                Seu link pessoal
            </h2>
            <p class="text-sm leading-relaxed text-ink-muted">
                Este link é só seu: quem tem ele vê quem você tirou. Não há como
                recuperar, então copie ou envie para você mesmo.
            </p>
            <SecretLinkCard
                :url="personalUrl"
                copy-message="Seu link foi copiado. Guarde em um lugar seguro."
                whatsapp-text="Meu link do amigo secreto (secreto, só meu):"
                whatsapp-label="Enviar para mim no WhatsApp"
            />
        </section>
    </div>
</template>
