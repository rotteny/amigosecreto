import { hashText } from '@/lib/hashText';

const PREFIX = 'amigosecreto:visto:';

function hashKey(
    groupCode: string,
    drawVersion: number,
    token: string,
): Promise<string> {
    return hashText(`${groupCode}:${drawVersion}:${token}`);
}

/**
 * Guarda apenas que a revelacao desta pessoa, nesta rodada do sorteio, ja foi vista.
 * O token pessoal entra so no hash: nem ele nem o nome tirado vao ao localStorage.
 */
export async function hasSeenReveal(
    groupCode: string,
    drawVersion: number,
    token: string,
): Promise<boolean> {
    try {
        const key = PREFIX + (await hashKey(groupCode, drawVersion, token));

        return window.localStorage.getItem(key) === '1';
    } catch {
        return false;
    }
}

export async function markRevealSeen(
    groupCode: string,
    drawVersion: number,
    token: string,
): Promise<void> {
    try {
        const key = PREFIX + (await hashKey(groupCode, drawVersion, token));
        window.localStorage.setItem(key, '1');
    } catch {
        // sem armazenamento: so perde o atalho
    }
}
