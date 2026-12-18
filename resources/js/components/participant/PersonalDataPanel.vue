<script setup lang="ts">
import { Download, LogOut } from '@lucide/vue';
import { ref } from 'vue';
import DeleteMeDialog from '@/components/participant/DeleteMeDialog.vue';
import RenameForm from '@/components/participant/RenameForm.vue';
import PrivacyLink from '@/components/privacy/PrivacyLink.vue';
import { Button } from '@/components/ui/button';
import { urls } from '@/lib/urls';

defineProps<{
    token: string;
    name: string;
    drawn: boolean;
    personalUrl: string;
}>();

const deleting = ref(false);
</script>

<template>
    <section
        aria-labelledby="meus-dados"
        class="flex flex-col gap-4 border-t border-line-faint pt-6"
    >
        <div class="flex flex-col gap-1">
            <h2 id="meus-dados" class="font-display text-[22px] font-medium">
                Meus dados
            </h2>
            <p class="text-sm leading-relaxed text-ink-muted">
                Você pode baixar, corrigir e apagar o que guardamos sobre você.
                <PrivacyLink>Como tratamos seus dados</PrivacyLink>.
            </p>
        </div>

        <RenameForm :token="token" :name="name" :drawn="drawn" />

        <p v-if="drawn" class="text-[13px] leading-relaxed text-ink-subtle">
            O arquivo traz o seu nome, desejos, entrega e a conversa com quem
            tirou você. As mensagens que você enviou a quem você tirou ficam de
            fora, porque poderiam revelar o seu par.
        </p>
        <div class="flex flex-wrap gap-2">
            <Button
                as="a"
                :href="urls.myData(token)"
                download
                variant="outline"
            >
                <Download />
                Baixar meus dados
            </Button>
            <Button
                type="button"
                variant="destructive"
                @click="deleting = true"
            >
                <LogOut />
                Apagar meus dados e sair
            </Button>
        </div>

        <DeleteMeDialog
            v-model:open="deleting"
            :token="token"
            :name="name"
            :drawn="drawn"
            :personal-url="personalUrl"
        />
    </section>
</template>
