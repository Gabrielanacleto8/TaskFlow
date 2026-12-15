/**
 * Construtor de fluxogramas (Drawflow): elementos início, fim, atividade, decisão, documento,
 * processo e conector; ligações entre eles; vínculos com documentos e processos; exportação em PNG e SVG.
 *
 * O texto dos elementos nunca é tratado como HTML: o conteúdo de cada elemento é recriado
 * aqui a partir do rótulo, com textContent.
 */
import Drawflow from 'drawflow';
import 'drawflow/dist/drawflow.min.css';
import { toPng, toSvg } from 'html-to-image';
import { notificar } from './notificacoes';
import { enviarRequisicao } from './requisicao';

/** Entradas, saídas e texto inicial de cada tipo de elemento. */
const TIPOS = {
    inicio: { entradas: 0, saidas: 1, rotulo: 'Início' },
    fim: { entradas: 1, saidas: 0, rotulo: 'Fim' },
    atividade: { entradas: 1, saidas: 1, rotulo: 'Atividade' },
    decisao: { entradas: 1, saidas: 2, rotulo: 'Decisão?' },
    documento: { entradas: 1, saidas: 1, rotulo: 'Documento' },
    processo: { entradas: 1, saidas: 1, rotulo: 'Processo' },
    conector: { entradas: 1, saidas: 1, rotulo: '' },
};

function htmlDoElemento(rotulo) {
    const conteudo = document.createElement('div');
    conteudo.className = 'rotulo-elemento';
    conteudo.textContent = rotulo ?? '';

    return conteudo.outerHTML;
}

function lerJson(raiz, seletor, padrao) {
    try {
        return JSON.parse(raiz.querySelector(seletor)?.textContent || 'null') ?? padrao;
    } catch {
        return padrao;
    }
}

function baixar(url, nomeDoArquivo) {
    const link = document.createElement('a');
    link.href = url;
    link.download = nomeDoArquivo;
    link.click();
}

