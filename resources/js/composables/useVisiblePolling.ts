import { useDocumentVisibility } from '@vueuse/core';
import { onScopeDispose, toValue, watch } from 'vue';
import type { MaybeRefOrGetter } from 'vue';

type Options = {
    enabled: MaybeRefOrGetter<boolean>;
    intervalMs?: number;
};

/**
 * Repete `task` enquanto a aba esta visivel: pausa quando ela some e, ao voltar,
 * roda na hora. `task` pode devolver quanto esperar ate a proxima (recuo apos erro).
 * O intervalo ganha uma variacao pequena para as pessoas de uma mesma rede nao
 * baterem no servidor ao mesmo tempo.
 */
export function useVisiblePolling(
    task: () => Promise<number | void>,
    { enabled, intervalMs = 15_000 }: Options,
): void {
    const visibility = useDocumentVisibility();
    let timer: ReturnType<typeof setTimeout> | undefined;
    let running = false;

    const active = (): boolean =>
        toValue(enabled) && visibility.value === 'visible';

    function stop(): void {
        clearTimeout(timer);
        timer = undefined;
    }

    function schedule(delay = intervalMs + Math.random() * 3_000): void {
        stop();

        if (active()) {
            timer = setTimeout(tick, delay);
        }
    }

    async function tick(): Promise<void> {
        if (running || !active()) {
            return;
        }

        running = true;
        let wait: number | void;

        try {
            wait = await task();
        } finally {
            running = false;
        }

        schedule(typeof wait === 'number' ? wait : undefined);
    }

    watch(
        [() => toValue(enabled), visibility],
        ([isEnabled, state], previous) => {
            if (!isEnabled || state !== 'visible') {
                stop();

                return;
            }

            // Voltou a ficar visivel: atualiza agora. Na primeira vez, so agenda.
            if (previous && previous[1] !== 'visible') {
                void tick();
            } else {
                schedule();
            }
        },
        { immediate: true },
    );

    onScopeDispose(stop);
}
