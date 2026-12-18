<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Copy, MessageCircle } from '@lucide/vue';
import { computed } from 'vue';
import { Button, buttonVariants } from '@/components/ui/button';
import { absoluteUrl, copyToClipboard, whatsappLink } from '@/lib/share';

const props = defineProps<{
    code: string;
    joinUrl: string;
    groupName: string;
    canJoin: boolean;
}>();

const link = computed(() => absoluteUrl(props.joinUrl));
const message = computed(
    () =>
        `Você foi convidado para o amigo secreto "${props.groupName}". Entre com o código ${props.code}: ${link.value}`,
);
</script>

<template>
    <section
        aria-labelledby="convite"
        class="flex flex-col gap-4 rounded-panel border border-line-soft bg-white p-5 sm:p-6"
    >
        <div class="flex flex-col gap-1">
            <h2 id="convite" class="font-display text-[22px] font-medium">
                Convide o pessoal
            </h2>
            <p class="text-sm leading-relaxed text-ink-muted">
                Cada pessoa entra com o código e recebe o próprio link. Você não
                digita ninguém, para não saber o link de ninguém.
            </p>
        </div>
        <div
            class="flex flex-col items-center gap-1 rounded-tile bg-rose px-4 py-5 text-center"
        >
            <span
                class="text-xs font-semibold tracking-[0.08em] text-brand-dark uppercase"
            >
                Código do grupo
            </span>
            <span
                class="font-display text-[clamp(36px,9vw,48px)] font-medium tracking-[0.18em] text-brand-dark select-all"
            >
                {{ code }}
            </span>
        </div>
        <div class="flex flex-wrap gap-2">
            <Button
                type="button"
                variant="brandOutline"
                @click="copyToClipboard(link, 'Link do convite copiado.')"
            >
                <Copy />
                Copiar link
            </Button>
            <Button
                as="a"
                :href="whatsappLink(message)"
                target="_blank"
                rel="noopener noreferrer"
            >
                <MessageCircle />
                Enviar pelo WhatsApp
            </Button>
            <Link
                v-if="canJoin"
                :href="joinUrl"
                :class="buttonVariants({ variant: 'ghost' })"
            >
                Entrar também como participante
            </Link>
        </div>
    </section>
</template>
