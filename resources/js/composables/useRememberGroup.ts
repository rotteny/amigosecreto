import { onMounted, ref, toValue, watch } from 'vue';
import type { MaybeRefOrGetter } from 'vue';
import { isGroupSaved, saveGroup } from '@/lib/savedGroups';
import type { SavedRole } from '@/lib/savedGroups';
import { pathFromUrl } from '@/lib/urls';

/**
 * Grava o grupo em "Meus grupos" ao abrir uma pagina com token.
 * `isNewOnDevice` diz se este aparelho ainda nao conhecia o link.
 */
export function useRememberGroup(
    name: MaybeRefOrGetter<string>,
    role: SavedRole,
    url: MaybeRefOrGetter<string>,
) {
    const isNewOnDevice = ref(false);

    function remember(): void {
        saveGroup({
            name: toValue(name),
            role,
            path: pathFromUrl(toValue(url)),
        });
    }

    onMounted(() => {
        isNewOnDevice.value = !isGroupSaved(pathFromUrl(toValue(url)));
        remember();
    });
    watch(() => toValue(name), remember);

    return { isNewOnDevice };
}
