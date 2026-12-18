/**
 * Filtros por tipo de coluna: texto, número, data, lista e booleano.
 * Cada editor devolve o valor normalizado (ou undefined para remover o filtro).
 */
import { useMemo, useState, type FormEvent } from 'react';
import { cn } from './cn';
import { Icone } from './Icone';
import type { DefinicaoDeColuna, Intervalo, Periodo, ValorDeFiltro } from './tipos';

const formatarData = (iso: string) => iso.split('-').reverse().join('/');

/** Texto do filtro ativo, ex.: "Status: Publicado, Rascunho". */
export function textoDoFiltro(coluna: DefinicaoDeColuna, valor: ValorDeFiltro): string {
    let descricao = '';

    if (Array.isArray(valor)) {
        const rotulos = valor.map((item) => coluna.opcoes.find((opcao) => opcao.valor === item)?.rotulo ?? item);
        descricao = rotulos.length > 2 ? `${rotulos.slice(0, 2).join(', ')} +${rotulos.length - 2}` : rotulos.join(', ');
    } else if (typeof valor === 'boolean') {
        descricao = coluna.celula === 'situacao' ? (valor ? 'Ativos' : 'Inativos') : valor ? 'Sim' : 'Não';
    } else if (typeof valor === 'string') {
        descricao = `contém "${valor}"`;
    } else if (coluna.tipo === 'data') {
        const { de, ate } = valor as Periodo;
        descricao = de && ate ? `${formatarData(de)} a ${formatarData(ate)}` : de ? `desde ${formatarData(de)}` : `até ${formatarData(ate ?? '')}`;
    } else {
        const { min, max } = valor as Intervalo;
        descricao = min !== undefined && max !== undefined ? `${min} a ${max}` : min !== undefined ? `≥ ${min}` : `≤ ${max}`;
    }

    return `${coluna.rotulo}: ${descricao}`;
}

interface PropsDoEditor {
    coluna: DefinicaoDeColuna;
    valor: ValorDeFiltro | undefined;
    aoAlterar: (valor: ValorDeFiltro | undefined) => void;
}

const classeDoCampo = 'h-8 w-full rounded-botao border border-line-strong bg-surface px-2.5 text-body text-ink placeholder:text-ink-subtle';

export function EditorDeFiltro({ coluna, valor, aoAlterar }: PropsDoEditor) {
    switch (coluna.tipo) {
        case 'lista':
            return <FiltroDeLista coluna={coluna} valor={Array.isArray(valor) ? valor : []} aoAlterar={aoAlterar} />;
        case 'booleano':
            return <FiltroBooleano coluna={coluna} valor={typeof valor === 'boolean' ? valor : undefined} aoAlterar={aoAlterar} />;
        case 'data':
            return <FiltroDePeriodo valor={(valor as Periodo | undefined) ?? {}} aoAlterar={aoAlterar} />;
        case 'numero':
            return <FiltroDeIntervalo valor={(valor as Intervalo | undefined) ?? {}} aoAlterar={aoAlterar} />;
        default:
            return <FiltroDeTexto coluna={coluna} valor={typeof valor === 'string' ? valor : ''} aoAlterar={aoAlterar} />;
    }
}

function FiltroDeLista({ coluna, valor, aoAlterar }: { coluna: DefinicaoDeColuna; valor: string[]; aoAlterar: PropsDoEditor['aoAlterar'] }) {
    const [termo, setTermo] = useState('');
    const visiveis = useMemo(() => {
        const busca = termo.trim().toLocaleLowerCase('pt-BR');

        return busca ? coluna.opcoes.filter((opcao) => opcao.rotulo.toLocaleLowerCase('pt-BR').includes(busca)) : coluna.opcoes;
    }, [coluna.opcoes, termo]);

    const alternar = (item: string) => {
        const novo = valor.includes(item) ? valor.filter((v) => v !== item) : [...valor, item];
        aoAlterar(novo.length > 0 ? novo : undefined);
    };

    return (
        <div className="w-64">
            {coluna.opcoes.length > 8 && (
                <div className="relative mb-1">
                    <Icone nome="pesquisar" className="pointer-events-none absolute top-1/2 left-2.5 -translate-y-1/2 text-ink-subtle" />
                    <input autoFocus value={termo} onChange={(e) => setTermo(e.target.value)} placeholder={`Buscar ${coluna.rotulo.toLowerCase()}`}
                           aria-label={`Buscar opções de ${coluna.rotulo}`} className={cn(classeDoCampo, 'pl-8')} />
                </div>
            )}
            <div role="group" aria-label={coluna.rotulo} className="max-h-64 overflow-y-auto">
                {visiveis.map((opcao) => {
                    const marcado = valor.includes(opcao.valor);

                    return (
                        <label key={opcao.valor} className="flex h-8 cursor-pointer items-center gap-2 rounded-chip px-2 text-body hover:bg-subtle">
                            <input type="checkbox" className="caixa-selecao" checked={marcado} onChange={() => alternar(opcao.valor)} />
                            <span className="truncate">{opcao.rotulo}</span>
                        </label>
                    );
                })}
                {visiveis.length === 0 && <p className="px-2 py-3 text-body text-ink-subtle">Nenhuma opção.</p>}
            </div>
            {valor.length > 0 && (
                <div className="mt-1 border-t border-line pt-1">
                    <button type="button" className="ds-item-menu text-ink-muted" onClick={() => aoAlterar(undefined)}>Limpar seleção ({valor.length})</button>
                </div>
            )}
        </div>
    );
}

