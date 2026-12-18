import type { EstadoDaConsulta, ValorDeFiltro } from './tipos';

/**
 * Converte o estado da consulta nos parâmetros que o servidor entende
 * (busca, f[coluna], ordenar, direcao, pagina, por_pagina).
 */
export function parametrosDoEstado(estado: EstadoDaConsulta, padrao: { ordenar: string; direcao: string; porPagina: number }): URLSearchParams {
    const parametros = new URLSearchParams();

    if (estado.busca) {
        parametros.set('busca', estado.busca);
    }

    Object.entries(estado.filtros).forEach(([coluna, valor]) => adicionarFiltro(parametros, `f[${coluna}]`, valor));

    if (estado.ordenar !== padrao.ordenar || estado.direcao !== padrao.direcao) {
        parametros.set('ordenar', estado.ordenar);
        parametros.set('direcao', estado.direcao);
    }
    if (estado.pagina > 1) {
        parametros.set('pagina', String(estado.pagina));
    }
    if (estado.porPagina !== padrao.porPagina) {
        parametros.set('por_pagina', String(estado.porPagina));
    }

    return parametros;
}

function adicionarFiltro(parametros: URLSearchParams, chave: string, valor: ValorDeFiltro): void {
    if (Array.isArray(valor)) {
        valor.forEach((item) => parametros.append(`${chave}[]`, item));
    } else if (typeof valor === 'boolean') {
        parametros.set(chave, valor ? '1' : '0');
    } else if (typeof valor === 'string') {
        parametros.set(chave, valor);
    } else {
        Object.entries(valor).forEach(([parte, item]) => {
            if (item !== undefined && item !== null && item !== '') {
                parametros.set(`${chave}[${parte}]`, String(item));
            }
        });
    }
}

/** Parâmetros fixos da tela (ex.: area, situacao), lidos da URL do endpoint de dados. */
export function parametrosDeContexto(urlDados: string): URLSearchParams {
    return new URL(urlDados, window.location.origin).searchParams;
}

export function juntarUrl(base: string, parametros: URLSearchParams): string {
    const url = new URL(base, window.location.origin);
    parametros.forEach((valor, chave) => url.searchParams.append(chave, valor));

    return url.pathname + url.search;
}
