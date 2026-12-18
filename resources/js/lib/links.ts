export type SafeLink = { href: string; label: string };

/** So deixa passar http/https; qualquer outra coisa nao vira link clicavel. */
export function toSafeLinks(links: string[]): SafeLink[] {
    return links.flatMap((raw) => {
        try {
            const url = new URL(raw);

            if (url.protocol !== 'http:' && url.protocol !== 'https:') {
                return [];
            }

            return [
                {
                    href: url.toString(),
                    label: url.hostname.replace(/^www\./, ''),
                },
            ];
        } catch {
            return [];
        }
    });
}
