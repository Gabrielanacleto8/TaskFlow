/**
 * Tabela de dados do produto. Tudo sai de uma única definição de colunas (app/Tabelas):
 * colunas personalizáveis (mostrar, ordenar, redimensionar, fixar), visões salvas, filtros por tipo,
 * seleção com ações em massa, navegação por teclado, virtualização e lista de cartões no celular.
 *
 * Teclado (com o foco numa linha): ↑ ↓ movem, Home/End vão ao início/fim, PageUp/PageDown pulam 10,
 * Enter abre, Espaço seleciona, Ctrl+A seleciona a página e Esc limpa a seleção.
 */
import * as DropdownMenu from '@radix-ui/react-dropdown-menu';
import { useVirtualizer } from '@tanstack/react-virtual';
import { useCallback, useEffect, useMemo, useRef, useState, type CSSProperties, type KeyboardEvent, type MouseEvent, type PointerEvent } from 'react';
import { executarAcao, executarAcaoEmMassa } from './acoes';
import { BarraDeFerramentas } from './BarraDeFerramentas';
import { Celula } from './Celula';
import { cn } from './cn';
import { Icone } from './Icone';
import { Paginacao } from './Paginacao';
import type { Acao, Definicao, DefinicaoDeColuna, EstadoDaColuna, Linha } from './tipos';
import { useGrade, type EstadoDaGrade } from './useGrade';

const LARGURA_DA_SELECAO = 40;
const LARGURA_DAS_ACOES = 48;
const ALTURA_DA_LINHA = 33;
const LARGURA_MINIMA = 60;
const LARGURA_MAXIMA = 800;

function useCelular(): boolean {
    const consulta = '(max-width: 767px)';
    const [celular, setCelular] = useState(() => window.matchMedia(consulta).matches);
    useEffect(() => {
        const midia = window.matchMedia(consulta);
        const aoMudar = () => setCelular(midia.matches);
        midia.addEventListener('change', aoMudar);

        return () => midia.removeEventListener('change', aoMudar);
    }, []);

    return celular;
}

interface ColunaExibida {
    definicao: DefinicaoDeColuna;
    estado: EstadoDaColuna;
    esquerda: number | null;
    ultimaFixa: boolean;
}

