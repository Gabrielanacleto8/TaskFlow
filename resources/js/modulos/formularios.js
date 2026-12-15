/**
 * Envio assíncrono dos formulários de cadastro e edição (exibidos nos modais),
 * com exibição dos erros de validação do backend ao lado de cada campo.
 */
import { enviarRequisicao } from './requisicao';
import { navegarAposSucesso, notificar, notificarAposRecarregar } from './notificacoes';

function limparErros(formulario) {
    formulario.querySelectorAll('[data-erro-para]').forEach((elemento) => {
        elemento.textContent = '';
    });
}

function exibirErros(formulario, errosDeValidacao) {
    let algumErroExibido = false;

    Object.entries(errosDeValidacao).forEach(([campo, mensagens]) => {
        // Erros de listas (ex.: "imagens.2") aparecem no campo da lista ("imagens").
        const elemento = formulario.querySelector(`[data-erro-para="${CSS.escape(campo)}"]`)
            ?? formulario.querySelector(`[data-erro-para="${CSS.escape(campo.split('.')[0])}"]`);

        if (elemento && !elemento.textContent) {
            elemento.textContent = mensagens[0];
            algumErroExibido = true;
        }
    });

    return algumErroExibido;
}

async function enviarFormulario(formulario) {
    const botaoEnviar = formulario.querySelector('[type="submit"]');
    botaoEnviar.disabled = true;
    limparErros(formulario);

    try {
        const resposta = await enviarRequisicao(formulario.action, {
            metodo: 'POST', // O método real (PUT) segue no campo oculto _method.
            corpo: new FormData(formulario),
        });

        notificarAposRecarregar(resposta.message);
        navegarAposSucesso(resposta);
    } catch (erro) {
        const exibidosNosCampos = exibirErros(formulario, erro.errosDeValidacao ?? {});

        if (!exibidosNosCampos) {
            notificar(erro.message, 'erro');
        }

        botaoEnviar.disabled = false;
    }
}

export function inicializarFormularios() {
    document.addEventListener('submit', (evento) => {
        const formulario = evento.target.closest('form[data-formulario-assincrono]');

        if (formulario) {
            evento.preventDefault();
            enviarFormulario(formulario);
        }
    });
}
