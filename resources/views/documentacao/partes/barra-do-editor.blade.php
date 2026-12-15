{{-- Barra de ferramentas do editor de documentos e modelos. Parâmetro: $comImagem. --}}
@php
    $botoes = [
        ['negrito', 'N', 'Negrito (Ctrl+B)', 'font-bold'],
        ['italico', 'I', 'Itálico (Ctrl+I)', 'italic'],
        ['sublinhado', 'S', 'Sublinhado (Ctrl+U)', 'underline'],
        ['tachado', 'T', 'Tachado', 'line-through'],
        null,
        ['titulo-2', 'T1', 'Título de seção', 'font-semibold'],
        ['titulo-3', 'T2', 'Subtítulo', 'font-semibold'],
        ['paragrafo', '¶', 'Texto normal', ''],
        null,
        ['lista', '•', 'Lista com marcadores', ''],
        ['lista-numerada', '1.', 'Lista numerada', ''],
        ['citacao', '❝', 'Citação', ''],
        ['codigo', '</>', 'Bloco de código', 'font-mono text-xs'],
        ['separador', '—', 'Separador', ''],
        null,
        ['link', 'Link', 'Link externo', ''],
        ['link-documento', 'Doc', 'Link para outro documento', ''],
        $comImagem ? ['imagem', 'Imagem', 'Inserir imagem', ''] : false,
        ['tabela', 'Tabela', 'Inserir tabela 3×3', ''],
        null,
        ['destaque-nota', 'Nota', 'Bloco de observação', ''],
        ['destaque-aviso', 'Aviso', 'Bloco de aviso', ''],
        ['destaque-importante', 'Importante', 'Bloco importante', ''],
        ['destaque-dica', 'Dica', 'Bloco de dica', ''],
        null,
        ['desfazer', '↶', 'Desfazer (Ctrl+Z)', ''],
        ['refazer', '↷', 'Refazer (Ctrl+Shift+Z)', ''],
    ];
@endphp
<div class="sticky top-14 z-10 mb-3 flex flex-wrap items-center gap-1 rounded-lg border border-slate-200 bg-white p-1 shadow-xs lg:top-2" role="toolbar" aria-label="Formatação">
    @foreach ($botoes as $botao)
        @if ($botao === false)
            @continue
        @elseif ($botao === null)
            <span class="mx-1 h-5 w-px bg-slate-200" aria-hidden="true"></span>
        @else
            <button type="button" class="botao-ferramenta {{ $botao[3] }}" data-comando="{{ $botao[0] }}" title="{{ $botao[2] }}" aria-label="{{ $botao[2] }}">{{ $botao[1] }}</button>
        @endif
    @endforeach
    <span class="hidden items-center gap-1" data-ferramentas-tabela>
        <span class="mx-1 h-5 w-px bg-slate-200" aria-hidden="true"></span>
        <button type="button" class="botao-ferramenta" data-comando="tabela-linha" title="Adicionar linha abaixo">+ Linha</button>
        <button type="button" class="botao-ferramenta" data-comando="tabela-coluna" title="Adicionar coluna à direita">+ Coluna</button>
        <button type="button" class="botao-ferramenta" data-comando="tabela-remover-linha" title="Remover linha">− Linha</button>
        <button type="button" class="botao-ferramenta" data-comando="tabela-remover-coluna" title="Remover coluna">− Coluna</button>
        <button type="button" class="botao-ferramenta text-red-700" data-comando="tabela-remover" title="Remover tabela">Remover tabela</button>
    </span>
    <span class="ml-auto flex items-center gap-1.5 px-2 text-xs text-slate-500" data-indicador-salvamento role="status" aria-live="polite">Sem alterações</span>
</div>
