import { onBeforeUnmount, onMounted, ref } from 'vue';
import {
    readSavedGroups,
    removeSavedGroup,
    SAVED_GROUPS_KEY,
} from '@/lib/savedGroups';
import type { SavedGroup } from '@/lib/savedGroups';

/** Lista reativa dos grupos guardados neste aparelho. */
export function useSavedGroups() {
    const groups = ref<SavedGroup[]>([]);

    function refresh(): void {
        groups.value = readSavedGroups();
    }

    function onStorage(event: StorageEvent): void {
        if (event.key === null || event.key === SAVED_GROUPS_KEY) {
            refresh();
        }
    }

    function forget(path: string): void {
        removeSavedGroup(path);
        refresh();
    }

    onMounted(() => {
        refresh();
        window.addEventListener('storage', onStorage);
        window.addEventListener('amigosecreto:grupos', refresh);
    });

    onBeforeUnmount(() => {
        window.removeEventListener('storage', onStorage);
        window.removeEventListener('amigosecreto:grupos', refresh);
    });

    return { groups, forget, refresh };
}
