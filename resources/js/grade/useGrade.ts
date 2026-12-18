/**
 * Estado da tabela de dados: consulta (busca, filtros, ordenação, página), linhas carregadas,
 * layout das colunas (ordem, visibilidade, largura, fixação), seleção e visões salvas.
 *
 * - A consulta fica espelhada na URL (dá para recarregar e compartilhar o link).
 * - O layout das colunas fica no navegador enquanto não é salvo numa visão (que vai para o banco).
 */
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { enviarRequisicao, notificar } from './ponte';
import type { Dados, Definicao, DefinicaoDeColuna, EstadoDaColuna, EstadoDaConsulta, EstadoDaVisao, Linha, ValorDeFiltro, Visao } from './tipos';
import { juntarUrl, parametrosDeContexto, parametrosDoEstado } from './url';

const ATRASO_DA_BUSCA_MS = 300;

function colunasPadrao(definicoes: DefinicaoDeColuna[]): EstadoDaColuna[] {
    return definicoes.map(({ id, visivel, largura, fixa }) => ({ id, visivel, largura, fixa }));
}

/** Junta um layout salvo com as definições atuais (colunas novas entram no fim; as removidas somem). */
function mesclarColunas(definicoes: DefinicaoDeColuna[], salvas: EstadoDaColuna[] | null | undefined): EstadoDaColuna[] {
    if (!salvas?.length) {
        return colunasPadrao(definicoes);
    }

    const porId = new Map(definicoes.map((definicao) => [definicao.id, definicao]));
    const resultado = salvas
        .filter((coluna) => porId.has(coluna.id))
        .map((coluna) => {
            const definicao = porId.get(coluna.id)!;

            return { ...coluna, visivel: definicao.ocultavel ? coluna.visivel : true };
        });
    const presentes = new Set(resultado.map((coluna) => coluna.id));
    definicoes.filter((definicao) => !presentes.has(definicao.id)).forEach((definicao) => {
        resultado.push({ id: definicao.id, visivel: definicao.visivel, largura: definicao.largura, fixa: definicao.fixa });
    });

    return resultado;
}

function lerLayoutLocal(chave: string): EstadoDaColuna[] | null {
    try {
        const salvo = window.localStorage.getItem(`taskflow:grade:${chave}:colunas`);

        return salvo ? (JSON.parse(salvo) as EstadoDaColuna[]) : null;
    } catch {
        return null;
    }
}

function normalizarParaComparar(estado: EstadoDaVisao): string {
    const filtros = Object.keys(estado.filtros).sort().reduce<Record<string, ValorDeFiltro>>((acumulado, chave) => {
        acumulado[chave] = estado.filtros[chave];

        return acumulado;
    }, {});

    return JSON.stringify({ ...estado, filtros });
}

