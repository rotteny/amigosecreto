import { router } from '@inertiajs/vue3';
import type { usePage } from '@inertiajs/vue3';

type CurrentPage = ReturnType<typeof usePage>;
type IncomingPage = { component: string; props: Record<string, unknown> };

export type RefreshResult =
    | { outcome: 'updated' | 'unchanged' | 'skipped' | 'failed' }
    | { outcome: 'throttled'; retryAfterMs: number };

const THROTTLE_FALLBACK_MS = 60_000;

let visitsInFlight = 0;
let visitsStarted = 0;
let tracking = false;

/** Conta as visitas do Inertia para nao sobrescrever o resultado de uma acao da pessoa. */
function trackVisits(): void {
    if (tracking) {
        return;
    }

    tracking = true;
    router.on('start', () => {
        visitsInFlight++;
        visitsStarted++;
    });
    router.on('finish', () => {
        visitsInFlight = Math.max(0, visitsInFlight - 1);
    });
}

function retryAfter(response: Response): number {
    const seconds = Number(response.headers.get('Retry-After'));

    return Number.isFinite(seconds) && seconds > 0
        ? seconds * 1000
        : THROTTLE_FALLBACK_MS;
}

/**
 * Recarga parcial silenciosa da pagina atual. Fica fora de `router.reload` de
 * proposito: uma visita do Inertia mostra barra de progresso, cancela envios em
 * andamento e, em 429/404, trocaria a tela pela pagina de erro. Aqui qualquer
 * falha e ignorada e a tela continua como estava.
 */
export async function refreshProps(
    page: CurrentPage,
    keys: string[],
): Promise<RefreshResult> {
    trackVisits();

    if (visitsInFlight > 0) {
        return { outcome: 'skipped' };
    }

    const startedAt = visitsStarted;

    try {
        const response = await fetch(page.url, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                Accept: 'text/html, application/xhtml+xml',
                'X-Requested-With': 'XMLHttpRequest',
                'X-Inertia': 'true',
                'X-Inertia-Version': page.version ?? '',
                'X-Inertia-Partial-Component': page.component,
                'X-Inertia-Partial-Data': keys.join(','),
            },
        });

        if (response.status === 429) {
            return { outcome: 'throttled', retryAfterMs: retryAfter(response) };
        }

        if (!response.ok || !response.headers.has('X-Inertia')) {
            return { outcome: 'failed' };
        }

        const incoming = (await response.json()) as IncomingPage;

        if (
            incoming.component !== page.component ||
            visitsStarted !== startedAt ||
            visitsInFlight > 0
        ) {
            return { outcome: 'skipped' };
        }

        const fresh = Object.fromEntries(
            keys
                .filter((key) => key in incoming.props)
                .map((key) => [key, incoming.props[key]]),
        );
        const changed = Object.keys(fresh).some(
            (key) =>
                JSON.stringify(fresh[key]) !==
                JSON.stringify((page.props as Record<string, unknown>)[key]),
        );

        if (!changed) {
            return { outcome: 'unchanged' };
        }

        router.replace({
            props: (current) => ({ ...current, ...fresh }),
            preserveScroll: true,
            preserveState: true,
        });

        return { outcome: 'updated' };
    } catch {
        return { outcome: 'failed' };
    }
}