export function DataGrid({ definicao }: { definicao: Definicao }) {
    const grade = useGrade(definicao);
    const celular = useCelular();
    const [filtroAberto, setFiltroAberto] = useState<string | null>(null);
    const [ativa, setAtiva] = useState(0);
    const ancoraDaSelecao = useRef<number | null>(null);
    const rolagem = useRef<HTMLDivElement>(null);

    const selecionavel = definicao.acoesEmMassa.length > 0;
    const temAcoes = grade.dados.linhas.some((linha) => linha.acoes.length > 0);
    const linhas = grade.dados.linhas;

    // Colunas visíveis: as fixadas primeiro (na ordem escolhida), com o deslocamento de cada uma.
    const colunas = useMemo<ColunaExibida[]>(() => {
        const porId = new Map(definicao.colunas.map((coluna) => [coluna.id, coluna]));
        const visiveis = grade.colunas.filter((estado) => estado.visivel && porId.has(estado.id));
        const ordenadas = [...visiveis.filter((c) => c.fixa), ...visiveis.filter((c) => !c.fixa)];
        let deslocamento = selecionavel ? LARGURA_DA_SELECAO : 0;
        const quantidadeDeFixas = ordenadas.filter((c) => c.fixa).length;

        return ordenadas.map((estado, indice) => {
            const exibida = {
                definicao: porId.get(estado.id)!,
                estado,
                esquerda: estado.fixa ? deslocamento : null,
                ultimaFixa: estado.fixa && indice === quantidadeDeFixas - 1,
            };
            if (estado.fixa) {
                deslocamento += estado.largura;
            }

            return exibida;
        });
    }, [definicao.colunas, grade.colunas, selecionavel]);

    const larguraTotal = colunas.reduce((soma, c) => soma + c.estado.largura, 0)
        + (selecionavel ? LARGURA_DA_SELECAO : 0) + (temAcoes ? LARGURA_DAS_ACOES : 0);

    const virtualizador = useVirtualizer({
        count: linhas.length,
        getScrollElement: () => rolagem.current,
        estimateSize: () => (celular ? 120 : ALTURA_DA_LINHA),
        overscan: 12,
    });

    // Volta ao topo quando a consulta muda.
    useEffect(() => {
        rolagem.current?.scrollTo({ top: 0 });
        setAtiva(0);
        ancoraDaSelecao.current = null;
    }, [grade.consulta]);

    const recarregar = grade.recarregar;
    const abrirLinha = useCallback((linha: Linha, origem: Element | null) => {
        if (linha.abrir) {
            void executarAcao(linha.abrir, recarregar, origem);
        }
    }, [recarregar]);

    const focarLinha = (indice: number) => {
        const destino = Math.max(0, Math.min(linhas.length - 1, indice));
        setAtiva(destino);
        virtualizador.scrollToIndex(destino, { align: 'auto' });
        window.requestAnimationFrame(() => {
            rolagem.current?.querySelector<HTMLElement>(`[data-indice="${destino}"]`)?.focus();
        });
    };

    const selecionarIntervalo = (indice: number, linha: Linha, comShift: boolean) => {
        if (comShift && ancoraDaSelecao.current !== null) {
            const [inicio, fim] = [ancoraDaSelecao.current, indice].sort((a, b) => a - b);
            grade.selecionarLinhas(linhas.slice(inicio, fim + 1), true);
        } else {
            grade.alternarSelecao(linha);
        }
        ancoraDaSelecao.current = indice;
    };

    const aoTeclarNaLinha = (evento: KeyboardEvent<HTMLElement>, indice: number, linha: Linha) => {
        if (evento.target !== evento.currentTarget) {
            return;
        }
        const passos: Record<string, number> = { ArrowDown: 1, ArrowUp: -1, PageDown: 10, PageUp: -10 };

        if (evento.key in passos) {
            evento.preventDefault();
            focarLinha(indice + passos[evento.key]);
        } else if (evento.key === 'Home' || evento.key === 'End') {
            evento.preventDefault();
            focarLinha(evento.key === 'Home' ? 0 : linhas.length - 1);
        } else if (evento.key === 'Enter') {
            evento.preventDefault();
            abrirLinha(linha, evento.currentTarget);
        } else if (evento.key === ' ' && selecionavel) {
            evento.preventDefault();
            selecionarIntervalo(indice, linha, evento.shiftKey);
        } else if ((evento.ctrlKey || evento.metaKey) && evento.key.toLowerCase() === 'a' && selecionavel) {
            evento.preventDefault();
            grade.selecionarLinhas(linhas, true);
        } else if (evento.key === 'Escape' && grade.selecao.size > 0) {
            grade.limparSelecao();
        }
    };

    const aoClicarNaLinha = (evento: MouseEvent<HTMLElement>, linha: Linha) => {
        // Cliques em links, botões e caixas de seleção mantêm a própria função.
        if ((evento.target as Element).closest('a, button, input, label, [role="menuitem"]')) {
            return;
        }
        abrirLinha(linha, evento.currentTarget);
    };

    const selecionadasNaPagina = linhas.filter((linha) => grade.selecao.has(linha.id)).length;
    const todasMarcadas = linhas.length > 0 && selecionadasNaPagina === linhas.length;
    const colunasVisiveis = colunas.map((c) => c.definicao);
    const itensVirtuais = virtualizador.getVirtualItems();
    const espacoAcima = itensVirtuais[0]?.start ?? 0;
    const espacoAbaixo = itensVirtuais.length > 0 ? virtualizador.getTotalSize() - itensVirtuais[itensVirtuais.length - 1].end : 0;
    const quantidadeDeColunas = colunas.length + (selecionavel ? 1 : 0) + (temAcoes ? 1 : 0);
    const principal = colunas.find((c) => c.definicao.principal) ?? colunas[0];

    return (
        <div className="overflow-hidden rounded-card border border-line bg-surface">
            <BarraDeFerramentas definicao={definicao} grade={grade} filtroAberto={filtroAberto} setFiltroAberto={setFiltroAberto} />

            {grade.selecao.size > 0 && (
                <div className="flex flex-wrap items-center gap-3 border-b border-line bg-subtle px-3 py-2" role="region" aria-label="Ações em massa">
                    <span className="text-body-strong" aria-live="polite">
                        {grade.selecao.size} {grade.selecao.size === 1 ? 'selecionado' : 'selecionados'}
                    </span>
                    {!todasMarcadas && linhas.length > 0 && (
                        <button type="button" className="cursor-pointer text-label text-accent hover:underline" onClick={() => grade.selecionarLinhas(linhas, true)}>
                            Selecionar os {linhas.length} desta página
                        </button>
                    )}
                    <button type="button" className="cursor-pointer text-label text-ink-muted hover:underline" onClick={grade.limparSelecao}>Limpar seleção</button>
                    <div className="ml-auto flex flex-wrap gap-2">
                        {definicao.acoesEmMassa.map((acao) => (
                            <button key={acao.id} type="button" className={cn('ds-botao h-8 px-3', acao.perigo ? 'ds-botao-perigo-fantasma' : 'ds-botao-secundario')}
                                    onClick={() => executarAcaoEmMassa(acao, definicao, colunasVisiveis, [...grade.selecao.values()], () => { grade.limparSelecao(); grade.recarregar(); })}>
                                <Icone nome={acao.icone} />{acao.rotulo}
                            </button>
                        ))}
                    </div>
                </div>
            )}

            <div ref={rolagem} className="relative max-h-[calc(100dvh-16rem)] min-h-64 overflow-auto" aria-busy={grade.carregando}>
                {grade.carregando && <div className="sticky top-0 left-0 z-40 h-0.5 w-full animate-pulse bg-accent" role="progressbar" aria-label="Carregando" />}
                {grade.erro && (
                    <p className="m-3 rounded-botao bg-danger-subtle px-3 py-2 text-body text-danger" role="alert">
                        {grade.erro} <button type="button" className="ml-2 cursor-pointer underline" onClick={grade.recarregar}>Tentar de novo</button>
                    </p>
                )}

                {celular ? (
                    <ListaDeCartoes
                        definicao={definicao} grade={grade} colunas={colunas} principal={principal} selecionavel={selecionavel}
                        virtualizador={virtualizador} aoTeclar={aoTeclarNaLinha} aoClicar={aoClicarNaLinha} ativa={ativa} setAtiva={setAtiva}
                    />
                ) : (
                    <table className="grade-tabela" style={{ width: larguraTotal, minWidth: '100%' }}
                           role="grid" aria-rowcount={grade.dados.total + 1} aria-colcount={quantidadeDeColunas} aria-multiselectable={selecionavel || undefined}>
                        <colgroup>
                            {selecionavel && <col style={{ width: LARGURA_DA_SELECAO }} />}
                            {colunas.map((c) => <col key={c.estado.id} style={{ width: c.estado.largura }} />)}
                            {temAcoes && <col style={{ width: LARGURA_DAS_ACOES }} />}
                        </colgroup>
                        <thead>
                            <tr aria-rowindex={1}>
                                {selecionavel && (
                                    <th className="grade-fixa" style={{ left: 0 }} scope="col">
                                        <span className="grid h-8 place-items-center">
                                            <input type="checkbox" className="caixa-selecao" checked={todasMarcadas}
                                                   ref={(caixa) => { if (caixa) caixa.indeterminate = selecionadasNaPagina > 0 && !todasMarcadas; }}
                                                   onChange={(e) => grade.selecionarLinhas(linhas, e.target.checked)}
                                                   aria-label="Selecionar todas as linhas desta página" />
                                        </span>
                                    </th>
                                )}
                                {colunas.map((c) => (
                                    <TituloDaColuna key={c.estado.id} exibida={c} grade={grade} aoFiltrar={() => setFiltroAberto(c.definicao.id)} />
                                ))}
                                {temAcoes && <th scope="col"><span className="sr-only">Ações</span></th>}
                            </tr>
                        </thead>
                        <tbody>
                            {espacoAcima > 0 && <tr aria-hidden="true"><td colSpan={quantidadeDeColunas} style={{ height: espacoAcima, padding: 0, border: 0 }} /></tr>}
                            {itensVirtuais.map((item) => {
                                const linha = linhas[item.index];
                                const selecionada = grade.selecao.has(linha.id);

                                return (
                                    <tr key={linha.id}
                                        data-indice={item.index}
                                        data-clicavel={linha.abrir ? '' : undefined}
                                        aria-rowindex={(grade.dados.pagina - 1) * grade.dados.porPagina + item.index + 2}
                                        aria-selected={selecionavel ? selecionada : undefined}
                                        tabIndex={item.index === ativa ? 0 : -1}
                                        onFocus={() => setAtiva(item.index)}
                                        onKeyDown={(e) => aoTeclarNaLinha(e, item.index, linha)}
                                        onClick={(e) => aoClicarNaLinha(e, linha)}>
                                        {selecionavel && (
                                            <td className="grade-fixa" style={{ left: 0 }}>
                                                <span className="grid place-items-center">
                                                    <input type="checkbox" className="caixa-selecao" checked={selecionada} tabIndex={-1}
                                                           onChange={() => undefined}
                                                           onClick={(e) => selecionarIntervalo(item.index, linha, e.shiftKey)}
                                                           aria-label={`Selecionar linha ${item.index + 1}`} />
                                                </span>
                                            </td>
                                        )}
                                        {colunas.map((c) => (
                                            <td key={c.estado.id}
                                                className={cn(c.esquerda !== null && 'grade-fixa', c.ultimaFixa && 'grade-ultima-fixa', c.definicao.alinhamento === 'direita' && 'text-right')}
                                                style={c.esquerda !== null ? { left: c.esquerda } : undefined}>
                                                <Celula coluna={c.definicao} valor={linha.celulas[c.definicao.id]} />
                                            </td>
                                        ))}
                                        {temAcoes && (
                                            <td className="text-right">
                                                <MenuDaLinha acoes={linha.acoes} aoConcluir={grade.recarregar} />
                                            </td>
                                        )}
                                    </tr>
                                );
                            })}
                            {espacoAbaixo > 0 && <tr aria-hidden="true"><td colSpan={quantidadeDeColunas} style={{ height: espacoAbaixo, padding: 0, border: 0 }} /></tr>}
                        </tbody>
                    </table>
                )}

                {linhas.length === 0 && !grade.carregando && (
                    <div className="grid h-40 place-items-center px-4 text-center">
                        <div>
                            <p className="text-body text-ink-muted">{definicao.textos.vazio}</p>
                            {(Object.keys(grade.consulta.filtros).length > 0 || grade.consulta.busca) && (
                                <button type="button" className="mt-2 cursor-pointer text-label text-accent hover:underline" onClick={grade.limparFiltros}>Limpar filtros e busca</button>
                            )}
                        </div>
                    </div>
                )}
            </div>

            <Paginacao
                dados={grade.dados}
                opcoes={definicao.opcoesPorPagina}
                aoMudarPagina={(pagina) => grade.alterarConsulta({ pagina })}
                aoMudarPorPagina={(porPagina) => grade.alterarConsulta({ porPagina })}
            />
        </div>
    );
}

