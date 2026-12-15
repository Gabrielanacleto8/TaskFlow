{{-- Espaço para a mensagem de erro de um campo, preenchido pelo servidor ou pelo JavaScript. --}}
@props(['campo'])

<p class="mensagem-erro" data-erro-para="{{ $campo }}">@error($campo){{ $message }}@enderror</p>
