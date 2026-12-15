{{-- Navegação entre as áreas da documentação (cada área é uma visão dos documentos por tipo). --}}
@php
    $areaAtual = $area ?? null;
    $abas = ['' => 'Todos'];
    foreach (config('taskflow.documentacao.areas') as $chave => $definicao) {
        $abas[$chave] = $definicao['rotulo'];
    }
    $abas += App\Http\Requests\Documentacao\FiltroDocumentoRequest::AREAS_PESSOAIS;
@endphp
<nav class="mb-4 flex gap-1 overflow-x-auto border-b border-slate-200" aria-label="Áreas da documentação">
    @foreach ($abas as $chave => $rotulo)
        @php $ativa = (string) $areaAtual === (string) $chave; @endphp
        <a href="{{ route('documentacao.documentos.index', $chave === '' ? [] : ['area' => $chave]) }}"
           class="-mb-px border-b-2 px-3 py-2 text-sm whitespace-nowrap {{ $ativa ? 'border-slate-900 font-semibold text-slate-900' : 'border-transparent text-slate-600 hover:text-slate-900' }}"
           @if ($ativa) aria-current="page" @endif>{{ $rotulo }}</a>
    @endforeach
</nav>
