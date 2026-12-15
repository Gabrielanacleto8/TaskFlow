/**
 * Diálogo de confirmação para ações destrutivas. Retorna uma Promise<boolean>.
 * O botão de confirmar mostra o rótulo recebido (ex.: "Excluir definitivamente").
 */
export function confirmar(mensagem, rotulo = 'Confirmar') {
    const dialogo = document.querySelector('[data-dialogo-confirmacao]');

    if (!dialogo) {
        return Promise.resolve(false);
    }

    dialogo.querySelector('[data-mensagem-confirmacao]').textContent = mensagem;
    dialogo.querySelector('[data-aceitar-confirmacao]').textContent = rotulo || 'Confirmar';

    return new Promise((resolver) => {
        const botaoAceitar = dialogo.querySelector('[data-aceitar-confirmacao]');
        const botaoCancelar = dialogo.querySelector('[data-cancelar-confirmacao]');

        const finalizar = (resultado) => {
            botaoAceitar.removeEventListener('click', aoAceitar);
            botaoCancelar.removeEventListener('click', aoCancelar);
            dialogo.removeEventListener('close', aoCancelar);

            if (dialogo.open) {
                dialogo.close();
            }

            resolver(resultado);
        };

        const aoAceitar = () => finalizar(true);
        const aoCancelar = () => finalizar(false);

        botaoAceitar.addEventListener('click', aoAceitar);
        botaoCancelar.addEventListener('click', aoCancelar);
        dialogo.addEventListener('close', aoCancelar);

        dialogo.showModal();
        botaoCancelar.focus();
    });
}
