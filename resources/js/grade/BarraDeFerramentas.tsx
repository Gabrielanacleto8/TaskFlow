/**
 * Barra de ferramentas: busca ("/"), filtros por tipo (botões na barra e "+ Filtro"),
 * "Limpar", visões salvas e escolha das colunas.
 */
import * as DropdownMenu from '@radix-ui/react-dropdown-menu';
import * as Popover from '@radix-ui/react-popover';
import { useState } from 'react';
import { cn } from './cn';
import { EditorDeFiltro, textoDoFiltro } from './filtros';
import { Icone } from './Icone';
import { MenuDeVisoes } from './MenuDeVisoes';
import { SeletorDeColunas } from './SeletorDeColunas';
import type { Definicao, DefinicaoDeColuna } from './tipos';
import type { EstadoDaGrade } from './useGrade';

interface Props {
    definicao: Definicao;
    grade: EstadoDaGrade;
    filtroAberto: string | null;
    setFiltroAberto: (coluna: string | null) => void;
}

export function BarraDeFerramentas({ definicao, grade, filtroAberto, setFiltroAberto }: Props) {
    const { consulta } = grade;
    const filtraveis = definicao.colunas.filter((coluna) => coluna.filtravel);
    // Na barra: os filtros principais, os ativos e o que acabou de ser escolhido em "+ Filtro".
    const naBarra = filtraveis.filter((coluna) => coluna.filtroNaBarra || coluna.id in consulta.filtros || coluna.id === filtroAberto);
    const noMenu = filtraveis.filter((coluna) => !naBarra.includes(coluna));
    const haFiltro = Object.keys(consulta.filtros).length > 0 || consulta.busca !== '';

    return (
        <div className="flex flex-wrap items-center gap-2 border-b border-line p-3">
            {definicao.textos.busca !== null && (
                <div role="search" className="relative w-80 max-w-full">
                    <Icone nome="pesquisar" className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-ink-subtle" />
                    <input
                        type="search"
                        value={grade.buscaDigitada}
                        onChange={(evento) => grade.setBuscaDigitada(evento.target.value)}
                        maxLength={100}
                        autoComplete="off"
                        placeholder={definicao.textos.busca}
                        aria-label={definicao.textos.busca}
                        aria-keyshortcuts="/"
                        data-atalho-busca
                        className="h-8 w-full rounded-botao border border-line-strong bg-surface pr-9 pl-9 text-body text-ink shadow-botao placeholder:text-ink-subtle"
                    />
                    <kbd className="ds-tecla pointer-events-none absolute top-1/2 right-2 -translate-y-1/2" aria-hidden="true">/</kbd>
                </div>
            )}

            {naBarra.map((coluna) => (
                <BotaoDeFiltro key={coluna.id} coluna={coluna} grade={grade} aberto={filtroAberto === coluna.id}
                               aoAbrir={(aberto) => setFiltroAberto(aberto ? coluna.id : null)} />
            ))}

            {noMenu.length > 0 && (
                <DropdownMenu.Root>
                    <DropdownMenu.Trigger className="ds-botao-fantasma">
                        <Icone nome="mais" />Filtro
                    </DropdownMenu.Trigger>
                    <DropdownMenu.Portal>
                        <DropdownMenu.Content align="start" sideOffset={4} className="grade-flutuante ds">
                            {noMenu.map((coluna) => (
                                <DropdownMenu.Item key={coluna.id} className="ds-item-menu" onSelect={() => window.setTimeout(() => setFiltroAberto(coluna.id))}>
                                    {coluna.rotulo}
                                </DropdownMenu.Item>
                            ))}
                        </DropdownMenu.Content>
                    </DropdownMenu.Portal>
                </DropdownMenu.Root>
            )}

            {haFiltro && (
                <button type="button" className="ds-botao-fantasma" onClick={grade.limparFiltros}>Limpar</button>
            )}

            <div className="ml-auto flex items-center gap-2">
                <MenuDeVisoes grade={grade} />
                <SeletorDeColunas definicao={definicao} grade={grade} />
            </div>
        </div>
    );
}

function BotaoDeFiltro({ coluna, grade, aberto, aoAbrir }: { coluna: DefinicaoDeColuna; grade: EstadoDaGrade; aberto: boolean; aoAbrir: (aberto: boolean) => void }) {
    const valor = grade.consulta.filtros[coluna.id];
    const texto = valor !== undefined ? textoDoFiltro(coluna, valor) : null;
    const [chave, setChave] = useState(0);

    return (
        <Popover.Root open={aberto} onOpenChange={(aberto) => { aoAbrir(aberto); setChave((c) => c + 1); }}>
            <span className={cn('inline-flex items-center', texto && !coluna.filtroNaBarra && 'ds-chip-filtro-ativo h-8')}>
                <Popover.Trigger
                    className={cn(texto && !coluna.filtroNaBarra ? 'h-full max-w-72 cursor-pointer truncate pr-1 pl-3' : 'ds-botao-filtro')}
                    data-filtro-ativo={texto ? '' : undefined}
                    title={texto ?? `Filtrar por ${coluna.rotulo.toLowerCase()}`}
                >
                    {coluna.filtroNaBarra && <Icone nome={coluna.icone ?? 'filtro'} />}
                    <span className="truncate">{texto ?? coluna.rotulo}</span>
                    {coluna.filtroNaBarra && <Icone nome="seta-baixo" tamanho={14} />}
                </Popover.Trigger>
                {texto && !coluna.filtroNaBarra && (
                    <button type="button" className="grid h-full cursor-pointer place-items-center pr-2.5 pl-1 hover:opacity-80"
                            aria-label={`Remover filtro ${texto}`} title="Remover filtro" onClick={() => grade.definirFiltro(coluna.id, undefined)}>
                        <Icone nome="fechar" tamanho={12} />
                    </button>
                )}
            </span>
            <Popover.Portal>
                <Popover.Content align="start" sideOffset={4} className="grade-flutuante ds p-2" aria-label={`Filtro: ${coluna.rotulo}`}>
                    <EditorDeFiltro
                        key={chave}
                        coluna={coluna}
                        valor={valor}
                        aoAlterar={(novo) => {
                            grade.definirFiltro(coluna.id, novo);
                            // Listas e "sim/não" continuam abertos para marcar mais de uma opção.
                            if (coluna.tipo !== 'lista') {
                                aoAbrir(false);
                            }
                        }}
                    />
                </Popover.Content>
            </Popover.Portal>
        </Popover.Root>
    );
}
