/**
 * Editor rico dos documentos (TipTap), com salvamento automático do rascunho.
 *
 * - O conteúdo é enviado em JSON (estrutura do editor) e em HTML; o servidor higieniza o HTML.
 * - Cada salvamento informa a revisão do rascunho: se outra janela salvou antes, o servidor
 *   responde 409 e nada é sobrescrito.
 * - Uma cópia local (localStorage) protege contra perda de conteúdo se a rede ou a sessão cair.
 */
import { Editor, Node, mergeAttributes } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import { TableKit } from '@tiptap/extension-table';
import Image from '@tiptap/extension-image';
import { Placeholder } from '@tiptap/extensions';
import { confirmar } from './confirmacao';
import { notificar } from './notificacoes';
import { enviarRequisicao } from './requisicao';

const TIPOS_DE_DESTAQUE = ['nota', 'aviso', 'importante', 'dica'];

/** Bloco de destaque (observação, aviso, importante, dica): <div class="destaque destaque-nota">. */
const Destaque = Node.create({
    name: 'destaque',
    group: 'block',
    content: 'block+',
    defining: true,

    addAttributes() {
        return {
            tipo: {
                default: 'nota',
                parseHTML: (elemento) => TIPOS_DE_DESTAQUE.find((tipo) => elemento.classList.contains(`destaque-${tipo}`)) ?? 'nota',
                renderHTML: () => ({}),
            },
        };
    },

    parseHTML() {
        return [{ tag: 'div.destaque' }];
    },

    renderHTML({ node, HTMLAttributes }) {
        return ['div', mergeAttributes(HTMLAttributes, { class: `destaque destaque-${node.attrs.tipo}` }), 0];
    },
});

function criarEditor(area, conteudoInicial) {
    return new Editor({
        element: area,
        content: conteudoInicial,
        extensions: [
            StarterKit.configure({
                heading: { levels: [1, 2, 3, 4] },
                link: {
                    openOnClick: false,
                    autolink: true,
                    protocols: ['http', 'https', 'mailto'],
                    HTMLAttributes: { rel: 'noopener noreferrer', target: null },
                },
            }),
            TableKit.configure({ table: { resizable: false } }),
            Image.configure({ inline: false, allowBase64: false }),
            Placeholder.configure({ placeholder: 'Comece a escrever. Use a barra acima para títulos, listas, tabelas, imagens e destaques.' }),
            Destaque,
        ],
    });
}

function lerConteudoInicial(raiz) {
    try {
        const json = JSON.parse(raiz.querySelector('[data-conteudo-inicial]')?.textContent || 'null');
        if (json && typeof json === 'object') {
            return json;
        }
    } catch {
        // Conteúdo estruturado inválido: usa o HTML já higienizado.
    }

    return raiz.querySelector('[data-html-inicial]')?.innerHTML ?? '';
}

