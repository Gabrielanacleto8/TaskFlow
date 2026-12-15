/**
 * Campo de imagens do formulário de demanda: selecionar, arrastar e soltar ou colar (Ctrl+V),
 * com pré-visualização e opção de remover antes de enviar. A validação definitiva é do backend.
 */

const urlsDePrevia = new WeakMap();

function ehImagem(arquivo) {
    return arquivo.type.startsWith('image/');
}

/**
 * O input de arquivo não aceita edição direta: monta-se um DataTransfer com a nova lista.
 */
function definirArquivos(entrada, arquivos) {
    const transferencia = new DataTransfer();
    arquivos.forEach((arquivo) => transferencia.items.add(arquivo));
    entrada.files = transferencia.files;
    exibirPrevia(entrada);
}

function adicionarArquivos(entrada, novosArquivos) {
    const imagens = [...novosArquivos].filter(ehImagem);

    if (imagens.length > 0) {
        definirArquivos(entrada, [...entrada.files, ...imagens]);
    }
}

function exibirPrevia(entrada) {
    const lista = entrada.form?.querySelector('[data-previa-imagens]');

    if (!lista) {
        return;
    }

    (urlsDePrevia.get(lista) ?? []).forEach((url) => URL.revokeObjectURL(url));
    const urls = [];
    lista.replaceChildren();

    [...entrada.files].forEach((arquivo, indice) => {
        const url = URL.createObjectURL(arquivo);
        urls.push(url);

        const item = document.createElement('li');
        item.className = 'group/previa relative aspect-square overflow-hidden rounded-lg border border-slate-200 bg-slate-50';

        const imagem = document.createElement('img');
        imagem.src = url;
        imagem.alt = arquivo.name;
        imagem.title = arquivo.name;
        imagem.className = 'size-full object-cover';

        const botaoRemover = document.createElement('button');
        botaoRemover.type = 'button';
        botaoRemover.className = 'absolute top-1 right-1 flex size-6 cursor-pointer items-center justify-center rounded-full bg-black/60 text-sm text-[#fff] hover:bg-black/80';
        botaoRemover.setAttribute('aria-label', `Remover ${arquivo.name}`);
        botaoRemover.textContent = '×';
        botaoRemover.addEventListener('click', () => {
            definirArquivos(entrada, [...entrada.files].filter((_, posicao) => posicao !== indice));
        });

        item.append(imagem, botaoRemover);
        lista.appendChild(item);
    });

    urlsDePrevia.set(lista, urls);
}

export function inicializarImagens() {
    document.addEventListener('change', (evento) => {
        if (evento.target.matches('[data-entrada-imagens]')) {
            exibirPrevia(evento.target);
        }
    });

    // Colar um print (Ctrl+V) em qualquer ponto do formulário aberto.
    document.addEventListener('paste', (evento) => {
        const entrada = document.querySelector('[data-modal][open] [data-entrada-imagens], main [data-entrada-imagens]');
        const arquivos = [...(evento.clipboardData?.files ?? [])].filter(ehImagem);

        if (entrada && arquivos.length > 0) {
            evento.preventDefault();
            adicionarArquivos(entrada, arquivos);
        }
    });

    document.addEventListener('dragover', (evento) => {
        const area = evento.target.closest?.('[data-area-imagens]');

        if (area) {
            evento.preventDefault();
            area.dataset.arrastando = 'true';
        }
    });

    document.addEventListener('dragleave', (evento) => {
        evento.target.closest?.('[data-area-imagens]')?.removeAttribute('data-arrastando');
    });

    document.addEventListener('drop', (evento) => {
        const area = evento.target.closest?.('[data-area-imagens]');

        if (area) {
            evento.preventDefault();
            area.removeAttribute('data-arrastando');
            const entrada = document.getElementById(area.htmlFor);
            adicionarArquivos(entrada, evento.dataTransfer.files);
        }
    });
}
