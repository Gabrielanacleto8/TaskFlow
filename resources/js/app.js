import { selecionarAba, tratarTeclaNasAbas } from './modulos/abas';
import { executarAcaoRemota } from './modulos/acoes';
import { inicializarBuscaGlobal } from './modulos/busca-global';
import { tratarCliqueNoCofre } from './modulos/cofre';
import { inicializarSeletoresDeColunas } from './modulos/colunas';
import { inicializarFiltrosDaTabela } from './modulos/filtros-tabela';
import { inicializarFormularios } from './modulos/formularios';
import { inicializarGraficos } from './modulos/graficos';
import { inicializarImagens } from './modulos/imagens';
import {
    alternarMenuLateral,
    alternarPainelDeFiltros,
    alternarRecolhimentoDoMenu,
    alternarTema,
    inicializarRecolhimentoDoMenu,
} from './modulos/interface';
import { inicializarKanban } from './modulos/kanban';
import { inicializarMenus } from './modulos/menus';
import { abrirModal, fecharModal, inicializarModal } from './modulos/modal';
import { exibirNotificacoesPendentes, notificar } from './modulos/notificacoes';
import { inicializarSelecaoEmLote, tratarCliqueNoModoSelecao } from './modulos/selecao-em-lote';

async function copiarLink(endereco) {
    try {
        await navigator.clipboard.writeText(endereco);
        notificar('Link copiado. Quem receber precisa ter permissão para ver o documento.');
    } catch {
        window.prompt('Copie o link:', endereco);
    }
}

/**
 * Telas pesadas (editor de documentos e construtor de fluxogramas) carregam seu código só quando abertas.
 */
function inicializarTelasSobDemanda() {
    // Tabelas de dados (React): carregadas só nas telas que as usam.
    if (document.querySelector('[data-grade-de-dados]')) {
        import('./grade/montar').then((modulo) => modulo.montarGrades());
    }

    if (document.querySelector('[data-editor-documento]')) {
        import('./modulos/editor-documento').then((modulo) => modulo.inicializarEditorDeDocumento());
    }

    if (document.querySelector('[data-construtor-fluxograma]')) {
        import('./modulos/fluxograma').then((modulo) => modulo.inicializarConstrutorDeFluxograma());
    }

    if (document.querySelector('[data-comparacao-versoes]')) {
        import('./modulos/comparacao-versoes').then((modulo) => modulo.inicializarComparacaoDeVersoes());
    }

    if (document.querySelector('[data-etapas-ordenaveis]')) {
        import('./modulos/etapas-processo').then((modulo) => modulo.inicializarOrdenacaoDeEtapas());
    }
}

/**
 * Um único ouvinte de cliques delega para cada comportamento, conforme os atributos data-*.
 * A ordem importa: ações rápidas dentro de um cartão não devem abrir o modal do cartão.
 */
function tratarClique(evento) {
    const alvo = evento.target;

    // No modo de seleção da tabela, o clique na linha seleciona em vez de abrir o modal.
    if (tratarCliqueNoModoSelecao(evento)) {
        return;
    }

    const botaoDeAcao = alvo.closest('[data-acao-remota]');
    if (botaoDeAcao) {
        evento.preventDefault();
        evento.stopPropagation();
        executarAcaoRemota(botaoDeAcao);
        return;
    }

    // Cofre de senhas: copiar, revelar e gerar (antes do clique na linha, que abre os detalhes).
    if (tratarCliqueNoCofre(evento)) {
        return;
    }

    const aba = alvo.closest('[data-aba]');
    if (aba) {
        selecionarAba(aba);
        return;
    }

    const elementoQueAbreModal = alvo.closest('[data-abrir-modal]');
    // Botões de menu (popover) dentro de uma linha clicável não abrem os detalhes da linha.
    if (elementoQueAbreModal?.matches('tr') && alvo.closest('[popover], [popovertarget]')) {
        return;
    }
    if (elementoQueAbreModal) {
        evento.preventDefault();
        abrirModal(elementoQueAbreModal.dataset.abrirModal, elementoQueAbreModal);
        return;
    }

    if (alvo.closest('[data-fechar-modal]')) {
        // Fora de um modal (página aberta diretamente), "Cancelar" volta à página anterior.
        if (alvo.closest('[data-modal]')) {
            fecharModal();
        } else {
            window.history.back();
        }
        return;
    }

    const botaoDeCopiarLink = alvo.closest('[data-copiar-link]');
    if (botaoDeCopiarLink) {
        copiarLink(botaoDeCopiarLink.dataset.copiarLink);
        return;
    }

    if (alvo.closest('[data-alternar-tema]')) {
        alternarTema();
        return;
    }

    const botaoDoPainelDeFiltros = alvo.closest('[data-alternar-painel-filtros]');
    if (botaoDoPainelDeFiltros) {
        alternarPainelDeFiltros(botaoDoPainelDeFiltros);
        return;
    }

    if (alvo.closest('[data-recolher-menu]')) {
        alternarRecolhimentoDoMenu();
        return;
    }

    if (alvo.closest('[data-alternar-menu], [data-fundo-menu]')) {
        alternarMenuLateral();
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.addEventListener('click', tratarClique);
    document.addEventListener('keydown', tratarTeclaNasAbas);

    // Linhas de tabela que abrem o modal (tabindex="0") respondem ao Enter como ao clique.
    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Enter' && evento.target.matches?.('tr[data-abrir-modal]')) {
            evento.preventDefault();
            evento.target.click();
        }
    });

    // Caixas de seleção dos filtros aplicam o filtro na hora, sem precisar clicar em "Filtrar".
    document.addEventListener('change', (evento) => {
        if (evento.target.matches('[data-enviar-ao-alterar]')) {
            evento.target.form?.requestSubmit();
        }
    });

    inicializarModal();
    inicializarMenus();
    inicializarBuscaGlobal();
    inicializarFormularios();
    inicializarKanban();
    inicializarGraficos();
    inicializarImagens();
    inicializarFiltrosDaTabela();
    inicializarSelecaoEmLote();
    inicializarSeletoresDeColunas();
    inicializarRecolhimentoDoMenu();
    exibirNotificacoesPendentes();
    inicializarTelasSobDemanda();
});