function TituloDaColuna({ exibida, grade, aoFiltrar }: { exibida: ColunaExibida; grade: EstadoDaGrade; aoFiltrar: () => void }) {
    const { definicao: coluna, estado } = exibida;
    const ordenada = grade.consulta.ordenar === coluna.id;
    const direcao = ordenada ? grade.consulta.direcao : null;
    const [arrastando, setArrastando] = useState(false);
    const filtrada = coluna.id in grade.consulta.filtros;

    const atualizar = (parcial: Partial<EstadoDaColuna>) =>
        grade.setColunas((atuais) => atuais.map((c) => (c.id === coluna.id ? { ...c, ...parcial } : c)));
    const definirLargura = (largura: number) => atualizar({ largura: Math.round(Math.max(LARGURA_MINIMA, Math.min(LARGURA_MAXIMA, largura))) });

    const ordenar = () => {
        if (!coluna.ordenavel) return;
        grade.alterarConsulta({ ordenar: coluna.id, direcao: direcao === 'asc' ? 'desc' : 'asc' });
    };

    const iniciarRedimensionamento = (evento: PointerEvent<HTMLSpanElement>) => {
        evento.preventDefault();
        evento.stopPropagation();
        const inicioX = evento.clientX;
        const larguraInicial = estado.largura;
        const alca = evento.currentTarget;
        alca.setPointerCapture(evento.pointerId);
        setArrastando(true);

        const mover = (e: globalThis.PointerEvent) => definirLargura(larguraInicial + e.clientX - inicioX);
        const soltar = () => {
            setArrastando(false);
            alca.removeEventListener('pointermove', mover);
            alca.removeEventListener('pointerup', soltar);
            alca.removeEventListener('pointercancel', soltar);
        };
        alca.addEventListener('pointermove', mover);
        alca.addEventListener('pointerup', soltar);
        alca.addEventListener('pointercancel', soltar);
    };

    const estilo: CSSProperties | undefined = exibida.esquerda !== null ? { left: exibida.esquerda } : undefined;

    return (
        <th scope="col" style={estilo}
            aria-sort={direcao === 'asc' ? 'ascending' : direcao === 'desc' ? 'descending' : coluna.ordenavel ? 'none' : undefined}
            // Sem "relative": todo th já é sticky (posiciona a alça de redimensionar). Um "relative" aqui
            // venceria o sticky: o cabeçalho deixaria de ficar no topo e o "left" das fixadas deslocaria o título.
            className={cn('group', exibida.esquerda !== null && 'grade-fixa', exibida.ultimaFixa && 'grade-ultima-fixa')}>
            <span className={cn('flex h-8 items-center gap-1 pr-1 pl-2', coluna.alinhamento === 'direita' && 'flex-row-reverse pr-2 pl-1')}>
                {coluna.ordenavel ? (
                    <button type="button" onClick={ordenar} className="flex min-w-0 cursor-pointer items-center gap-1 rounded-chip hover:text-ink" title={`Ordenar por ${coluna.rotulo.toLowerCase()}`}>
                        <span className="truncate">{coluna.rotulo}</span>
                        {direcao && <Icone nome={direcao === 'asc' ? 'ordem-crescente' : 'ordem-decrescente'} tamanho={12} className="shrink-0 text-ink" />}
                    </button>
                ) : (
                    <span className="truncate">{coluna.rotulo}</span>
                )}
                {filtrada && <Icone nome="filtro" tamanho={12} className="shrink-0 fill-current text-accent" />}
                {estado.fixa && <Icone nome="fixar" tamanho={12} className="shrink-0 text-ink-subtle" />}

                <DropdownMenu.Root>
                    <DropdownMenu.Trigger
                        className={cn('ml-auto grid size-6 shrink-0 cursor-pointer place-items-center rounded-chip opacity-0 group-hover:opacity-100 hover:bg-line focus-visible:opacity-100 data-[state=open]:opacity-100',
                            coluna.alinhamento === 'direita' && 'mr-auto ml-0')}
                        aria-label={`Opções da coluna ${coluna.rotulo}`}>
                        <Icone nome="seta-baixo" tamanho={14} />
                    </DropdownMenu.Trigger>
                    <DropdownMenu.Portal>
                        <DropdownMenu.Content align="start" sideOffset={4} className="grade-flutuante ds">
                            {coluna.ordenavel && (
                                <>
                                    <DropdownMenu.Item className="ds-item-menu" onSelect={() => grade.alterarConsulta({ ordenar: coluna.id, direcao: 'asc' })}>
                                        <Icone nome="ordem-crescente" className="text-ink-subtle" />Ordenar crescente
                                    </DropdownMenu.Item>
                                    <DropdownMenu.Item className="ds-item-menu" onSelect={() => grade.alterarConsulta({ ordenar: coluna.id, direcao: 'desc' })}>
                                        <Icone nome="ordem-decrescente" className="text-ink-subtle" />Ordenar decrescente
                                    </DropdownMenu.Item>
                                </>
                            )}
                            {coluna.filtravel && (
                                <DropdownMenu.Item className="ds-item-menu" onSelect={() => window.setTimeout(aoFiltrar)}>
                                    <Icone nome="filtro" className="text-ink-subtle" />Filtrar…
                                </DropdownMenu.Item>
                            )}
                            <DropdownMenu.Item className="ds-item-menu" onSelect={() => atualizar({ fixa: !estado.fixa })}>
                                <Icone nome={estado.fixa ? 'desafixar' : 'fixar'} className="text-ink-subtle" />{estado.fixa ? 'Desafixar' : 'Fixar à esquerda'}
                            </DropdownMenu.Item>
                            <DropdownMenu.Item className="ds-item-menu" onSelect={() => atualizar({ largura: coluna.largura })}>
                                <Icone nome="colunas" className="text-ink-subtle" />Largura padrão
                            </DropdownMenu.Item>
                            {coluna.ocultavel && (
                                <DropdownMenu.Item className="ds-item-menu" onSelect={() => atualizar({ visivel: false })}>
                                    <Icone nome="olho-fechado" className="text-ink-subtle" />Ocultar coluna
                                </DropdownMenu.Item>
                            )}
                        </DropdownMenu.Content>
                    </DropdownMenu.Portal>
                </DropdownMenu.Root>
            </span>

            {/* Arrastar ajusta a largura; com o foco, ← → ajustam de 16 em 16 px. Duplo clique volta ao padrão. */}
            <span
                role="separator"
                aria-orientation="vertical"
                aria-label={`Largura da coluna ${coluna.rotulo}`}
                aria-valuenow={estado.largura}
                aria-valuemin={LARGURA_MINIMA}
                aria-valuemax={LARGURA_MAXIMA}
                tabIndex={0}
                className="grade-alca"
                data-arrastando={arrastando ? '' : undefined}
                onPointerDown={iniciarRedimensionamento}
                onDoubleClick={() => atualizar({ largura: coluna.largura })}
                onKeyDown={(e) => {
                    if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
                        e.preventDefault();
                        definirLargura(estado.largura + (e.key === 'ArrowRight' ? 16 : -16));
                    }
                }}
            />
        </th>
    );
}

