import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';

const TOAST_ID = 'http-error';
const SESSION_EXPIRED = 'Sua sessão expirou. Recarregue a página.';
const GENERIC_ERROR = 'Algo deu errado. Tente de novo.';

/**
 * Erros HTTP que o Inertia mostraria num modal HTML viram toast.
 * O 409 (versão de assets) segue em assetVersionReload e o 429 do formulário
 * em useTooManyAttempts, que respondem antes deste evento global.
 */
export function initializeHttpErrorToast(): void {
    router.on('httpException', (event) => {
        const status = event.detail.response.status;

        if (status === 419) {
            toast.error(SESSION_EXPIRED, {
                id: TOAST_ID,
                duration: Infinity,
                action: {
                    label: 'Recarregar',
                    onClick: () => window.location.reload(),
                },
            });

            return false;
        }

        if (status === 500 || status === 503) {
            toast.error(GENERIC_ERROR, { id: TOAST_ID });

            return false;
        }
    });
}
