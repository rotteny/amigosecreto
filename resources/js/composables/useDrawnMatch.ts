import { router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import type { Ref } from 'vue';
import type { DrawnMatch } from '@/types';

/**
 * `match` e um prop opcional do Inertia: nao vem na carga inicial e some a cada
 * visita comum. Guardamos a ultima copia recebida e pedimos so ele com `reload`.
 */
export function useDrawnMatch(incoming: () => DrawnMatch | null | undefined) {
    const match: Ref<DrawnMatch | null> = ref(null);
    const loading = ref(false);

    watch(
        incoming,
        (value) => {
            if (value) {
                match.value = value;
            }
        },
        { immediate: true },
    );

    function load(): Promise<void> {
        loading.value = true;

        return new Promise((resolve) => {
            router.reload({
                only: ['match'],
                onFinish: () => {
                    loading.value = false;
                    resolve();
                },
            });
        });
    }

    return { match, loading, load };
}

/** Recarrega so o `match` (depois de enviar mensagem ou status). */
export function reloadMatch(onFinish?: () => void): void {
    router.reload({ only: ['match'], onFinish });
}
