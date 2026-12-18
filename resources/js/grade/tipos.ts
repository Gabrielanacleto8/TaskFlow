/** Tipos da tabela de dados. Espelham as classes PHP de app/Tabelas (Coluna, Acao, Tabela). */

export type TipoFiltro = 'texto' | 'numero' | 'data' | 'lista' | 'booleano';
export type TipoCelula = 'texto' | 'titulo' | 'mono' | 'numero' | 'data' | 'selo' | 'avatar' | 'link' | 'situacao' | 'etiquetas';
export type Tom = 'neutro' | 'azul' | 'verde' | 'ambar' | 'violeta' | 'vermelho';

export interface Opcao {
    valor: string;
    rotulo: string;
}

export interface DefinicaoDeColuna {
    id: string;
    rotulo: string;
    tipo: TipoFiltro;
    celula: TipoCelula;
    ordenavel: boolean;
    filtravel: boolean;
    filtroNaBarra: boolean;
    opcoes: Opcao[];
    largura: number;
    visivel: boolean;
    ocultavel: boolean;
    fixa: boolean;
    principal: boolean;
    alinhamento: 'esquerda' | 'direita';
    icone: string | null;
}

export interface Acao {
    id: string;
    rotulo: string;
    tipo: 'modal' | 'link' | 'remota' | 'copiar';
    url: string;
    icone: string;
    metodo?: string;
    confirmacao?: string | null;
    rotuloConfirmacao?: string | null;
    perigo?: boolean;
    campo?: string;
}

export interface AcaoEmMassa {
    id: string;
    rotulo: string;
    tipo: 'exportar' | 'excluir' | 'lote';
    icone: string;
    url?: string | null;
    metodo?: string | null;
    confirmacao?: string | null;
    perigo?: boolean;
}

export interface Linha {
    id: number | string;
    celulas: Record<string, unknown>;
    acoes: Acao[];
    abrir: Acao | null;
}

export interface Dados {
    linhas: Linha[];
    total: number;
    pagina: number;
    ultimaPagina: number;
    porPagina: number;
}

export type Intervalo = { min?: number; max?: number };
export type Periodo = { de?: string; ate?: string };
export type ValorDeFiltro = string[] | string | boolean | Intervalo | Periodo;

export interface EstadoDaConsulta {
    busca: string;
    filtros: Record<string, ValorDeFiltro>;
    ordenar: string;
    direcao: 'asc' | 'desc';
    pagina: number;
    porPagina: number;
}

export interface EstadoDaColuna {
    id: string;
    visivel: boolean;
    largura: number;
    fixa: boolean;
}

export interface EstadoDaVisao extends Omit<EstadoDaConsulta, 'pagina'> {
    colunas: EstadoDaColuna[];
}

export interface Visao {
    id: number;
    nome: string;
    estado: EstadoDaVisao;
    padrao: boolean;
    urlAtualizar: string;
}

export interface Definicao {
    chave: string;
    urlDados: string;
    urlVisoes: string;
    colunas: DefinicaoDeColuna[];
    acoesEmMassa: AcaoEmMassa[];
    textos: { busca: string | null; vazio: string; singular: string; plural: string };
    opcoesPorPagina: number[];
    ordenacaoPadrao: { coluna: string; direcao: 'asc' | 'desc' };
    porPaginaPadrao: number;
    estado: EstadoDaConsulta;
    dados: Dados;
    visoes: Visao[];
    visaoAtiva: number | null;
}
