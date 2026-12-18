import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { reloadMatch } from '@/composables/useDrawnMatch';
import { urls } from '@/lib/urls';
import type { Gift, GiftStatus } from '@/types';

/**
 * Quem presenteia avisa que comprou ou enviou. O passo avanca na tela assim que
 * a pessoa clica (`shown`); se o servidor recusar, volta ao que ele diz ser verdade.
 */
export function useGiftUpdate(
    token: () => string,
    drawVersion: () => number,
    current: () => Gift,
) {
    const form = useForm({
        status: 'bought' as 'bought' | 'shipped',
        tracking_code: current().tracking_code ?? '',
    });
    const pending = ref<GiftStatus | null>(null);

    const shown = computed<Gift>(() =>
        pending.value === null
            ? current()
            : {
                  status: pending.value,
                  tracking_code:
                      pending.value === 'shipped'
                          ? form.tracking_code.trim() || null
                          : null,
              },
    );

    function mark(status: 'bought' | 'shipped'): void {
        let accepted = false;
        pending.value = status;

        if (status === 'bought') {
            form.tracking_code = '';
        }

        form.transform((data) => ({
            draw_version: drawVersion(),
            status,
            tracking_code:
                status === 'shipped' ? data.tracking_code.trim() || null : null,
        })).put(urls.gift(token()), {
            preserveScroll: true,
            onSuccess: () => {
                accepted = true;
                reloadMatch(() => {
                    pending.value = null;
                });
            },
            onFinish: () => {
                if (!accepted) {
                    pending.value = null;
                }
            },
        });
    }

    return { form, shown, mark };
}
