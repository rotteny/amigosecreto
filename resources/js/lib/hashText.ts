/**
 * Resumo curto e estavel de um texto, para usar como chave no localStorage sem
 * gravar o texto original (tokens secretos nunca entram em claro).
 */
export async function hashText(text: string): Promise<string> {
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

    // Fallback (contexto sem crypto.subtle): FNV-1a, so para nao repetir avisos.
    let h = 0x811c9dc5;

    for (let i = 0; i < text.length; i++) {
        h ^= text.charCodeAt(i);
        h = Math.imul(h, 0x01000193) >>> 0;
    }

    return h.toString(16).padStart(8, '0');
}
