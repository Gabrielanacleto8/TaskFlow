{{-- Ícones SVG em traço (estilo outline). Uso: <x-icone nome="kanban" class="size-5" />. O traço padrão é 1.75; as telas redesenhadas usam traco="2". --}}
@props(['nome', 'traco' => '1.75'])

@php
    $caminhos = [
        'painel' => 'M3 13h8V3H3v10Zm0 8h8v-6H3v6Zm10 0h8V11h-8v10Zm0-18v6h8V3h-8Z',
        'kanban' => 'M4 4h4v16H4zM10 4h4v10h-4zM16 4h4v13h-4z',
        'tabela' => 'M3 5h18M3 10h18M3 15h18M3 20h18M8 5v15',
        'colunas' => 'M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2ZM9 3v18M15 3v18',
        'selecionar' => 'M9 11l3 3 8-8M20 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11',
        'empresa' => 'M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16M16 9h2a2 2 0 0 1 2 2v10M3 21h18M8 7h4M8 11h4M8 15h4',
        'usuarios' => 'M16 19v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1M9 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM22 19v-1a4 4 0 0 0-3-3.87M16 4.13a3 3 0 0 1 0 5.74',
        'sol' => 'M12 17a5 5 0 1 0 0-10 5 5 0 0 0 0 10ZM12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42',
        'lua' => 'M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z',
        'sair' => 'M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9',
        'mais' => 'M12 5v14M5 12h14',
        'editar' => 'M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5Z',
        'lixeira' => 'M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6',
        'concluir' => 'M20 6 9 17l-5-5',
        'reabrir' => 'M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5',
        'menu' => 'M4 6h16M4 12h16M4 18h16',
        'fechar' => 'M18 6 6 18M6 6l12 12',
        'alerta' => 'M12 9v4M12 17h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z',
        'calendario' => 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z',
        'filtro' => 'M22 3H2l8 9.46V19l4 2v-8.54L22 3Z',
        'pesquisar' => 'M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM21 21l-4.35-4.35',
        'ordenar' => 'M7 15l5 5 5-5M7 9l5-5 5 5',
        'recolher' => 'M11 17l-5-5 5-5M18 17l-5-5 5-5',
        'imagem' => 'M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2ZM8.5 10a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3ZM21 15l-5-5L5 21',
        'melhoria' => 'M23 6l-9.5 9.5-5-5L1 18M17 6h6v6',
        'correcao' => 'M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76Z',
        'treinamento' => 'M22 10 12 5 2 10l10 5 10-5ZM6 12v5c0 1.66 2.69 3 6 3s6-1.34 6-3v-5M22 10v6',
        'historico' => 'M12 7v5l3 2M3.05 11a9 9 0 1 1 .5 4M3 20v-5h5',
        'olho' => 'M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8ZM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z',
        // Central de Documentação
        'documento' => 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6ZM14 2v6h6M8 13h8M8 17h5',
        'documentos' => 'M15 3H8a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5ZM15 3v5h5M3 8v12a2 2 0 0 0 2 2h10',
        'livro' => 'M4 19.5A2.5 2.5 0 0 1 6.5 17H20M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z',
        'codigo' => 'M16 18l6-6-6-6M8 6l-6 6 6 6',
        'lampada' => 'M9 18h6M10 22h4M12 2a7 7 0 0 0-4 12.74V16h8v-1.26A7 7 0 0 0 12 2Z',
        'processo' => 'M4 6h6v4H4zM14 14h6v4h-6zM7 10v4a2 2 0 0 0 2 2h5M17 14v-4a2 2 0 0 0-2-2h-5',
        'fluxograma' => 'M9 3h6v4H9zM3 17h6v4H3zM15 17h6v4h-6zM12 7v5M6 17v-3h12v3',
        'modelo' => 'M4 4h16v6H4zM4 14h7v6H4zM15 14h5M15 18h5',
        'aprovacao' => 'M9 12l2 2 4-4M12 22c5.5-2 8-6 8-11V5l-8-3-8 3v6c0 5 2.5 9 8 11Z',
        'versoes' => 'M12 2 2 7l10 5 10-5-10-5ZM2 17l10 5 10-5M2 12l10 5 10-5',
        'etiqueta' => 'M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82ZM7 7h.01',
        'cadeado' => 'M5 11h14a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2ZM7 11V7a5 5 0 0 1 10 0v4',
        'globo' => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20ZM2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10Z',
        'estrela' => 'm12 2 3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2Z',
        'copiar' => 'M9 9h11a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-9a2 2 0 0 1-2-2V9ZM5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1',
        'arquivar' => 'M21 8v13H3V8M1 3h22v5H1zM10 12h4',
        'anexo' => 'm21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48',
        'link' => 'M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71',
        'baixar' => 'M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3',
        'enviar' => 'm22 2-7 20-4-9-9-4 20-7ZM22 2 11 13',
        'comparar' => 'M18 21V8a2 2 0 0 0-2-2h-5M15 9l-3-3 3-3M6 3v13a2 2 0 0 0 2 2h5M9 15l3 3-3 3',
        'seta-esquerda' => 'M19 12H5M12 19l-7-7 7-7',
        // Tela de Demandas (desenhos do lucide)
        'relogio' => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20ZM12 6v6l4 2',
        'pacote' => 'M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73ZM12 22V12M3.29 7 12 12l8.71-5M7.5 4.27l9 5.15',
        'setas-ordenar' => 'm21 16-4 4-4-4M17 20V4M3 8l4-4 4 4M7 4v16',
        'usuario' => 'M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z',
        'arrastar' => 'M9 5h.01M15 5h.01M9 12h.01M15 12h.01M9 19h.01M15 19h.01',
    ];
@endphp

<svg {{ $attributes->class(['size-5' => ! preg_match('/(^|\s)size-/', (string) $attributes->get('class')), 'shrink-0']) }} xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
     fill="none" stroke="currentColor" stroke-width="{{ $traco }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="{{ $caminhos[$nome] ?? '' }}" />
</svg>
