/**
 * Colunas: mostrar/ocultar, reordenar (arrastando ou com os botões ↑ ↓) e fixar à esquerda.
 */
import * as Popover from '@radix-ui/react-popover';
import { useState, type DragEvent } from 'react';
import { cn } from './cn';
import { Icone } from './Icone';
import type { Definicao, EstadoDaColuna } from './tipos';
import type { EstadoDaGrade } from './useGrade';

export function SeletorDeColunas({ definicao, grade }: { definicao: Definicao; grade: EstadoDaGrade }) {
    const porId = new Map(definicao.colunas.map((coluna) => [coluna.id, coluna]));
    const [arrastada, setArrastada] = useState<string | null>(null);
    const ocultas = grade.colunas.filter((coluna) => !coluna.visivel).length;

    const atualizar = (id: string, parcial: Partial<EstadoDaColuna>) =>
        grade.setColunas((atuais) => atuais.map((coluna) => (coluna.id === id ? { ...coluna, ...parcial } : coluna)));

    const mover = (de: number, para: number) => {
        if (para < 0 || para >= grade.colunas.length) {
            return;
        }
        grade.setColunas((atuais) => {
            const nova = [...atuais];
            const [coluna] = nova.splice(de, 1);
            nova.splice(para, 0, coluna);

            return nova;
        });
    };

    const aoSoltar = (evento: DragEvent, destino: number) => {
        evento.preventDefault();
        const origem = grade.colunas.findIndex((coluna) => coluna.id === arrastada);
        if (origem >= 0) {
            mover(origem, destino);
        }
        setArrastada(null);
    };

    return (
        <Popover.Root>
            <Popover.Trigger className="ds-botao ds-botao-secundario h-8 gap-1.5 px-3">
                <Icone nome="colunas" />Colunas
                {ocultas > 0 && <span className="ds-contador">{ocultas} ocultas</span>}
            </Popover.Trigger>
            <Popover.Portal>
                <Popover.Content align="end" sideOffset={4} className="grade-flutuante ds w-80 p-2" aria-label="Colunas da tabela">
                    <p className="px-1 pb-2 text-caption text-ink-subtle">Arraste ou use ↑ ↓ para reordenar. O alfinete fixa a coluna à esquerda.</p>
                    <ul className="max-h-80 overflow-y-auto">
                        {grade.colunas.map((estado, indice) => {
                            const coluna = porId.get(estado.id);
                            if (!coluna) {
                                return null;
                            }

                            return (
                                <li key={estado.id}
                                    draggable
                                    onDragStart={() => setArrastada(estado.id)}
                                    onDragEnd={() => setArrastada(null)}
                                    onDragOver={(evento) => evento.preventDefault()}
                                    onDrop={(evento) => aoSoltar(evento, indice)}
                                    className={cn('flex h-8 items-center gap-1 rounded-chip px-1 hover:bg-subtle', arrastada === estado.id && 'opacity-50')}>
                                    <Icone nome="arrastar" className="shrink-0 cursor-grab text-ink-subtle" />
                                    <label className="flex min-w-0 flex-1 cursor-pointer items-center gap-2 text-body">
                                        <input type="checkbox" className="caixa-selecao" checked={estado.visivel} disabled={!coluna.ocultavel}
                                               onChange={(e) => atualizar(estado.id, { visivel: e.target.checked })} />
                                        <span className="truncate">{coluna.rotulo}</span>
                                    </label>
                                    <button type="button" className="ds-botao-icone size-6" onClick={() => mover(indice, indice - 1)} disabled={indice === 0}
                                            aria-label={`Mover ${coluna.rotulo} para cima`} title="Mover para cima">
                                        <Icone nome="seta-cima" tamanho={14} />
                                    </button>
                                    <button type="button" className="ds-botao-icone size-6" onClick={() => mover(indice, indice + 1)} disabled={indice === grade.colunas.length - 1}
                                            aria-label={`Mover ${coluna.rotulo} para baixo`} title="Mover para baixo">
                                        <Icone nome="seta-baixo" tamanho={14} />
                                    </button>
                                    <button type="button" className={cn('ds-botao-icone size-6', estado.fixa && 'text-accent')} aria-pressed={estado.fixa}
                                            onClick={() => atualizar(estado.id, { fixa: !estado.fixa })}
                                            aria-label={`${estado.fixa ? 'Desafixar' : 'Fixar'} ${coluna.rotulo}`} title={estado.fixa ? 'Desafixar' : 'Fixar à esquerda'}>
                                        <Icone nome="fixar" tamanho={14} className={estado.fixa ? 'fill-current' : undefined} />
                                    </button>
                                </li>
                            );
                        })}
                    </ul>
                    <div className="mt-1 border-t border-line pt-1">
                        <button type="button" className="ds-item-menu text-ink-muted" onClick={grade.restaurarColunas}>
                            <Icone nome="reabrir" className="text-ink-subtle" />Restaurar colunas padrão
                        </button>
                    </div>
                </Popover.Content>
            </Popover.Portal>
        </Popover.Root>
    );
}
