<script setup lang="ts">
import { Copy, MessageCircle } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { absoluteUrl, copyToClipboard, whatsappLink } from '@/lib/share';

const props = defineProps<{
    url: string;
    copyMessage: string;
    whatsappText?: string;
    whatsappLabel?: string;
}>();

const full = computed(() => absoluteUrl(props.url));
</script>

<template>
    <div class="flex flex-col gap-3">
        <input
            type="text"
            readonly
            :value="full"
            aria-label="Link"
            class="h-12 w-full min-w-0 rounded-xl border border-line bg-cream px-4 text-sm text-ink-soft"
            @focus="($event.target as HTMLInputElement).select()"
        />
        <div class="flex flex-wrap gap-2">
            <Button
                type="button"
                variant="outline"
                @click="copyToClipboard(full, copyMessage)"
            >
                <Copy />
                Copiar link
            </Button>
            <Button
                v-if="whatsappText"
                as="a"
                variant="outline"
                :href="whatsappLink(`${whatsappText} ${full}`)"
                target="_blank"
                rel="noopener noreferrer"
            >
                <MessageCircle />
                {{ whatsappLabel ?? 'Enviar pelo WhatsApp' }}
            </Button>
        </div>
    </div>
</template>