function MenuDaLinha({ acoes, aoConcluir }: { acoes: Acao[]; aoConcluir: () => void }) {
    const gatilho = useRef<HTMLButtonElement>(null);
    if (acoes.length === 0) {
        return null;
    }

    return (
        <DropdownMenu.Root>
            <DropdownMenu.Trigger ref={gatilho} className="ds-botao-icone size-6" aria-label="Ações da linha" onClick={(e) => e.stopPropagation()}>
                <Icone nome="mais-opcoes" />
            </DropdownMenu.Trigger>
            <DropdownMenu.Portal>
                <DropdownMenu.Content align="end" sideOffset={4} className="grade-flutuante ds">
                    {acoes.map((acao, indice) => (
                        <div key={acao.id}>
                            {acao.perigo && indice > 0 && <DropdownMenu.Separator className="my-1 h-px bg-line" />}
                            <DropdownMenu.Item className={cn('ds-item-menu', acao.perigo && 'ds-item-menu-perigo')}
                                               onSelect={() => void executarAcao(acao, aoConcluir, gatilho.current)}>
                                <Icone nome={acao.icone} className={acao.perigo ? undefined : 'text-ink-subtle'} />{acao.rotulo}
                            </DropdownMenu.Item>
                        </div>
                    ))}
                </DropdownMenu.Content>
            </DropdownMenu.Portal>
        </DropdownMenu.Root>
    );
}

