import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { removeSavedGroup } from '@/lib/savedGroups';
import { urls } from '@/lib/urls';
import type { Exclusion, GroupSummary, OrganizerParticipant } from '@/types';

/** Acoes destrutivas ou irreversiveis do organizador, cada uma com confirmacao. */
export function useOrganizerActions(token: string) {
    const processing = ref(false);
    const removing = ref<OrganizerParticipant | null>(null);
    const removingExclusion = ref<Exclusion | null>(null);
    const confirmDraw = ref(false);
    const confirmUndo = ref(false);
    const confirmDeleteGroup = ref(false);
    const deleteError = ref<string | undefined>();
    const confirmRemove = ref(false);
    const confirmRemoveExclusion = ref(false);

    function run(method: 'post' | 'delete' | 'put', url: string, data = {}) {
        processing.value = true;
        const options = {
            preserveScroll: true,
            onFinish: () => {
                processing.value = false;
            },
        };

        if (method === 'delete') {
            router.delete(url, options);
        } else if (method === 'post') {
            router.post(url, data, options);
        } else {
            router.put(url, data, options);
        }
    }

    function askRemove(person: OrganizerParticipant): void {
        removing.value = person;
        confirmRemove.value = true;
    }

    function doRemove(): void {
        if (removing.value) {
            run('delete', urls.organizerParticipant(token, removing.value.id));
        }

        confirmRemove.value = false;
    }

    function askRemoveExclusion(item: Exclusion): void {
        removingExclusion.value = item;
        confirmRemoveExclusion.value = true;
    }

    function doRemoveExclusion(): void {
        if (removingExclusion.value) {
            run(
                'delete',
                urls.organizerExclusion(token, removingExclusion.value.id),
            );
        }

        confirmRemoveExclusion.value = false;
    }

    function doDraw(): void {
        run('post', urls.organizerDraw(token));
        confirmDraw.value = false;
    }

    function doUndo(): void {
        run('delete', urls.organizerDraw(token));
        confirmUndo.value = false;
    }

    function doDeleteGroup(path: string, typedName: string): void {
        processing.value = true;
        deleteError.value = undefined;
        router.delete(urls.organizerDelete(token), {
            data: { name: typedName },
            onSuccess: () => removeSavedGroup(path),
            onError: (errors) => {
                deleteError.value = errors.name;
            },
            onFinish: () => {
                processing.value = false;
            },
        });
    }

    function toggleLock(group: GroupSummary): void {
        run('put', urls.organizerLock(token), { locked: !group.locked });
    }

    return {
        processing,
        removing,
        removingExclusion,
        confirmDraw,
        confirmUndo,
        confirmDeleteGroup,
        deleteError,
        doDeleteGroup,
        confirmRemove,
        confirmRemoveExclusion,
        askRemove,
        doRemove,
        askRemoveExclusion,
        doRemoveExclusion,
        doDraw,
        doUndo,
        toggleLock,
    };
}
