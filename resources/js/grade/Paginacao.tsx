/**
 * Rodapé: "1–25 de 40", itens por página e navegação entre páginas.
 */
import { Icone } from './Icone';
import type { Dados } from './tipos';

interface Props {
    dados: Dados;
    opcoes: number[];
    aoMudarPagina: (pagina: number) => void;
    aoMudarPorPagina: (porPagina: number) => void;
}

function paginasVisiveis(atual: number, ultima: number): Array<number | '…'> {
    const paginas = new Set([1, ultima, atual - 1, atual, atual + 1].filter((p) => p >= 1 && p <= ultima));
    const ordenadas = [...paginas].sort((a, b) => a - b);
    const resultado: Array<number | '…'> = [];
    ordenadas.forEach((pagina, indice) => {
        if (indice > 0 && pagina - ordenadas[indice - 1] > 1) {
            resultado.push('…');
        }
        resultado.push(pagina);
    });

    return resultado;
}

export function Paginacao({ dados, opcoes, aoMudarPagina, aoMudarPorPagina }: Props) {
    const primeiro = dados.total === 0 ? 0 : (dados.pagina - 1) * dados.porPagina + 1;
    const ultimo = Math.min(dados.pagina * dados.porPagina, dados.total);
    const botao = (rotulo: string, icone: string, pagina: number, desabilitado: boolean) => (
        <button type="button" className="ds-pagina" aria-label={rotulo} title={rotulo} disabled={desabilitado}
                aria-disabled={desabilitado || undefined} onClick={() => aoMudarPagina(pagina)}>
            <Icone nome={icone} />
        </button>
    );

    return (
        <nav className="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-line px-3 py-2 text-body text-ink-muted" aria-label="Paginação">
            <span className="tabular-nums" aria-live="polite">{primeiro}–{ultimo} de {dados.total}</span>
            <label className="flex items-center gap-2">
                Por página
                <select className="ds-select" value={dados.porPagina} onChange={(e) => aoMudarPorPagina(Number(e.target.value))}>
                    {opcoes.map((opcao) => <option key={opcao} value={opcao}>{opcao}</option>)}
                </select>
            </label>
            {dados.ultimaPagina > 1 && (
                <div className="ml-auto flex items-center gap-0.5">
                    {botao('Primeira página', 'primeira', 1, dados.pagina === 1)}
                    {botao('Página anterior', 'anterior', dados.pagina - 1, dados.pagina === 1)}
                    {paginasVisiveis(dados.pagina, dados.ultimaPagina).map((pagina, indice) => (
                        pagina === '…'
                            ? <span key={`reticencias-${indice}`} className="px-1 text-ink-subtle">…</span>
                            : (
                                <button key={pagina} type="button" className="ds-pagina" aria-current={pagina === dados.pagina ? 'page' : undefined}
                                        aria-label={`Página ${pagina}`} onClick={() => aoMudarPagina(pagina)}>{pagina}</button>
                            )
                    ))}
                    {botao('Próxima página', 'proxima', dados.pagina + 1, dados.pagina === dados.ultimaPagina)}
                    {botao('Última página', 'ultima', dados.ultimaPagina, dados.pagina === dados.ultimaPagina)}
                </div>
            )}
        </nav>
    );
}
