/**
 * Envio de requisições ao backend com CSRF e tratamento padronizado de erros.
 */

export class ErroDeRequisicao extends Error {
    constructor(codigoHttp, mensagem, errosDeValidacao = {}) {
        super(mensagem);
        this.codigoHttp = codigoHttp;
        this.errosDeValidacao = errosDeValidacao;
    }
}

const MENSAGENS_PADRAO = {
    403: 'Você não tem permissão para realizar esta operação.',
    404: 'Registro não encontrado. Ele pode ter sido removido.',
    419: 'Sua sessão expirou. A página será recarregada.',
    429: 'Muitas requisições seguidas. Aguarde um instante e tente novamente.',
};

function obterTokenCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

async function lerJsonComSeguranca(resposta) {
    try {
        return await resposta.json();
    } catch {
        return null;
    }
}

/**
 * @param {string} url
 * @param {{ metodo?: string, corpo?: FormData|object|null, formato?: 'json'|'html' }} opcoes
 */
export async function enviarRequisicao(url, { metodo = 'GET', corpo = null, formato = 'json' } = {}) {
    const cabecalhos = {
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': obterTokenCsrf(),
        Accept: formato === 'json' ? 'application/json' : 'text/html',
    };

    let corpoDaRequisicao = corpo;

    if (corpo !== null && !(corpo instanceof FormData)) {
        cabecalhos['Content-Type'] = 'application/json';
        corpoDaRequisicao = JSON.stringify(corpo);
    }

    const resposta = await fetch(url, {
        method: metodo,
        headers: cabecalhos,
        body: corpoDaRequisicao,
        credentials: 'same-origin',
    });

    // Sessão encerrada: o servidor redireciona para o login ou responde 401/419.
    if (resposta.status === 401 || resposta.status === 419 || (resposta.redirected && new URL(resposta.url).pathname === '/login')) {
        window.location.reload();
        throw new ErroDeRequisicao(resposta.status, MENSAGENS_PADRAO[419]);
    }

    if (!resposta.ok) {
        const dados = await lerJsonComSeguranca(resposta);
        const mensagem = dados?.message || MENSAGENS_PADRAO[resposta.status] || 'Não foi possível concluir a operação. Tente novamente.';

        throw new ErroDeRequisicao(resposta.status, mensagem, dados?.errors ?? {});
    }

    return formato === 'json' ? resposta.json() : resposta.text();
}