export function inicializarConstrutorDeFluxograma() {
    const raiz = document.querySelector('[data-construtor-fluxograma]');

    if (!raiz) {
        return;
    }

    const somenteLeitura = raiz.dataset.somenteLeitura === 'true';
    const area = raiz.querySelector('[data-area-fluxograma]');
    const indicador = raiz.querySelector('[data-indicador-fluxograma]');
    const vinculos = lerJson(raiz, '[data-vinculos-disponiveis]', { documento: [], processo: [] });

    const editor = new Drawflow(area);
    editor.reroute = false;
    editor.editor_mode = somenteLeitura ? 'view' : 'edit';
    editor.start();

    // Recria o conteúdo visual de cada elemento a partir do rótulo (o servidor não guarda HTML).
    const diagrama = lerJson(raiz, '[data-diagrama-inicial]', { drawflow: { Home: { data: {} } } });
    const elementos = diagrama?.drawflow?.Home?.data ?? {};
    Object.values(elementos).forEach((elemento) => {
        elemento.html = htmlDoElemento(elemento.data?.rotulo);
        elemento.class = TIPOS[elemento.name] ? elemento.name : 'atividade';
        elemento.typenode = false;
    });
    editor.import({ drawflow: { Home: { data: elementos } } });

    // ---------- Estado de alterações ----------

    let alterado = false;

    function marcarAlteracao() {
        if (somenteLeitura) {
            return;
        }
        alterado = true;
        if (indicador) {
            indicador.textContent = 'Alterações não salvas';
        }
    }

    ['nodeCreated', 'nodeRemoved', 'nodeMoved', 'connectionCreated', 'connectionRemoved'].forEach((evento) => editor.on(evento, marcarAlteracao));

    window.addEventListener('beforeunload', (evento) => {
        if (alterado) {
            evento.preventDefault();
        }
    });

    async function salvar() {
        const botao = document.querySelector('[data-salvar-fluxograma]');
        botao.disabled = true;

        try {
            const resposta = await enviarRequisicao(raiz.dataset.urlSalvar, { metodo: 'PUT', corpo: { dados: editor.export() } });
            alterado = false;
            indicador.textContent = `Salvo às ${resposta.salvo_em}`;
            notificar(resposta.message);
        } catch (erro) {
            notificar(Object.values(erro.errosDeValidacao ?? {})[0]?.[0] ?? erro.message, 'erro');
        } finally {
            botao.disabled = false;
        }
    }

    // ---------- Adicionar elementos ----------

    let deslocamento = 0;

    function adicionar(tipo) {
        const definicao = TIPOS[tipo];
        // Posição visível no centro da área, compensando o deslocamento e o zoom do canvas.
        const escala = editor.zoom || 1;
        const x = (area.clientWidth / 2 - 80 - editor.canvas_x) / escala + deslocamento;
        const y = (area.clientHeight / 2 - 30 - editor.canvas_y) / escala + deslocamento;
        deslocamento = (deslocamento + 20) % 120;

        editor.addNode(tipo, definicao.entradas, definicao.saidas, x, y, tipo, { rotulo: definicao.rotulo }, htmlDoElemento(definicao.rotulo));
    }

    // ---------- Painel do elemento selecionado ----------

    const painel = raiz.querySelector('[data-painel-elemento]');
    const semSelecao = raiz.querySelector('[data-sem-selecao]');
    const campoRotulo = raiz.querySelector('[data-campo-rotulo]');
    const campoDocumento = raiz.querySelector('[data-campo-documento]');
    const campoProcesso = raiz.querySelector('[data-campo-processo]');
    const linkDoVinculo = raiz.querySelector('[data-abrir-vinculo]');
    let selecionado = null;

    function atualizarLinkDoVinculo(dados, tipo) {
        const chave = tipo === 'processo' ? 'processo' : 'documento';
        const id = Number(dados[`${chave}_id`]);
        const vinculo = (vinculos[chave] ?? []).find((opcao) => opcao.id === id);
        linkDoVinculo.classList.toggle('hidden', !vinculo);
        if (vinculo) {
            linkDoVinculo.href = vinculo.url;
            linkDoVinculo.textContent = `Abrir: ${vinculo.nome}`;
        }
    }

    function selecionar(id) {
        selecionado = id;
        const elemento = editor.getNodeFromId(id);
        const dados = elemento.data ?? {};
        semSelecao.classList.add('hidden');
        painel.classList.remove('hidden');
        campoRotulo.value = dados.rotulo ?? '';
        campoDocumento.value = dados.documento_id ?? '';
        campoProcesso.value = dados.processo_id ?? '';
        raiz.querySelector('[data-grupo-vinculo="documento"]').classList.toggle('hidden', elemento.name !== 'documento');
        raiz.querySelector('[data-grupo-vinculo="processo"]').classList.toggle('hidden', elemento.name !== 'processo');
        atualizarLinkDoVinculo(dados, elemento.name);
    }

    function limparSelecao() {
        selecionado = null;
        painel.classList.add('hidden');
        semSelecao.classList.remove('hidden');
    }

    function atualizarDados(alteracoes) {
        if (selecionado === null || somenteLeitura) {
            return;
        }
        const elemento = editor.getNodeFromId(selecionado);
        const dados = { ...(elemento.data ?? {}), ...alteracoes };
        editor.updateNodeDataFromId(selecionado, dados);

        const conteudo = area.querySelector(`#node-${selecionado} .rotulo-elemento`);
        if (conteudo) {
            conteudo.textContent = dados.rotulo ?? '';
        }
        atualizarLinkDoVinculo(dados, elemento.name);
        marcarAlteracao();
    }

    editor.on('nodeSelected', (id) => selecionar(id));
    editor.on('nodeUnselected', limparSelecao);
    editor.on('nodeRemoved', limparSelecao);

    campoRotulo.addEventListener('input', () => atualizarDados({ rotulo: campoRotulo.value.slice(0, 200) }));
    campoDocumento.addEventListener('change', () => atualizarDados({ documento_id: campoDocumento.value ? Number(campoDocumento.value) : null }));
    campoProcesso.addEventListener('change', () => atualizarDados({ processo_id: campoProcesso.value ? Number(campoProcesso.value) : null }));

    // ---------- Exportação ----------

    async function exportar(formato) {
        const conteudo = area.querySelector('.drawflow');
        const opcoes = {
            backgroundColor: getComputedStyle(area.parentElement).backgroundColor,
            width: Math.max(conteudo.scrollWidth, area.clientWidth),
            height: Math.max(conteudo.scrollHeight, area.clientHeight),
        };

        try {
            const url = formato === 'svg' ? await toSvg(area, opcoes) : await toPng(area, { ...opcoes, pixelRatio: 2 });
            baixar(url, `${raiz.dataset.nomeArquivo}.${formato}`);
        } catch {
            notificar('Não foi possível exportar o fluxograma.', 'erro');
        }
    }

    // ---------- Botões ----------

    document.addEventListener('click', (evento) => {
        const alvo = evento.target;

        const botaoAdicionar = alvo.closest('[data-adicionar-elemento]');
        if (botaoAdicionar && !somenteLeitura) {
            adicionar(botaoAdicionar.dataset.adicionarElemento);
            return;
        }

        if (alvo.closest('[data-remover-elemento]') && selecionado !== null && !somenteLeitura) {
            editor.removeNodeId(`node-${selecionado}`);
            return;
        }

        if (alvo.closest('[data-salvar-fluxograma]')) {
            salvar();
            return;
        }

        const botaoExportar = alvo.closest('[data-exportar-fluxograma]');
        if (botaoExportar) {
            exportar(botaoExportar.dataset.exportarFluxograma);
            return;
        }

        const botaoZoom = alvo.closest('[data-zoom]');
        if (botaoZoom) {
            ({ mais: () => editor.zoom_in(), menos: () => editor.zoom_out(), reiniciar: () => editor.zoom_reset() })[botaoZoom.dataset.zoom]();
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (!somenteLeitura && (evento.ctrlKey || evento.metaKey) && evento.key.toLowerCase() === 's') {
            evento.preventDefault();
            salvar();
        }
    });
}
