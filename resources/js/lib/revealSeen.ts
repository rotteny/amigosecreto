const PREFIX = 'amigosecreto:visto:';

async function hashKey(
    groupCode: string,
    drawVersion: number,
    token: string,
): Promise<string> {
    const text = `${groupCode}:${drawVersion}:${token}`;

    if (window.crypto?.subtle) {
        const digest = await window.crypto.subtle.digest(
            'SHA-256',
            new TextEncoder().encode(text),
        );

        return Array.from(new Uint8Array(digest))
            .map((b) => b.toString(16).padStart(2, '0'))
            .join('')
            .slice(0, 32);
    }

    // Fallback (contexto sem crypto.subtle): FNV-1a, so para nao repetir a revelacao.
    let h = 0x811c9dc5;

    for (let i = 0; i < text.length; i++) {
        h ^= text.charCodeAt(i);
        h = Math.imul(h, 0x01000193) >>> 0;
    }

    return h.toString(16).padStart(8, '0');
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
