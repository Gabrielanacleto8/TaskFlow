<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex, nofollow">
{{-- Inter: fonte das telas redesenhadas (classe .ds). --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap">
<link rel="icon" href="{{ asset('logo.svg') }}" type="image/svg+xml">
<title>@hasSection('titulo')@yield('titulo') · @endif{{ config('app.name') }}</title>
<script nonce="{{ Illuminate\Support\Facades\Vite::cspNonce() }}">
    // Aplica o tema salvo antes da renderização, evitando o "piscar" de cores.
    // Sem escolha salva, segue o tema do aparelho (data-theme="system").
    document.documentElement.dataset.theme = localStorage.getItem('tema') ?? 'system';
    // Menu lateral recolhido (só ícones) em telas grandes, conforme a última escolha.
    document.documentElement.dataset.menuRecolhido = localStorage.getItem('menu-recolhido') === 'true' ? 'true' : 'false';
</script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
