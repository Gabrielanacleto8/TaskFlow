/**
 * Visões salvas: aplicar, salvar alterações, salvar como nova, renomear, definir como padrão e excluir.
 * Cada visão guarda colunas (ordem, larguras, fixação, visibilidade), filtros, busca e ordenação.
 */
import * as DropdownMenu from '@radix-ui/react-dropdown-menu';
import * as Popover from '@radix-ui/react-popover';
import { useRef, useState, type FormEvent } from 'react';
import { cn } from './cn';
import { Icone } from './Icone';
import { confirmar, notificar } from './ponte';
import type { Visao } from './tipos';
import type { EstadoDaGrade } from './useGrade';

type Formulario = { modo: 'nova' } | { modo: 'renomear'; visao: Visao } | null;

export function MenuDeVisoes({ grade }: { grade: EstadoDaGrade }) {
    const ativa = grade.visoes.find((visao) => visao.id === grade.visaoAtiva) ?? null;
    const [formulario, setFormulario] = useState<Formulario>(null);
    const ancora = useRef<HTMLButtonElement>(null);

    const executar = async (acao: () => Promise<void>) => {
        try {
            await acao();
        } catch (erro) {
            notificar((erro as Error).message, 'erro');
        }
    };

    return (
        <Popover.Root open={formulario !== null} onOpenChange={(aberto) => !aberto && setFormulario(null)}>
            <DropdownMenu.Root>
                <Popover.Anchor asChild>
                    <DropdownMenu.Trigger ref={ancora} className="ds-botao ds-botao-secundario h-8 gap-1.5 px-3" title="Visões salvas">
                        <Icone nome="visao" />
                        <span className="max-w-40 truncate">Visão: {ativa?.nome ?? 'Padrão'}</span>
                        {grade.alterada && <span className="size-1.5 rounded-full bg-accent" aria-label="(com alterações não salvas)" />}
                        <Icone nome="seta-baixo" tamanho={14} />
                    </DropdownMenu.Trigger>
                </Popover.Anchor>
                <DropdownMenu.Portal>
                    <DropdownMenu.Content align="end" sideOffset={4} className="grade-flutuante ds w-64">
                        <DropdownMenu.Label className="px-2 pt-1.5 pb-1 text-overline text-ink-subtle uppercase">Visões</DropdownMenu.Label>
                        <DropdownMenu.RadioGroup value={String(grade.visaoAtiva ?? '')}
                                                 onValueChange={(valor) => grade.aplicarVisao(grade.visoes.find((v) => String(v.id) === valor) ?? null)}>
                            <DropdownMenu.RadioItem value="" className="ds-item-menu">
                                <span className="w-4"><DropdownMenu.ItemIndicator><Icone nome="concluir" className="text-accent" /></DropdownMenu.ItemIndicator></span>
                                Padrão
                            </DropdownMenu.RadioItem>
                            {grade.visoes.map((visao) => (
                                <DropdownMenu.RadioItem key={visao.id} value={String(visao.id)} className="ds-item-menu">
                                    <span className="w-4"><DropdownMenu.ItemIndicator><Icone nome="concluir" className="text-accent" /></DropdownMenu.ItemIndicator></span>
                                    <span className="min-w-0 flex-1 truncate">{visao.nome}</span>
                                    {visao.padrao && <Icone nome="estrela" tamanho={14} className="fill-current text-todo" />}
                                </DropdownMenu.RadioItem>
                            ))}
                        </DropdownMenu.RadioGroup>

                        <DropdownMenu.Separator className="my-1 h-px bg-line" />
                        {ativa && (
                            <DropdownMenu.Item className="ds-item-menu" disabled={!grade.alterada}
                                               onSelect={() => executar(() => grade.atualizarVisao(ativa, { salvarEstado: true }))}>
                                <Icone nome="salvar" className="text-ink-subtle" />Salvar alterações em “{ativa.nome}”
                            </DropdownMenu.Item>
                        )}
                        <DropdownMenu.Item className="ds-item-menu" onSelect={() => window.setTimeout(() => setFormulario({ modo: 'nova' }))}>
                            <Icone nome="mais" className="text-ink-subtle" />Salvar como nova visão…
                        </DropdownMenu.Item>
                        {ativa && (
                            <>
                                <DropdownMenu.Item className="ds-item-menu" onSelect={() => window.setTimeout(() => setFormulario({ modo: 'renomear', visao: ativa }))}>
                                    <Icone nome="editar" className="text-ink-subtle" />Renomear…
                                </DropdownMenu.Item>
                                <DropdownMenu.Item className="ds-item-menu" onSelect={() => executar(() => grade.atualizarVisao(ativa, { padrao: !ativa.padrao }))}>
                                    <Icone nome="estrela" className="text-ink-subtle" />{ativa.padrao ? 'Deixar de abrir por padrão' : 'Abrir esta visão por padrão'}
                                </DropdownMenu.Item>
                                <DropdownMenu.Item className="ds-item-menu ds-item-menu-perigo"
                                                   onSelect={() => executar(async () => {
                                                       if (await confirmar(`Excluir a visão “${ativa.nome}”?`, 'Excluir visão')) {
                                                           await grade.excluirVisao(ativa);
                                                       }
                                                   })}>
                                    <Icone nome="lixeira" />Excluir visão
                                </DropdownMenu.Item>
                            </>
                        )}
                        {grade.alterada && (
                            <DropdownMenu.Item className="ds-item-menu text-ink-muted" onSelect={() => grade.aplicarVisao(ativa)}>
                                <Icone nome="reabrir" className="text-ink-subtle" />Descartar alterações
                            </DropdownMenu.Item>
                        )}
                    </DropdownMenu.Content>
                </DropdownMenu.Portal>
            </DropdownMenu.Root>

            <Popover.Portal>
                <Popover.Content align="end" sideOffset={4} className="grade-flutuante ds w-72 p-3"
                                 onCloseAutoFocus={(evento) => { evento.preventDefault(); ancora.current?.focus(); }}>
                    {formulario && (
                        <FormularioDeVisao
                            key={formulario.modo === 'renomear' ? formulario.visao.id : 'nova'}
                            nomeInicial={formulario.modo === 'renomear' ? formulario.visao.nome : ''}
                            nova={formulario.modo === 'nova'}
                            aoCancelar={() => setFormulario(null)}
                            aoSalvar={async (nome, padrao) => {
                                if (formulario.modo === 'nova') {
                                    await grade.salvarVisaoNova(nome, padrao);
                                } else {
                                    await grade.atualizarVisao(formulario.visao, { nome });
                                }
                                setFormulario(null);
                            }}
                        />
                    )}
                </Popover.Content>
            </Popover.Portal>
        </Popover.Root>
    );
}

