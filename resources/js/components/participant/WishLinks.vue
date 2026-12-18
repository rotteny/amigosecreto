<script setup lang="ts">
import { ExternalLink } from '@lucide/vue';
import { computed } from 'vue';
import { toSafeLinks } from '@/lib/links';

const props = defineProps<{ links: string[] }>();
const safe = computed(() => toSafeLinks(props.links));
</script>

<template>
    <ul v-if="safe.length" class="m-0 flex list-none flex-wrap gap-2 p-0">
        <li v-for="link in safe" :key="link.href">
            <a
                :href="link.href"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-line-soft bg-white px-3.5 text-[13px] font-medium text-brand-dark no-underline hover:bg-rose"
            >
                <ExternalLink class="size-3.5" aria-hidden="true" />
                Comprar em {{ link.label }}
                <span class="sr-only">(abre em nova aba)</span>
            </a>
        </li>
    </ul>
</template>
