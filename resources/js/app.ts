import { createInertiaApp } from '@inertiajs/vue3';
import { reloadOnAssetVersionChange } from '@/lib/assetVersionReload';
import { initializeFlashToast } from '@/lib/flashToast';
import { initializeHttpErrorToast } from '@/lib/httpErrorToast';

const appName = import.meta.env.VITE_APP_NAME || 'Caixa Secreta';

void createInertiaApp({
    title: (title) =>
        title && title !== appName ? `${title} - ${appName}` : appName,
    progress: {
        color: '#4B5563',
    },
});

reloadOnAssetVersionChange();
initializeFlashToast();
initializeHttpErrorToast();