/** Celular: cada linha vira um cartão (título da coluna principal, demais colunas como "rótulo: valor"). */
function ListaDeCartoes({ grade, colunas, principal, selecionavel, virtualizador, aoTeclar, aoClicar, ativa, setAtiva }: {
    definicao: Definicao;
    grade: EstadoDaGrade;
    colunas: ColunaExibida[];
    principal: ColunaExibida | undefined;
    selecionavel: boolean;
    virtualizador: ReturnType<typeof useVirtualizer<HTMLDivElement, Element>>;
    aoTeclar: (evento: KeyboardEvent<HTMLElement>, indice: number, linha: Linha) => void;
    aoClicar: (evento: MouseEvent<HTMLElement>, linha: Linha) => void;
    ativa: number;
    setAtiva: (indice: number) => void;
}) {
    const linhas = grade.dados.linhas;
    const demais = colunas.filter((c) => c !== principal);

    return (
        <ul role="listbox" aria-multiselectable={selecionavel || undefined} aria-label="Registros" className="relative" style={{ height: virtualizador.getTotalSize() }}>
            {virtualizador.getVirtualItems().map((item) => {
                const linha = linhas[item.index];
                const selecionada = grade.selecao.has(linha.id);

                return (
                    <li key={linha.id} ref={virtualizador.measureElement} data-index={item.index} data-indice={item.index}
                        role="option" aria-selected={selecionada}
                        tabIndex={item.index === ativa ? 0 : -1}
                        onFocus={() => setAtiva(item.index)}
                        onKeyDown={(e) => aoTeclar(e, item.index, linha)}
                        onClick={(e) => aoClicar(e, linha)}
                        className={cn('absolute inset-x-0 border-b border-line px-3 py-3 outline-none focus-visible:bg-subtle', selecionada && 'bg-subtle', linha.abrir && 'cursor-pointer')}
                        style={{ transform: `translateY(${item.start}px)` }}>
                        <div className="flex items-start gap-2">
                            {selecionavel && (
                                <input type="checkbox" className="caixa-selecao mt-0.5" checked={selecionada} onChange={() => grade.alternarSelecao(linha)}
                                       aria-label="Selecionar" />
                            )}
                            <div className="min-w-0 flex-1">
                                {principal && <Celula coluna={principal.definicao} valor={linha.celulas[principal.definicao.id]} />}
                                <dl className="mt-1.5 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-caption">
                                    {demais.map((c) => (
                                        <div key={c.estado.id} className="contents">
                                            <dt className="text-ink-subtle">{c.definicao.rotulo}</dt>
                                            <dd className="min-w-0 truncate text-ink"><Celula coluna={c.definicao} valor={linha.celulas[c.definicao.id]} /></dd>
                                        </div>
                                    ))}
                                </dl>
                            </div>
                            <MenuDaLinha acoes={linha.acoes} aoConcluir={grade.recarregar} />
                        </div>
                    </li>
                );
            })}
        </ul>
    );
}
