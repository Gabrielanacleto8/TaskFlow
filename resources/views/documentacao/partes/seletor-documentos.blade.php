{{-- Lista de documentos com caixas de seleção e filtro rápido. Parâmetros: $documentosDisponiveis, $selecionados, $nome. --}}
@php $selecionados = array_map('intval', (array) $selecionados); @endphp
<fieldset>
    <legend class="rotulo-formulario">Documentos relacionados</legend>
    @if ($documentosDisponiveis->isEmpty())
        <p class="text-sm text-slate-500">Nenhum documento disponível.</p>
    @else
        <div class="max-h-56 space-y-1 overflow-y-auto rounded-lg border border-slate-200 p-2">
            @foreach ($documentosDisponiveis as $documentoDisponivel)
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="{{ $nome }}[]" value="{{ $documentoDisponivel->id }}" class="caixa-selecao" @checked(in_array($documentoDisponivel->id, $selecionados, true))>
                    <span class="truncate">{{ $documentoDisponivel->titulo }}</span>
                </label>
            @endforeach
        </div>
    @endif
    <x-erro-campo :campo="$nome" />
</fieldset>
