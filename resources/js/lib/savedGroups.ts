import { clearSeen } from '@/lib/chatSeen';
import { tokenFromUrl } from '@/lib/urls';

export type SavedRole = 'organizer' | 'participant';

export type SavedGroup = {
    name: string;
    role: SavedRole;
    /** Caminho do link secreto (ex.: /p/abc). Fica so neste aparelho. */
    path: string;
    saved_at: string;
};

export const SAVED_GROUPS_KEY = 'amigosecreto:grupos';

function isSavedGroup(value: unknown): value is SavedGroup {
    if (typeof value !== 'object' || value === null) {
        return false;
    }

    const v = value as Record<string, unknown>;

    return (
        typeof v.name === 'string' &&
        typeof v.path === 'string' &&
        (v.role === 'organizer' || v.role === 'participant')
    );
}

export function readSavedGroups(): SavedGroup[] {
    try {
        const raw = window.localStorage.getItem(SAVED_GROUPS_KEY);
        const parsed: unknown = raw ? JSON.parse(raw) : [];

        return Array.isArray(parsed) ? parsed.filter(isSavedGroup) : [];
    } catch {
        return [];
    }
}

function writeSavedGroups(groups: SavedGroup[]): void {
    try {
        window.localStorage.setItem(SAVED_GROUPS_KEY, JSON.stringify(groups));
        window.dispatchEvent(new Event('amigosecreto:grupos'));
    } catch {
        // armazenamento indisponivel (modo privado): segue sem guardar
    }
}

/** Grava ou atualiza o grupo, usando o caminho como identidade. */
export function saveGroup(entry: Omit<SavedGroup, 'saved_at'>): void {
    const rest = readSavedGroups().filter((g) => g.path !== entry.path);

    writeSavedGroups([
        { ...entry, saved_at: new Date().toISOString() },
        ...rest,
    ]);
}

export function removeSavedGroup(path: string): void {
    void clearSeen(tokenFromUrl(path));
    writeSavedGroups(readSavedGroups().filter((g) => g.path !== path));
}

export function isGroupSaved(path: string): boolean {
    return readSavedGroups().some((g) => g.path === path);
}