function FormularioDeVisao({ nomeInicial, nova, aoSalvar, aoCancelar }: {
    nomeInicial: string;
    nova: boolean;
    aoSalvar: (nome: string, padrao: boolean) => Promise<void>;
    aoCancelar: () => void;
}) {
    const [nome, setNome] = useState(nomeInicial);
    const [padrao, setPadrao] = useState(false);
    const [erro, setErro] = useState<string | null>(null);
    const [enviando, setEnviando] = useState(false);

    const enviar = async (evento: FormEvent) => {
        evento.preventDefault();
        setEnviando(true);
        setErro(null);
        try {
            await aoSalvar(nome.trim(), padrao);
        } catch (falha) {
            const erros = (falha as { errosDeValidacao?: Record<string, string[]> }).errosDeValidacao;
            setErro(erros?.nome?.[0] ?? (falha as Error).message);
            setEnviando(false);
        }
    };

    return (
        <form onSubmit={enviar}>
            <label htmlFor="nome-da-visao" className="mb-1 block text-label text-ink-subtle">{nova ? 'Nome da nova visão' : 'Novo nome'}</label>
            <input id="nome-da-visao" autoFocus required maxLength={80} value={nome} onChange={(e) => setNome(e.target.value)}
                   aria-invalid={erro ? true : undefined} aria-describedby={erro ? 'erro-da-visao' : undefined}
                   className={cn('h-8 w-full rounded-botao border bg-surface px-2.5 text-body text-ink', erro ? 'border-danger' : 'border-line-strong')} />
            {erro && <p id="erro-da-visao" className="mt-1 text-caption text-danger">{erro}</p>}
            {nova && (
                <>
                    <p className="mt-2 text-caption text-ink-subtle">Guarda colunas, larguras, ordem, filtros, busca e ordenação atuais.</p>
                    <label className="mt-2 flex items-center gap-2 text-body">
                        <input type="checkbox" className="caixa-selecao" checked={padrao} onChange={(e) => setPadrao(e.target.checked)} />
                        Abrir esta visão por padrão
                    </label>
                </>
            )}
            <div className="mt-3 flex justify-end gap-2">
                <button type="button" className="ds-botao ds-botao-secundario h-8 px-3" onClick={aoCancelar}>Cancelar</button>
                <button type="submit" className="ds-botao ds-botao-primario h-8 px-3" disabled={enviando || nome.trim() === ''}>Salvar</button>
            </div>
        </form>
    );
}