function FiltroBooleano({ coluna, valor, aoAlterar }: { coluna: DefinicaoDeColuna; valor: boolean | undefined; aoAlterar: PropsDoEditor['aoAlterar'] }) {
    const rotulos = coluna.celula === 'situacao' ? ['Todos', 'Ativos', 'Inativos'] : ['Todos', 'Sim', 'Não'];
    const opcoes: Array<[string, boolean | undefined]> = [[rotulos[0], undefined], [rotulos[1], true], [rotulos[2], false]];

    return (
        <div role="radiogroup" aria-label={coluna.rotulo} className="w-48">
            {opcoes.map(([rotulo, opcao]) => (
                <label key={rotulo} className="flex h-8 cursor-pointer items-center gap-2 rounded-chip px-2 text-body hover:bg-subtle">
                    <input type="radio" name={`filtro-${coluna.id}`} checked={valor === opcao} onChange={() => aoAlterar(opcao)} />
                    {rotulo}
                </label>
            ))}
        </div>
    );
}

function Rodape({ aoLimpar }: { aoLimpar: () => void }) {
    return (
        <div className="mt-2 flex justify-end gap-2">
            <button type="button" className="ds-botao ds-botao-secundario h-8 px-3" onClick={aoLimpar}>Limpar</button>
            <button type="submit" className="ds-botao ds-botao-primario h-8 px-3">Aplicar</button>
        </div>
    );
}

function FiltroDeTexto({ coluna, valor, aoAlterar }: { coluna: DefinicaoDeColuna; valor: string; aoAlterar: PropsDoEditor['aoAlterar'] }) {
    const [texto, setTexto] = useState(valor);
    const enviar = (evento: FormEvent) => {
        evento.preventDefault();
        aoAlterar(texto.trim() || undefined);
    };

    return (
        <form onSubmit={enviar} className="w-64">
            <label className="mb-1 block text-label text-ink-subtle" htmlFor={`filtro-texto-${coluna.id}`}>{coluna.rotulo} contém</label>
            <input id={`filtro-texto-${coluna.id}`} autoFocus value={texto} maxLength={100} onChange={(e) => setTexto(e.target.value)} className={classeDoCampo} />
            <Rodape aoLimpar={() => aoAlterar(undefined)} />
        </form>
    );
}

function FiltroDePeriodo({ valor, aoAlterar }: { valor: Periodo; aoAlterar: PropsDoEditor['aoAlterar'] }) {
    const [de, setDe] = useState(valor.de ?? '');
    const [ate, setAte] = useState(valor.ate ?? '');
    const enviar = (evento: FormEvent) => {
        evento.preventDefault();
        aoAlterar(de || ate ? { ...(de && { de }), ...(ate && { ate }) } : undefined);
    };
    const atalho = (dias: number) => {
        const hoje = new Date();
        const inicio = new Date(hoje);
        inicio.setDate(hoje.getDate() - dias);
        const iso = (data: Date) => `${data.getFullYear()}-${String(data.getMonth() + 1).padStart(2, '0')}-${String(data.getDate()).padStart(2, '0')}`;
        aoAlterar({ de: iso(inicio), ate: iso(hoje) });
    };

    return (
        <form onSubmit={enviar} className="w-72">
            <div className="mb-2 flex flex-wrap gap-1">
                {[['Hoje', 0], ['7 dias', 7], ['30 dias', 30], ['90 dias', 90]].map(([rotulo, dias]) => (
                    <button key={rotulo} type="button" className="ds-chip cursor-pointer hover:bg-subtle" onClick={() => atalho(Number(dias))}>{rotulo}</button>
                ))}
            </div>
            <div className="grid grid-cols-2 gap-2">
                <label className="text-label text-ink-subtle">De
                    <input type="date" value={de} max={ate || undefined} onChange={(e) => setDe(e.target.value)} className={cn(classeDoCampo, 'mt-1')} />
                </label>
                <label className="text-label text-ink-subtle">Até
                    <input type="date" value={ate} min={de || undefined} onChange={(e) => setAte(e.target.value)} className={cn(classeDoCampo, 'mt-1')} />
                </label>
            </div>
            <Rodape aoLimpar={() => aoAlterar(undefined)} />
        </form>
    );
}

function FiltroDeIntervalo({ valor, aoAlterar }: { valor: Intervalo; aoAlterar: PropsDoEditor['aoAlterar'] }) {
    const [min, setMin] = useState(valor.min?.toString() ?? '');
    const [max, setMax] = useState(valor.max?.toString() ?? '');
    const enviar = (evento: FormEvent) => {
        evento.preventDefault();
        const intervalo: Intervalo = {};
        if (min !== '' && !Number.isNaN(Number(min))) intervalo.min = Number(min);
        if (max !== '' && !Number.isNaN(Number(max))) intervalo.max = Number(max);
        aoAlterar(Object.keys(intervalo).length > 0 ? intervalo : undefined);
    };

    return (
        <form onSubmit={enviar} className="w-60">
            <div className="grid grid-cols-2 gap-2">
                <label className="text-label text-ink-subtle">Mínimo
                    <input type="number" inputMode="decimal" value={min} onChange={(e) => setMin(e.target.value)} className={cn(classeDoCampo, 'mt-1')} />
                </label>
                <label className="text-label text-ink-subtle">Máximo
                    <input type="number" inputMode="decimal" value={max} onChange={(e) => setMax(e.target.value)} className={cn(classeDoCampo, 'mt-1')} />
                </label>
            </div>
            <Rodape aoLimpar={() => aoAlterar(undefined)} />
        </form>
    );
}