export function inicializarEditorDeDocumento() {
    const raiz = document.querySelector('[data-editor-documento]');

    if (!raiz) {
        return;
    }

    const { urlSalvar, urlAnexos, urlBuscaDocumentos, chaveCopiaLocal } = raiz.dataset;
    // No cadastro de modelos não há rascunho: o conteúdo segue junto com o formulário.
    const modoModelo = raiz.dataset.modo === 'modelo';
    const intervalo = Number(raiz.dataset.intervalo) || 1500;
    const campoTitulo = document.querySelector('[data-titulo-documento]');
    const indicador = raiz.querySelector('[data-indicador-salvamento]');
    const ferramentasDeTabela = raiz.querySelector('[data-ferramentas-tabela]');

    let revisao = Number(raiz.dataset.revisao);
    let alteracoesPendentes = false;
    let salvando = false;
    let conflito = false;
    let temporizador = null;
    let tentativas = 0;

    const editor = criarEditor(raiz.querySelector('[data-area-editor]'), lerConteudoInicial(raiz));

    function exibirEstado(texto, tom = 'neutro') {
        indicador.textContent = texto;
        indicador.classList.toggle('text-red-700', tom === 'erro');
        indicador.classList.toggle('text-amber-700', tom === 'pendente');
        indicador.classList.toggle('text-slate-500', tom === 'neutro');
    }

    // ---------- Cópia local (proteção contra perda de conteúdo) ----------

    function guardarCopiaLocal() {
        try {
            localStorage.setItem(chaveCopiaLocal, JSON.stringify({
                revisao,
                titulo: campoTitulo.value,
                conteudo: editor.getJSON(),
                guardadaEm: Date.now(),
            }));
        } catch {
            // Armazenamento cheio ou bloqueado: segue sem a cópia local.
        }
    }

    function descartarCopiaLocal() {
        localStorage.removeItem(chaveCopiaLocal);
    }

    async function oferecerCopiaLocal() {
        let copia = null;
        try {
            copia = JSON.parse(localStorage.getItem(chaveCopiaLocal) || 'null');
        } catch {
            copia = null;
        }

        // Só vale a cópia feita sobre a mesma revisão do servidor (senão o servidor já tem algo mais novo).
        if (!copia || copia.revisao !== revisao || JSON.stringify(copia.conteudo) === JSON.stringify(editor.getJSON())) {
            descartarCopiaLocal();

            return;
        }

        const quando = new Date(copia.guardadaEm).toLocaleString('pt-BR');
        if (await confirmar(`Há alterações deste documento que não chegaram ao servidor (feitas em ${quando}). Recuperar essas alterações?`)) {
            campoTitulo.value = copia.titulo;
            editor.commands.setContent(copia.conteudo);
            agendarSalvamento();
        } else {
            descartarCopiaLocal();
        }
    }

    // ---------- Salvamento automático ----------

    function agendarSalvamento() {
        if (modoModelo) {
            alteracoesPendentes = true;

            return;
        }

        if (conflito) {
            return;
        }

        alteracoesPendentes = true;
        guardarCopiaLocal();
        exibirEstado('Alterações não salvas', 'pendente');
        clearTimeout(temporizador);
        temporizador = setTimeout(salvar, intervalo);
    }

    async function salvar() {
        if (salvando || conflito || !alteracoesPendentes) {
            return;
        }

        if (campoTitulo.value.trim() === '') {
            exibirEstado('Informe o título para salvar', 'erro');

            return;
        }

        salvando = true;
        alteracoesPendentes = false;
        exibirEstado('Salvando…');

        try {
            const resposta = await enviarRequisicao(urlSalvar, {
                metodo: 'PUT',
                corpo: {
                    titulo: campoTitulo.value,
                    conteudo: editor.getJSON(),
                    conteudo_html: editor.getHTML(),
                    revisao,
                },
            });

            revisao = resposta.revisao;
            tentativas = 0;
            exibirEstado(`Salvo às ${resposta.salvo_em}`);
            atualizarStatus(resposta);

            if (alteracoesPendentes) {
                guardarCopiaLocal();
                temporizador = setTimeout(salvar, intervalo);
            } else {
                descartarCopiaLocal();
            }
        } catch (erro) {
            alteracoesPendentes = true;

            if (erro.codigoHttp === 409 || erro.codigoHttp === 422 || erro.codigoHttp === 403) {
                // Conflito ou edição bloqueada: para de salvar e mantém a cópia local.
                conflito = erro.codigoHttp === 409 || erro.codigoHttp === 403;
                exibirEstado(erro.codigoHttp === 409 ? 'Conflito: recarregue a página' : 'Não foi possível salvar', 'erro');
                notificar(erro.message, 'erro');
            } else {
                // Falha de rede ou do servidor: tenta de novo com espera crescente.
                tentativas += 1;
                exibirEstado('Erro ao salvar — tentando novamente', 'erro');
                temporizador = setTimeout(salvar, Math.min(30000, intervalo * 2 ** tentativas));
            }
        } finally {
            salvando = false;
        }
    }

    function atualizarStatus(resposta) {
        const destino = raiz.querySelector('[data-status-documento] .selo');
        if (destino && resposta.status_rotulo) {
            destino.textContent = resposta.status_rotulo;
        }
    }

    editor.on('update', agendarSalvamento);
    campoTitulo?.addEventListener('input', agendarSalvamento);

    if (modoModelo) {
        indicador.textContent = '';
        const formulario = raiz.closest('form');
        // Antes do envio (assíncrono), o conteúdo do editor vai para os campos ocultos.
        formulario.addEventListener('submit', () => {
            formulario.querySelector('[name="conteudo"]').value = JSON.stringify(editor.getJSON());
            formulario.querySelector('[name="conteudo_html"]').value = editor.getHTML();
            alteracoesPendentes = false;
        }, { capture: true });
    }

    // Ctrl+S salva na hora.
    document.addEventListener('keydown', (evento) => {
        if (!modoModelo && (evento.ctrlKey || evento.metaKey) && evento.key.toLowerCase() === 's') {
            evento.preventDefault();
            clearTimeout(temporizador);
            salvar();
        }
    });

    window.addEventListener('beforeunload', (evento) => {
        if (alteracoesPendentes || salvando) {
            evento.preventDefault();
        }
    });

    // ---------- Imagens e anexos ----------

    async function enviarArquivos(arquivos) {
        const corpo = new FormData();
        [...arquivos].forEach((arquivo) => corpo.append('arquivos[]', arquivo));

        const resposta = await enviarRequisicao(urlAnexos, { metodo: 'POST', corpo });
        acrescentarNaListaDeAnexos(resposta.anexos);

        return resposta.anexos;
    }

    function acrescentarNaListaDeAnexos(anexos) {
        const lista = raiz.querySelector('[data-lista-anexos]');

        anexos.forEach((anexo) => {
            const item = document.createElement('li');
            item.className = 'flex items-center gap-2';
            const link = document.createElement('a');
            link.href = anexo.url;
            link.target = '_blank';
            link.rel = 'noopener';
            link.className = 'min-w-0 flex-1 truncate hover:underline';
            link.textContent = anexo.nome;
            const tamanho = document.createElement('span');
            tamanho.className = 'text-xs text-slate-500';
            tamanho.textContent = anexo.tamanho;
            item.append(link, tamanho);
            lista.append(item);
        });
    }

    const seletorDeImagem = raiz.querySelector('[data-seletor-imagem]');
    seletorDeImagem?.addEventListener('change', async () => {
        if (!seletorDeImagem.files.length) {
            return;
        }

        try {
            const [anexo] = await enviarArquivos(seletorDeImagem.files);
            editor.chain().focus().setImage({ src: anexo.url, alt: anexo.nome }).run();
        } catch (erro) {
            notificar(Object.values(erro.errosDeValidacao ?? {})[0]?.[0] ?? erro.message, 'erro');
        } finally {
            seletorDeImagem.value = '';
        }
    });

    raiz.querySelector('[data-enviar-anexos]')?.addEventListener('change', async (evento) => {
        const campo = evento.target;
        if (!campo.files.length) {
            return;
        }

        try {
            const anexos = await enviarArquivos(campo.files);
            notificar(anexos.length === 1 ? 'Anexo enviado.' : `${anexos.length} anexos enviados.`);
        } catch (erro) {
            notificar(Object.values(erro.errosDeValidacao ?? {})[0]?.[0] ?? erro.message, 'erro');
        } finally {
            campo.value = '';
        }
    });

    // ---------- Link para outro documento ----------

    const dialogoDeLink = document.querySelector('[data-dialogo-link-documento]');
    const buscaDeLink = dialogoDeLink.querySelector('[data-busca-link-documento]');
    const resultadosDeLink = dialogoDeLink.querySelector('[data-resultados-link-documento]');
    let temporizadorDaBusca = null;

    async function buscarDocumentos() {
        const url = new URL(urlBuscaDocumentos, window.location.origin);
        url.searchParams.set('termo', buscaDeLink.value.trim());

        try {
            const { documentos } = await enviarRequisicao(url.href);
            resultadosDeLink.replaceChildren(...documentos.map((documento) => {
                const item = document.createElement('li');
                const botao = document.createElement('button');
                botao.type = 'button';
                botao.className = 'block w-full px-2 py-2 text-left text-sm hover:bg-slate-50';
                botao.textContent = documento.titulo;
                const tipo = document.createElement('span');
                tipo.className = 'block text-xs text-slate-500';
                tipo.textContent = documento.tipo;
                botao.append(tipo);
                botao.addEventListener('click', () => {
                    inserirLink(documento.url, documento.titulo);
                    dialogoDeLink.close();
                });
                item.append(botao);

                return item;
            }));

            if (!documentos.length) {
                const vazio = document.createElement('li');
                vazio.className = 'px-2 py-3 text-sm text-slate-500';
                vazio.textContent = 'Nenhum documento encontrado.';
                resultadosDeLink.replaceChildren(vazio);
            }
        } catch (erro) {
            notificar(erro.message, 'erro');
        }
    }

    function inserirLink(href, textoPadrao) {
        const { empty } = editor.state.selection;

        if (empty) {
            editor.chain().focus().insertContent({ type: 'text', text: textoPadrao, marks: [{ type: 'link', attrs: { href } }] }).run();
        } else {
            editor.chain().focus().extendMarkRange('link').setLink({ href }).run();
        }
    }

    buscaDeLink.addEventListener('input', () => {
        clearTimeout(temporizadorDaBusca);
        temporizadorDaBusca = setTimeout(buscarDocumentos, 250);
    });
    dialogoDeLink.querySelector('[data-fechar-dialogo]').addEventListener('click', () => dialogoDeLink.close());

    // ---------- Barra de ferramentas ----------

    const comandos = {
        negrito: () => editor.chain().focus().toggleBold().run(),
        italico: () => editor.chain().focus().toggleItalic().run(),
        sublinhado: () => editor.chain().focus().toggleUnderline().run(),
        tachado: () => editor.chain().focus().toggleStrike().run(),
        'titulo-2': () => editor.chain().focus().toggleHeading({ level: 2 }).run(),
        'titulo-3': () => editor.chain().focus().toggleHeading({ level: 3 }).run(),
        paragrafo: () => editor.chain().focus().setParagraph().run(),
        lista: () => editor.chain().focus().toggleBulletList().run(),
        'lista-numerada': () => editor.chain().focus().toggleOrderedList().run(),
        citacao: () => editor.chain().focus().toggleBlockquote().run(),
        codigo: () => editor.chain().focus().toggleCodeBlock().run(),
        separador: () => editor.chain().focus().setHorizontalRule().run(),
        tabela: () => editor.chain().focus().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run(),
        'tabela-linha': () => editor.chain().focus().addRowAfter().run(),
        'tabela-coluna': () => editor.chain().focus().addColumnAfter().run(),
        'tabela-remover-linha': () => editor.chain().focus().deleteRow().run(),
        'tabela-remover-coluna': () => editor.chain().focus().deleteColumn().run(),
        'tabela-remover': () => editor.chain().focus().deleteTable().run(),
        imagem: () => seletorDeImagem?.click(),
        desfazer: () => editor.chain().focus().undo().run(),
        refazer: () => editor.chain().focus().redo().run(),
        link: () => {
            const atual = editor.getAttributes('link').href ?? 'https://';
            const endereco = window.prompt('Endereço do link (deixe vazio para remover):', atual);
            if (endereco === null) {
                return;
            }
            if (endereco.trim() === '') {
                editor.chain().focus().extendMarkRange('link').unsetLink().run();
            } else if (/^(https?:|mailto:)/i.test(endereco.trim())) {
                inserirLink(endereco.trim(), endereco.trim());
            } else {
                notificar('Use um endereço começando com http://, https:// ou mailto:.', 'erro');
            }
        },
        'link-documento': () => {
            buscaDeLink.value = '';
            dialogoDeLink.showModal();
            buscarDocumentos();
        },
    };

    TIPOS_DE_DESTAQUE.forEach((tipo) => {
        comandos[`destaque-${tipo}`] = () => {
            if (editor.isActive('destaque', { tipo })) {
                editor.chain().focus().lift('destaque').run();
            } else if (editor.isActive('destaque')) {
                editor.chain().focus().updateAttributes('destaque', { tipo }).run();
            } else {
                editor.chain().focus().wrapIn('destaque', { tipo }).run();
            }
        };
    });

    const estadosAtivos = {
        negrito: () => editor.isActive('bold'),
        italico: () => editor.isActive('italic'),
        sublinhado: () => editor.isActive('underline'),
        tachado: () => editor.isActive('strike'),
        'titulo-2': () => editor.isActive('heading', { level: 2 }),
        'titulo-3': () => editor.isActive('heading', { level: 3 }),
        lista: () => editor.isActive('bulletList'),
        'lista-numerada': () => editor.isActive('orderedList'),
        citacao: () => editor.isActive('blockquote'),
        codigo: () => editor.isActive('codeBlock'),
        link: () => editor.isActive('link'),
    };
    TIPOS_DE_DESTAQUE.forEach((tipo) => {
        estadosAtivos[`destaque-${tipo}`] = () => editor.isActive('destaque', { tipo });
    });

    const botoes = raiz.querySelectorAll('[data-comando]');

    function atualizarBarra() {
        botoes.forEach((botao) => {
            const estado = estadosAtivos[botao.dataset.comando];
            if (estado) {
                botao.setAttribute('aria-pressed', estado() ? 'true' : 'false');
            }
        });
        ferramentasDeTabela.classList.toggle('hidden', !editor.isActive('table'));
        ferramentasDeTabela.classList.toggle('flex', editor.isActive('table'));
    }

    raiz.querySelector('[role="toolbar"]').addEventListener('click', (evento) => {
        const botao = evento.target.closest('[data-comando]');
        if (botao) {
            comandos[botao.dataset.comando]?.();
        }
    });

    editor.on('selectionUpdate', atualizarBarra);
    editor.on('transaction', atualizarBarra);
    atualizarBarra();

    if (!modoModelo) {
        oferecerCopiaLocal();
    }
}
