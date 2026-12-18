/**
 * URLs do contrato (docs/arquitetura.md, tabela HTTP), centralizadas aqui.
 * Quando o backend publicar as rotas, so este arquivo precisa mudar.
 */
const enc = encodeURIComponent;

export const urls = {
    home: () => '/',
    myGroups: () => '/meus-grupos',
    privacy: () => '/privacidade',
    createGroup: () => '/grupos',
    join: (code?: string | null) =>
        code ? `/entrar/${enc(code.trim().toUpperCase())}` : '/entrar',
    submitJoin: () => '/entrar',

    organizer: (token: string) => `/o/${enc(token)}`,
    organizerPassword: (token: string) => `/o/${enc(token)}/senha`,
    organizerLock: (token: string) => `/o/${enc(token)}/trava`,
    organizerParticipant: (token: string, id: string) =>
        `/o/${enc(token)}/participantes/${enc(id)}`,
    organizerExclusions: (token: string) => `/o/${enc(token)}/exclusoes`,
    organizerExclusion: (token: string, id: number) =>
        `/o/${enc(token)}/exclusoes/${id}`,
    organizerDelete: (token: string) => `/o/${enc(token)}`,
    organizerDraw: (token: string) => `/o/${enc(token)}/sorteio`,

    participant: (token: string) => `/p/${enc(token)}`,
    participantDelete: (token: string) => `/p/${enc(token)}`,
    participantName: (token: string) => `/p/${enc(token)}/nome`,
    myData: (token: string) => `/p/${enc(token)}/meus-dados`,
    wishes: (token: string) => `/p/${enc(token)}/desejos`,
    wish: (token: string, id: number) => `/p/${enc(token)}/desejos/${id}`,
    delivery: (token: string) => `/p/${enc(token)}/entrega`,
    vault: (token: string) => `/p/${enc(token)}/cofre`,
    messages: (token: string) => `/p/${enc(token)}/mensagens`,
    gift: (token: string) => `/p/${enc(token)}/presente`,
    received: (token: string) => `/p/${enc(token)}/recebido`,
} as const;

/** Ultimo segmento do caminho de uma URL secreta (o token). */
export function tokenFromUrl(url: string): string {
    const path = url.split(/[?#]/)[0].replace(/\/+$/, '');

    return decodeURIComponent(path.slice(path.lastIndexOf('/') + 1));
}

/** Caminho relativo (sem origem) de uma URL absoluta, para guardar no aparelho. */
export function pathFromUrl(url: string): string {
    try {
        const parsed = new URL(url, window.location.origin);

        return parsed.pathname;
    } catch {
        return url;
    }
}
