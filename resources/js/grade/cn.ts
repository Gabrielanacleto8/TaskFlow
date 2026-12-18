import { clsx, type ClassValue } from 'clsx';
import { extendTailwindMerge } from 'tailwind-merge';

/** tailwind-merge ciente dos tamanhos de texto do projeto (text-body, text-label…), para não confundi-los com cores. */
const mesclar = extendTailwindMerge({
    extend: {
        classGroups: {
            'font-size': [{ text: ['title-lg', 'title-md', 'body', 'body-strong', 'label', 'caption', 'overline', 'id', 'acao'] }],
        },
    },
});

export function cn(...classes: ClassValue[]): string {
    return mesclar(clsx(classes));
}
