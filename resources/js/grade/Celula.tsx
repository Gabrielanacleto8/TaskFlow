/**
 * Exibição de cada tipo de célula. Os valores vêm prontos do servidor (app/Tabelas/Celula.php);
 * aqui só se escolhe a aparência. Nada é interpretado como HTML.
 */
import type { MouseEvent } from 'react';
import { cn } from './cn';
import { Icone } from './Icone';
import type { DefinicaoDeColuna, Tom } from './tipos';

interface Selo { texto: string; tom?: Tom; icone?: string | null }
interface Data { texto: string; iso?: string; tom?: Tom | null; observacao?: string | null }
interface Titulo { texto: string; subtitulo?: string | null; url?: string | null; icone?: string | null }
interface Link { texto: string; url: string }
interface Avatar { nome: string; subtitulo?: string | null }

const TONS_DO_SELO: Record<Tom, string> = {
    neutro: 'text-ink-muted',
    azul: 'text-doing',
    verde: 'text-done',
    ambar: 'text-todo',
    violeta: 'text-review',
    vermelho: 'text-danger',
};

const TONS_DO_TEXTO: Record<Tom, string> = { ...TONS_DO_SELO, neutro: 'text-ink-subtle' };

function ehObjeto<T>(valor: unknown): valor is T {
    return typeof valor === 'object' && valor !== null && !Array.isArray(valor);
}

export function iniciais(nome: string): string {
    const partes = nome.trim().split(/\s+/);

    return ((partes[0]?.[0] ?? '') + (partes.length > 1 ? partes[partes.length - 1][0] : '')).toUpperCase();
}

/** Links dentro de uma linha clicável não disparam a ação da linha. */
const pararPropagacao = (evento: MouseEvent) => evento.stopPropagation();

export function Celula({ coluna, valor }: { coluna: DefinicaoDeColuna; valor: unknown }) {
    if (valor === null || valor === undefined || valor === '') {
        return <span className="text-ink-subtle">—</span>;
    }

    switch (coluna.celula) {
        case 'titulo': {
            const titulo: Titulo = ehObjeto<Titulo>(valor) ? valor : { texto: String(valor) };

            return (
                <span className="flex min-w-0 items-center gap-2">
                    {titulo.icone && <Icone nome={titulo.icone} className={cn('shrink-0', titulo.icone === 'estrela' ? 'fill-current text-todo' : 'text-ink-subtle')} />}
                    <span className="min-w-0">
                        {titulo.url ? (
                            <a href={titulo.url} onClick={pararPropagacao} className="block truncate font-medium text-ink hover:underline">{titulo.texto}</a>
                        ) : (
                            <span className="block truncate font-medium text-ink">{titulo.texto}</span>
                        )}
                        {titulo.subtitulo && <span className="block truncate text-caption text-ink-subtle">{titulo.subtitulo}</span>}
                    </span>
                </span>
            );
        }

        case 'mono':
            return <span className="font-mono-ui text-id text-accent">{String(valor)}</span>;

        case 'numero':
            return <span className="tabular-nums">{String(valor)}</span>;

        case 'data': {
            const data: Data = ehObjeto<Data>(valor) ? valor : { texto: String(valor) };

            return (
                <span className={cn('tabular-nums', data.tom ? cn('font-medium', TONS_DO_TEXTO[data.tom]) : 'text-ink-muted')} title={data.observacao ?? undefined}>
                    {data.texto}
                    {data.observacao && <span className="ml-1 text-caption">· {data.observacao}</span>}
                </span>
            );
        }

        case 'selo': {
            const selo: Selo = ehObjeto<Selo>(valor) ? valor : { texto: String(valor) };

            return (
                <span className={cn('inline-flex h-5 max-w-full items-center gap-1 rounded-chip border border-current/25 px-1.5 text-label whitespace-nowrap', TONS_DO_SELO[selo.tom ?? 'neutro'])}>
                    {selo.icone && <Icone nome={selo.icone} tamanho={12} className="shrink-0" />}
                    <span className="truncate">{selo.texto}</span>
                </span>
            );
        }

        case 'situacao': {
            const ativo = valor === true || valor === 1 || valor === '1';

            return (
                <span className={cn('inline-flex h-5 items-center gap-1.5 rounded-chip border border-current/25 px-1.5 text-label', ativo ? 'text-done' : 'text-ink-muted')}>
                    <span className={cn('size-1.5 rounded-full', ativo ? 'bg-done' : 'bg-ink-subtle')} aria-hidden="true" />
                    {ativo ? 'Ativo' : 'Inativo'}
                </span>
            );
        }

        case 'avatar': {
            if (!ehObjeto<Avatar>(valor)) {
                return <span className="text-ink-subtle">{String(valor)}</span>;
            }

            return (
                <span className="flex min-w-0 items-center gap-1.5">
                    <span className="grid size-5 shrink-0 place-items-center rounded-full bg-subtle text-overline text-ink-muted ring-1 ring-line" aria-hidden="true">
                        {iniciais(valor.nome)}
                    </span>
                    <span className="truncate">{valor.nome}</span>
                </span>
            );
        }

        case 'link': {
            const link: Link | null = ehObjeto<Link>(valor) ? valor : null;
            if (!link) {
                return <span>{String(valor)}</span>;
            }

            return <a href={link.url} onClick={pararPropagacao} className="text-accent tabular-nums hover:underline">{link.texto}</a>;
        }

        case 'etiquetas': {
            const etiquetas = Array.isArray(valor) ? (valor as string[]) : [];
            if (etiquetas.length === 0) {
                return <span className="text-ink-subtle">—</span>;
            }

            return (
                <span className="flex min-w-0 gap-1 overflow-hidden">
                    {etiquetas.slice(0, 3).map((etiqueta) => (
                        <span key={etiqueta} className="rounded-chip bg-subtle px-1.5 text-label whitespace-nowrap text-ink-muted">#{etiqueta}</span>
                    ))}
                    {etiquetas.length > 3 && <span className="text-label text-ink-subtle">+{etiquetas.length - 3}</span>}
                </span>
            );
        }

        default:
            return <span className="block truncate">{String(valor)}</span>;
    }
}

/** Texto simples da célula (exportação CSV e leitores de tela). */
export function textoDaCelula(coluna: DefinicaoDeColuna, valor: unknown): string {
    if (valor === null || valor === undefined) {
        return '';
    }
    if (coluna.celula === 'situacao') {
        return valor === true || valor === 1 || valor === '1' ? 'Ativo' : 'Inativo';
    }
    if (Array.isArray(valor)) {
        return valor.join(', ');
    }
    if (ehObjeto<Record<string, unknown>>(valor)) {
        const texto = valor.texto ?? valor.nome ?? '';
        const observacao = valor.observacao ? ` (${String(valor.observacao)})` : '';

        return String(texto) + observacao;
    }

    return String(valor);
}
