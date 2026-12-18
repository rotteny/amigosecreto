import { toast } from 'vue-sonner';

export function absoluteUrl(pathOrUrl: string): string {
    return new URL(pathOrUrl, window.location.origin).toString();
}

export function whatsappLink(text: string): string {
    return `https://wa.me/?text=${encodeURIComponent(text)}`;
}

export async function copyToClipboard(
    text: string,
    successMessage = 'Copiado.',
): Promise<boolean> {
    try {
        await navigator.clipboard.writeText(text);
        toast.success(successMessage);

        return true;
    } catch {
        toast.error('Não deu para copiar. Selecione o texto e copie à mão.');

        return false;
    }
}
