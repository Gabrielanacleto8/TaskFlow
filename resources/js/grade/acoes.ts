/**
 * Execução das ações de linha e das ações em massa. Usa os mesmos endpoints, confirmações
 * e avisos do restante do sistema (nenhuma regra nova: só chama o que já existe).
 */
import { textoDaCelula } from './Celula';
import { abrirModal, confirmar, copiarSegredo, enviarRequisicao, navegar, notificar } from './ponte';
import type { Acao, AcaoEmMassa, Definicao, DefinicaoDeColuna, Linha } from './tipos';

export async function executarAcao(acao: Acao, aoConcluir: () => void, origem: Element | null = null): Promise<void> {
    switch (acao.tipo) {
        case 'modal':
            await abrirModal(acao.url, null);
            // Destaca a linha aberta até o modal fechar (o modal remove a marca de tr[data-aberta]).
            document.querySelectorAll('tr[data-aberta]').forEach((linha) => linha.removeAttribute('data-aberta'));
            origem?.closest('tr')?.setAttribute('data-aberta', '');
            return;

        case 'link':
            navegar(acao.url);
            return;

        case 'copiar':
            await copiarSegredo(acao.url, acao.campo ?? 'senha');
            return;

        case 'remota':
            if (acao.confirmacao && !(await confirmar(acao.confirmacao, acao.rotuloConfirmacao ?? undefined))) {
                return;
            }
            try {
                const resposta = await enviarRequisicao(acao.url, { metodo: acao.metodo ?? 'POST' });
                notificar(resposta.message ?? 'Pronto.');
                aoConcluir();
            } catch (erro) {
                notificar((erro as Error).message, 'erro');
            }
    }
}

/** CSV para planilhas em português: separador ";", BOM UTF-8 e proteção contra fórmulas. */
function exportarCsv(definicao: Definicao, colunas: DefinicaoDeColuna[], linhas: Linha[]): void {
    const escapar = (texto: string) => {
        const seguro = /^[=+\-@\t\r]/.test(texto) ? `'${texto}` : texto;

        return /[";\n\r]/.test(seguro) ? `"${seguro.replace(/"/g, '""')}"` : seguro;
    };
    const conteudo = [
        colunas.map((coluna) => escapar(coluna.rotulo)).join(';'),
        ...linhas.map((linha) => colunas.map((coluna) => escapar(textoDaCelula(coluna, linha.celulas[coluna.id]))).join(';')),
    ].join('\r\n');

    const url = URL.createObjectURL(new Blob(['﻿' + conteudo], { type: 'text/csv;charset=utf-8' }));
    const link = document.createElement('a');
    link.href = url;
    link.download = `${definicao.chave}-${new Date().toISOString().slice(0, 10)}.csv`;
    link.click();
    URL.revokeObjectURL(url);
}

export async function executarAcaoEmMassa(
    acao: AcaoEmMassa,
    definicao: Definicao,
    colunasVisiveis: DefinicaoDeColuna[],
    linhas: Linha[],
    aoConcluir: () => void,
): Promise<void> {
    const plural = linhas.length === 1 ? definicao.textos.singular : definicao.textos.plural;

    if (acao.tipo === 'exportar') {
        exportarCsv(definicao, colunasVisiveis, linhas);
        notificar(`${linhas.length} ${plural} exportad${linhas.length === 1 ? 'o' : 'os'} em CSV.`);

        return;
    }

    if (acao.tipo === 'excluir') {
        const exclusoes = linhas.map((linha) => ({ linha, acao: linha.acoes.find((a) => a.id === 'excluir') })).filter((item) => item.acao);
        const sem = linhas.length - exclusoes.length;
        if (exclusoes.length === 0) {
            notificar('Você não tem permissão para excluir as linhas selecionadas.', 'erro');
            return;
        }

        const aviso = `${acao.confirmacao ?? 'Excluir as linhas selecionadas?'} (${exclusoes.length} ${exclusoes.length === 1 ? definicao.textos.singular : definicao.textos.plural}`
            + (sem > 0 ? `; ${sem} sem permissão ficarão de fora)` : ')');
        if (!(await confirmar(aviso, 'Excluir definitivamente'))) {
            return;
        }

        // Uma requisição por linha, na rota de exclusão que já existe (com as mesmas regras).
        let excluidas = 0;
        const falhas: string[] = [];
        for (const { acao: exclusao } of exclusoes) {
            try {
                await enviarRequisicao(exclusao!.url, { metodo: 'DELETE' });
                excluidas++;
            } catch (erro) {
                falhas.push((erro as Error).message);
            }
        }

        if (excluidas > 0) {
            notificar(`${excluidas} ${excluidas === 1 ? definicao.textos.singular : definicao.textos.plural} excluíd${excluidas === 1 ? 'o' : 'os'}.`);
        }
        if (falhas.length > 0) {
            notificar(`${falhas.length} não ${falhas.length === 1 ? 'pôde' : 'puderam'} ser excluíd${falhas.length === 1 ? 'o' : 'os'}: ${falhas[0]}`, 'erro');
        }
        aoConcluir();

        return;
    }

    if (acao.tipo === 'lote' && acao.url) {
        if (acao.confirmacao && !(await confirmar(`${acao.confirmacao} (${linhas.length} ${plural})`))) {
            return;
        }
        try {
            const resposta = await enviarRequisicao(acao.url, { metodo: acao.metodo ?? 'POST', corpo: { ids: linhas.map((linha) => linha.id) } });
            notificar(resposta.message ?? 'Pronto.');
            aoConcluir();
        } catch (erro) {
            notificar((erro as Error).message, 'erro');
        }
    }
}
