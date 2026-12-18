import { hashText } from '@/lib/hashText';

const PREFIX = 'amigosecreto:lida:';

/** O que ja foi visto: conversa de cada lado (id da ultima mensagem do outro lado) e o status do presente. */
export type SeenKind = 'giver' | 'receiver' | 'gift';

async function tokenPrefix(token: string): Promise<string> {
    return `${PREFIX}${await hashText(token)}:`;
}

/**
 * "Lida" so existe neste aparelho. A chave e o hash do token mais a versao do
 * sorteio; o valor e so o id da ultima mensagem vista (ou o status). Nada vai ao
 * servidor: um horario de leitura no banco ajudaria a ligar as duas pontas.
 */
export async function readSeen(
    token: string,
    drawVersion: number,
    kind: SeenKind,
): Promise<string | null> {
    try {
        const key = `${await tokenPrefix(token)}${drawVersion}:${kind}`;

        return window.localStorage.getItem(key);
    } catch {
        return null;
    }
}

export async function writeSeen(
    token: string,
    drawVersion: number,
    kind: SeenKind,
    value: string,
): Promise<void> {
    try {
        const key = `${await tokenPrefix(token)}${drawVersion}:${kind}`;
        window.localStorage.setItem(key, value);
    } catch {
        // sem armazenamento: o contador volta a aparecer na proxima visita
    }
}

/** Apaga todas as marcas deste token (apagar dados ou tirar o grupo do aparelho). */
export async function clearSeen(token: string): Promise<void> {
    try {
        const prefix = await tokenPrefix(token);
        const keys: string[] = [];

        for (let i = 0; i < window.localStorage.length; i++) {
            const key = window.localStorage.key(i);

            if (key?.startsWith(prefix)) {
                keys.push(key);
            }
        }

        keys.forEach((key) => window.localStorage.removeItem(key));
    } catch {
        // nada a limpar
    }
}
