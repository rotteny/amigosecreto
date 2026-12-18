import { useIntersectionObserver } from '@vueuse/core';
import { ref } from 'vue';
import type { MaybeElementRef } from '@vueuse/core';

/**
 * Verdadeiro quando o elemento esta de fato na area visivel: metade dele, ou
 * metade da altura da janela quando ele e maior que a tela.
 */
export function useElementVisible(target: MaybeElementRef) {
    const visible = ref(false);

    useIntersectionObserver(
        target,
        (entries) => {
            const entry = entries[entries.length - 1];

            if (!entry) {
                return;
            }

            const viewport = entry.rootBounds?.height ?? window.innerHeight;
            const needed =
                Math.min(entry.boundingClientRect.height, viewport) / 2;

            visible.value =
                entry.isIntersecting && entry.intersectionRect.height >= needed;
        },
        { threshold: Array.from({ length: 21 }, (_, i) => i / 20) },
    );

    return visible;
}
