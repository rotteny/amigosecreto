import { router } from '@inertiajs/vue3';

/**
 * O Inertia 3 ignora em silêncio o 409 de versão de assets quando a visita é
 * async, e `router.reload()` é sempre async (ver README, Tempo real).
 * Aqui a gente faz o location visit que ele deixou de fazer.
 */
export function reloadOnAssetVersionChange(): void {
    router.on('location', (event) => {
        if (!event.detail.versionChange) {
            return;
        }

        window.location.assign(event.detail.url.href);

        return false;
    });
}
