const MONTHS = [
    'janeiro',
    'fevereiro',
    'março',
    'abril',
    'maio',
    'junho',
    'julho',
    'agosto',
    'setembro',
    'outubro',
    'novembro',
    'dezembro',
];

function parseIso(iso: string): { y: number; m: number; d: number } | null {
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(iso);

    return match ? { y: +match[1], m: +match[2], d: +match[3] } : null;
}

/** "2026-12-23" -> "23 de dezembro". */
export function formatLongDate(iso: string): string {
    const p = parseIso(iso);

    return p ? `${p.d} de ${MONTHS[p.m - 1]}` : iso;
}

/** "2026-12-23" -> "23/12". */
export function formatShortDate(iso: string): string {
    const p = parseIso(iso);

    return p
        ? `${String(p.d).padStart(2, '0')}/${String(p.m).padStart(2, '0')}`
        : iso;
}

/** "2026-12-23" -> "23/12/2026". */
export function formatFullDate(iso: string): string {
    const p = parseIso(iso);

    return p
        ? `${String(p.d).padStart(2, '0')}/${String(p.m).padStart(2, '0')}/${p.y}`
        : iso;
}

/** Centavos -> "R$ 80,00". */
export function formatMoney(cents: number | null): string {
    if (cents === null) {
        return 'Sem valor combinado';
    }

    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    }).format(cents / 100);
}

/** Dias inteiros ate uma data ISO (0 = hoje, negativo = passou). */
export function daysUntil(iso: string, now: Date = new Date()): number {
    const p = parseIso(iso);

    if (!p) {
        return 0;
    }

    const target = Date.UTC(p.y, p.m - 1, p.d);
    const today = Date.UTC(now.getFullYear(), now.getMonth(), now.getDate());

    return Math.round((target - today) / 86_400_000);
}

export function countdownLabel(iso: string, now: Date = new Date()): string {
    const days = daysUntil(iso, now);

    if (days < 0) {
        return 'A troca já aconteceu';
    }

    if (days === 0) {
        return 'A troca é hoje';
    }

    return days === 1 ? 'Falta 1 dia' : `Faltam ${days} dias`;
}

export function formatDay(iso: string): string {
    const p = parseIso(iso);

    return p ? formatShortDate(iso) : '';
}

export function formatTime(iso: string): string {
    const date = new Date(iso);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    return new Intl.DateTimeFormat('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
}

export function initialOf(name: string): string {
    return name.trim().charAt(0).toLocaleUpperCase('pt-BR') || '?';
}

export function firstName(name: string): string {
    return name.trim().split(/\s+/)[0] ?? name;
}

/** Texto digitado em reais ("80", "80,50") -> centavos; vazio -> null. */
export function parseMoneyToCents(text: string): number | null {
    const cleaned = text.replace(/[^\d,.]/g, '').replace(/\./g, '');
    const normalized = cleaned.replace(',', '.');

    if (normalized === '' || Number.isNaN(Number(normalized))) {
        return null;
    }

    return Math.round(Number(normalized) * 100);
}

export function centsToInput(cents: number | null): string {
    if (cents === null) {
        return '';
    }

    return (cents / 100).toFixed(2).replace('.', ',');
}
