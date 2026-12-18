<script setup lang="ts">
import AppDialog from '@/components/feedback/AppDialog.vue';
import SecretLinkCard from '@/components/group/SecretLinkCard.vue';
import { Button } from '@/components/ui/button';

defineProps<{
    title: string;
    description: string;
    url: string;
    whatsappText: string;
    whatsappLabel: string;
}>();

const open = defineModel<boolean>('open', { default: false });
</script>

<template>
    <AppDialog v-model:open="open" :title="title" :description="description">
        <SecretLinkCard
            :url="url"
            copy-message="Link copiado. Guarde em um lugar seguro."
            :whatsapp-text="whatsappText"
            :whatsapp-label="whatsappLabel"
        />
        <template #footer>
            <Button type="button" @click="open = false">Já guardei</Button>
        </template>
    </AppDialog>
</template>
