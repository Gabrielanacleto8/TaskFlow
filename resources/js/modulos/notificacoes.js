/**
 * Notificações discretas (toasts) para o resultado das operações.
 */

const CHAVE_NOTIFICACAO_PENDENTE = 'taskflow:notificacao-pendente';
const DURACAO_EM_MILISSEGUNDOS = 4000;

const ESTILOS = {
    sucesso: 'border-emerald-200 bg-emerald-50 text-emerald-900',
    erro: 'border-red-200 bg-red-50 text-red-900',
};

export function notificar(mensagem, tipo = 'sucesso') {
    const area = document.querySelector('[data-area-notificacoes]');

    if (!area || !mensagem) {
        return;
    }

    const notificacao = document.createElement('div');
    notificacao.setAttribute('role', tipo === 'erro' ? 'alert' : 'status');
    notificacao.className = `pointer-events-auto rounded-lg border px-4 py-3 text-sm shadow-lg ${ESTILOS[tipo] ?? ESTILOS.sucesso}`;
    // textContent evita a interpretação de HTML (proteção contra XSS).
    notificacao.textContent = mensagem;

    area.appendChild(notificacao);
    setTimeout(() => notificacao.remove(), DURACAO_EM_MILISSEGUNDOS);
}

/**
 * Guarda a mensagem para exibi-la depois que a página for recarregada.
 */
export function notificarAposRecarregar(mensagem) {
    sessionStorage.setItem(CHAVE_NOTIFICACAO_PENDENTE, mensagem);
}

export function exibirNotificacoesPendentes() {
    const area = document.querySelector('[data-area-notificacoes]');
    const mensagemPendente = sessionStorage.getItem(CHAVE_NOTIFICACAO_PENDENTE);

    sessionStorage.removeItem(CHAVE_NOTIFICACAO_PENDENTE);
    notificar(mensagemPendente, 'sucesso');

    // Mensagens enviadas pelo servidor via sessão (flash).
    notificar(area?.dataset.sucesso, 'sucesso');
    notificar(area?.dataset.erro, 'erro');
}

/**
 * Depois de uma operação bem-sucedida: vai para o endereço indicado pelo servidor
 * (ex.: o editor do documento recém-criado) ou recarrega a página atual.
 * Só aceita endereços do próprio sistema.
 */
export function navegarAposSucesso(resposta) {
    const destino = resposta?.redirecionar ? new URL(resposta.redirecionar, window.location.origin) : null;

    if (destino && destino.origin === window.location.origin) {
        window.location.assign(destino.href);

        return;
    }

    window.location.reload();
}