export function useGrade(definicao: Definicao) {
    const padraoDaConsulta = useMemo(() => ({
        ordenar: definicao.ordenacaoPadrao.coluna,
        direcao: definicao.ordenacaoPadrao.direcao,
        porPagina: definicao.porPaginaPadrao,
    }), [definicao]);

    const [visoes, setVisoes] = useState<Visao[]>(definicao.visoes);
    const [visaoAtiva, setVisaoAtiva] = useState<number | null>(definicao.visaoAtiva);
    const visaoInicial = definicao.visoes.find((visao) => visao.id === definicao.visaoAtiva);

    const [consulta, setConsulta] = useState<EstadoDaConsulta>(definicao.estado);
    const [buscaDigitada, setBuscaDigitada] = useState(definicao.estado.busca);
    const [dados, setDados] = useState<Dados>(definicao.dados);
    const [carregando, setCarregando] = useState(false);
    const [erro, setErro] = useState<string | null>(null);
    const [colunas, setColunas] = useState<EstadoDaColuna[]>(() => mesclarColunas(
        definicao.colunas,
        visaoInicial?.estado.colunas ?? lerLayoutLocal(definicao.chave),
    ));
    const [selecao, setSelecao] = useState<Map<Linha['id'], Linha>>(new Map());
    const [versao, setVersao] = useState(0);

    const primeiraCarga = useRef(true);
    const contexto = useMemo(() => parametrosDeContexto(definicao.urlDados), [definicao.urlDados]);

    // Carrega as linhas quando a consulta muda (a primeira página já veio com a tela).
    useEffect(() => {
        if (primeiraCarga.current) {
            primeiraCarga.current = false;

            return;
        }

        const controle = new AbortController();
        const url = juntarUrl(definicao.urlDados, parametrosDoEstado(consulta, padraoDaConsulta));
        setCarregando(true);
        setErro(null);

        fetch(url, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            signal: controle.signal,
        })
            .then(async (resposta) => {
                if (resposta.status === 401 || resposta.status === 419) {
                    window.location.reload();
                }
                if (!resposta.ok) {
                    throw new Error(resposta.status === 429 ? 'Muitas consultas seguidas. Aguarde um instante.' : 'Não foi possível carregar a tabela.');
                }

                return resposta.json() as Promise<Dados>;
            })
            .then((novos) => {
                setDados(novos);
                // Página além da última (ex.: depois de excluir): volta para a última que existe.
                if (novos.pagina !== consulta.pagina) {
                    setConsulta((atual) => ({ ...atual, pagina: novos.pagina }));
                }
            })
            .catch((falha: Error) => {
                if (falha.name !== 'AbortError') {
                    setErro(falha.message);
                }
            })
            .finally(() => {
                if (!controle.signal.aborted) {
                    setCarregando(false);
                }
            });

        return () => controle.abort();
    }, [consulta, versao, definicao.urlDados, padraoDaConsulta]);

    // Espelha a consulta na URL da página (mantendo os parâmetros fixos, como a aba).
    useEffect(() => {
        const parametros = new URLSearchParams(contexto);
        parametrosDoEstado(consulta, padraoDaConsulta).forEach((valor, chave) => parametros.append(chave, valor));
        const busca = parametros.toString();
        window.history.replaceState(window.history.state, '', window.location.pathname + (busca ? `?${busca}` : ''));
    }, [consulta, contexto, padraoDaConsulta]);

    // Busca digitada: aplica depois de uma pausa.
    useEffect(() => {
        if (buscaDigitada === consulta.busca) {
            return undefined;
        }
        const temporizador = window.setTimeout(() => setConsulta((atual) => ({ ...atual, busca: buscaDigitada, pagina: 1 })), ATRASO_DA_BUSCA_MS);

        return () => window.clearTimeout(temporizador);
    }, [buscaDigitada, consulta.busca]);

    // Layout das colunas lembrado neste navegador.
    useEffect(() => {
        try {
            window.localStorage.setItem(`taskflow:grade:${definicao.chave}:colunas`, JSON.stringify(colunas));
        } catch {
            // Armazenamento indisponível (modo privado): o layout vale só nesta visita.
        }
    }, [colunas, definicao.chave]);

    const alterarConsulta = useCallback((parcial: Partial<EstadoDaConsulta>) => {
        setConsulta((atual) => ({ ...atual, pagina: 1, ...parcial }));
    }, []);

    const definirFiltro = useCallback((coluna: string, valor: ValorDeFiltro | undefined) => {
        setConsulta((atual) => {
            const filtros = { ...atual.filtros };
            if (valor === undefined) {
                delete filtros[coluna];
            } else {
                filtros[coluna] = valor;
            }

            return { ...atual, filtros, pagina: 1 };
        });
        setSelecao(new Map());
    }, []);

    const limparFiltros = useCallback(() => {
        setBuscaDigitada('');
        setConsulta((atual) => ({ ...atual, filtros: {}, busca: '', pagina: 1 }));
        setSelecao(new Map());
    }, []);

    const recarregar = useCallback(() => setVersao((atual) => atual + 1), []);

    // ---------- Seleção ----------
    const alternarSelecao = useCallback((linha: Linha) => {
        setSelecao((atual) => {
            const nova = new Map(atual);
            if (nova.has(linha.id)) {
                nova.delete(linha.id);
            } else {
                nova.set(linha.id, linha);
            }

            return nova;
        });
    }, []);

    const selecionarLinhas = useCallback((linhas: Linha[], marcar: boolean) => {
        setSelecao((atual) => {
            const nova = new Map(atual);
            linhas.forEach((linha) => (marcar ? nova.set(linha.id, linha) : nova.delete(linha.id)));

            return nova;
        });
    }, []);

    const limparSelecao = useCallback(() => setSelecao(new Map()), []);

    // ---------- Visões ----------
    const estadoAtual = useMemo<EstadoDaVisao>(() => ({
        colunas,
        busca: consulta.busca,
        filtros: consulta.filtros,
        ordenar: consulta.ordenar,
        direcao: consulta.direcao,
        porPagina: consulta.porPagina,
    }), [colunas, consulta]);

    const estadoDeReferencia = useMemo<EstadoDaVisao>(() => {
        const ativa = visoes.find((visao) => visao.id === visaoAtiva);
        if (ativa) {
            return { ...ativa.estado, colunas: mesclarColunas(definicao.colunas, ativa.estado.colunas) };
        }

        return { colunas: colunasPadrao(definicao.colunas), busca: '', filtros: {}, ...padraoDaConsulta, direcao: padraoDaConsulta.direcao };
    }, [visoes, visaoAtiva, definicao.colunas, padraoDaConsulta]);

    const alterada = useMemo(
        () => normalizarParaComparar(estadoAtual) !== normalizarParaComparar(estadoDeReferencia),
        [estadoAtual, estadoDeReferencia],
    );

    const aplicarVisao = useCallback((visao: Visao | null) => {
        const estado = visao?.estado;
        setVisaoAtiva(visao?.id ?? null);
        setColunas(mesclarColunas(definicao.colunas, estado?.colunas));
        setBuscaDigitada(estado?.busca ?? '');
        setConsulta({
            busca: estado?.busca ?? '',
            filtros: estado?.filtros ?? {},
            ordenar: estado?.ordenar ?? padraoDaConsulta.ordenar,
            direcao: estado?.direcao ?? padraoDaConsulta.direcao,
            porPagina: estado?.porPagina ?? padraoDaConsulta.porPagina,
            pagina: 1,
        });
        setSelecao(new Map());
    }, [definicao.colunas, padraoDaConsulta]);

    const salvarVisaoNova = useCallback(async (nome: string, padrao: boolean) => {
        const resposta = await enviarRequisicao<{ message: string; visao: Visao }>(definicao.urlVisoes, {
            metodo: 'POST',
            corpo: { nome, padrao, estado: estadoAtual },
        });
        setVisoes((atuais) => [...atuais.map((v) => (padrao ? { ...v, padrao: false } : v)), resposta.visao].sort((a, b) => a.nome.localeCompare(b.nome, 'pt-BR')));
        setVisaoAtiva(resposta.visao.id);
        notificar(resposta.message);
    }, [definicao.urlVisoes, estadoAtual]);

    const atualizarVisao = useCallback(async (visao: Visao, parcial: { nome?: string; padrao?: boolean; salvarEstado?: boolean }) => {
        const corpo: Record<string, unknown> = {};
        if (parcial.nome !== undefined) corpo.nome = parcial.nome;
        if (parcial.padrao !== undefined) corpo.padrao = parcial.padrao;
        if (parcial.salvarEstado) corpo.estado = estadoAtual;

        const resposta = await enviarRequisicao<{ message: string; visao: Visao }>(visao.urlAtualizar, { metodo: 'PUT', corpo });
        setVisoes((atuais) => atuais
            .map((v) => (v.id === visao.id ? resposta.visao : parcial.padrao ? { ...v, padrao: false } : v))
            .sort((a, b) => a.nome.localeCompare(b.nome, 'pt-BR')));
        notificar(resposta.message);
    }, [estadoAtual]);

    const excluirVisao = useCallback(async (visao: Visao) => {
        const resposta = await enviarRequisicao<{ message: string }>(visao.urlAtualizar, { metodo: 'DELETE' });
        setVisoes((atuais) => atuais.filter((v) => v.id !== visao.id));
        if (visaoAtiva === visao.id) {
            setVisaoAtiva(null);
        }
        notificar(resposta.message);
    }, [visaoAtiva]);

    return {
        consulta, alterarConsulta, definirFiltro, limparFiltros, buscaDigitada, setBuscaDigitada,
        dados, carregando, erro, recarregar,
        colunas, setColunas, restaurarColunas: () => setColunas(colunasPadrao(definicao.colunas)),
        selecao, alternarSelecao, selecionarLinhas, limparSelecao,
        visoes, visaoAtiva, alterada, aplicarVisao, salvarVisaoNova, atualizarVisao, excluirVisao,
    };
}

export type EstadoDaGrade = ReturnType<typeof useGrade>;
