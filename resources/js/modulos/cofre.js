/**
 * Cofre de senhas: revelar, copiar e carregar segredos sob demanda, mostrar e gerar senhas.
 *
 * Os segredos nunca vêm no HTML: cada um é buscado por POST na rota "revelar", que registra o acesso.
 * Valores revelados ficam só na tela (textContent, sem HTML) e somem depois de alguns segundos.
 */
import { enviarRequisicao } from './requisicao';
import { notificar } from './notificacoes';

const SEGUNDOS_PARA_LIMPAR_COPIA = 30;
const MASCARA = '••••••••••';
const CARACTERES_DA_SENHA = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%&*-_=+?';
const TAMANHO_DA_SENHA = 20;

async function buscarSegredo(url, campo, acao) {
    const resposta = await enviarRequisicao(url, { metodo: 'POST', corpo: { campo, acao } });

    return resposta.valor ?? '';
}

async function copiarSegredo(botao) {
    await copiarSegredoDaUrl(botao.dataset.copiarSegredo, botao.dataset.campo);
}

/**
 * Busca o segredo (o acesso fica registrado como "copiou") e o põe na área de transferência.
 */
export async function copiarSegredoDaUrl(url, campo) {
    if (!navigator.clipboard?.writeText) {
        notificar('Este navegador não permite copiar automaticamente. Use "Mostrar" e copie manualmente.', 'erro');
        return;
    }

    try {
        const valor = await buscarSegredo(url, campo, 'copiar');
        await navigator.clipboard.writeText(valor);
        notificar(`Copiado. A área de transferência será limpa em ${SEGUNDOS_PARA_LIMPAR_COPIA} s.`);

        // Limpa a área de transferência se ela ainda tiver o segredo (quando o navegador permite ler).
        setTimeout(async () => {
            try {
                if (await navigator.clipboard.readText() === valor) {
                    await navigator.clipboard.writeText('');
                }
            } catch {
                // Sem permissão de leitura: não apaga, para não descartar algo que a pessoa copiou depois.
            }
        }, SEGUNDOS_PARA_LIMPAR_COPIA * 1000);
    } catch (erro) {
        notificar(erro.message || 'Não foi possível copiar.', 'erro');
    }
}

function ocultar(bloco) {
    const destino = bloco.querySelector('[data-valor-segredo]');
    const botao = bloco.querySelector('[data-revelar-segredo]');
    clearTimeout(Number(bloco.dataset.temporizador));
    delete bloco.dataset.revelado;

    destino.textContent = bloco.dataset.campo === 'anotacoes' ? 'Protegidas. Mostre para ler.' : MASCARA;
    if (botao.textContent.trim()) {
        botao.textContent = 'Mostrar anotações';
    } else {
        botao.setAttribute('aria-label', botao.getAttribute('aria-label').replace('Ocultar', 'Mostrar'));
        botao.title = botao.getAttribute('aria-label');
    }
}

async function alternarRevelacao(botao) {
    const bloco = botao.closest('[data-segredo]');
    if (bloco.dataset.revelado) {
        ocultar(bloco);
        return;
    }

    try {
        const valor = await buscarSegredo(bloco.dataset.url, bloco.dataset.campo, 'revelar');
        bloco.querySelector('[data-valor-segredo]').textContent = valor;
        bloco.dataset.revelado = 'true';

        if (botao.textContent.trim()) {
            botao.textContent = 'Ocultar anotações';
        } else {
            botao.setAttribute('aria-label', botao.getAttribute('aria-label').replace('Mostrar', 'Ocultar'));
            botao.title = botao.getAttribute('aria-label');
        }

        const segundos = Number(bloco.dataset.segundos) || 30;
        bloco.dataset.temporizador = String(setTimeout(() => ocultar(bloco), segundos * 1000));
    } catch (erro) {
        notificar(erro.message || 'Não foi possível mostrar o valor.', 'erro');
    }
}

async function carregarNoFormulario(botao) {
    const bloco = botao.closest('[data-segredo]');

    try {
        const campo = bloco.querySelector('[data-campo-segredo]');
        campo.value = await buscarSegredo(bloco.dataset.url, bloco.dataset.campo, 'revelar');
        botao.hidden = true;
        campo.focus();
    } catch (erro) {
        notificar(erro.message || 'Não foi possível carregar o valor atual.', 'erro');
    }
}

/**
 * Senha aleatória com o gerador criptográfico do navegador (sem viés de módulo).
 */
export function gerarSenha(tamanho = TAMANHO_DA_SENHA) {
    const limite = Math.floor(256 / CARACTERES_DA_SENHA.length) * CARACTERES_DA_SENHA.length;
    let senha = '';

    while (senha.length < tamanho) {
        const bytes = crypto.getRandomValues(new Uint8Array(tamanho * 2));
        for (const byte of bytes) {
            if (byte < limite && senha.length < tamanho) {
                senha += CARACTERES_DA_SENHA[byte % CARACTERES_DA_SENHA.length];
            }
        }
    }

    return senha;
}

function alternarVisibilidade(botao) {
    const campo = document.getElementById(botao.dataset.alternarVisibilidade);
    const mostrar = campo.type === 'password';
    campo.type = mostrar ? 'text' : 'password';
    botao.setAttribute('aria-label', mostrar ? 'Ocultar senha' : 'Mostrar senha');
    botao.title = botao.getAttribute('aria-label');
}

/**
 * Trata os cliques do cofre. Retorna true quando o clique foi tratado aqui
 * (impede, por exemplo, que o botão de copiar abra os detalhes da linha).
 */
export function tratarCliqueNoCofre(evento) {
    const alvo = evento.target;

    const botaoCopiar = alvo.closest('[data-copiar-segredo]');
    if (botaoCopiar) {
        evento.preventDefault();
        botaoCopiar.closest('[popover]')?.hidePopover();
        copiarSegredo(botaoCopiar);
        return true;
    }

    const botaoRevelar = alvo.closest('[data-revelar-segredo]');
    if (botaoRevelar) {
        alternarRevelacao(botaoRevelar);
        return true;
    }

    const botaoCarregar = alvo.closest('[data-carregar-segredo]');
    if (botaoCarregar) {
        carregarNoFormulario(botaoCarregar);
        return true;
    }

    const botaoVisibilidade = alvo.closest('[data-alternar-visibilidade]');
    if (botaoVisibilidade) {
        alternarVisibilidade(botaoVisibilidade);
        return true;
    }

    const botaoGerar = alvo.closest('[data-gerar-senha]');
    if (botaoGerar) {
        const campo = document.getElementById(botaoGerar.dataset.gerarSenha);
        campo.value = gerarSenha();
        campo.type = 'text';
        campo.focus();
        return true;
    }

    return false;
}
