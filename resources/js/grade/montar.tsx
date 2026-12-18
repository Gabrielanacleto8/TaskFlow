/**
 * Monta a tabela de dados em cada [data-grade-de-dados] da página (componente Blade <x-grade-de-dados>).
 */
import { createRoot } from 'react-dom/client';
import { DataGrid } from './DataGrid';
import type { Definicao } from './tipos';

export function montarGrades(): void {
    document.querySelectorAll<HTMLElement>('[data-grade-de-dados]').forEach((elemento) => {
        const json = elemento.querySelector('[data-definicao-da-grade]')?.textContent;
        const raiz = elemento.querySelector('[data-raiz-da-grade]');
        if (!json || !raiz) {
            return;
        }

        const definicao = JSON.parse(json) as Definicao;
        raiz.innerHTML = '';
        createRoot(raiz).render(<DataGrid definicao={definicao} />);
    });
}
