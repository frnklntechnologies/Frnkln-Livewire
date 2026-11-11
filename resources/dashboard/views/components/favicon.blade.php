{{--
    Favicon do painel: usa o favicon enviado em Configurações → Tema → Logo & Favicon (theme.favicon)
    e cai nos ícones padrão do sistema quando nenhum foi enviado.
--}}
@php
    $uploadedFavicon = trim((string) \App\Models\Setting::getValue('theme.favicon'));

    if ($uploadedFavicon !== '' && ! preg_match('#^(https?:)?//|^data:image/#i', $uploadedFavicon)) {
        $uploadedFavicon = match (true) {
            str_starts_with($uploadedFavicon, '/') => url($uploadedFavicon),
            str_starts_with($uploadedFavicon, 'storage/') => asset($uploadedFavicon),
            default => asset('storage/'.ltrim($uploadedFavicon, '/')),
        };
    }
@endphp

@if ($uploadedFavicon !== '')
    <link rel="icon" href="{{ $uploadedFavicon }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ $uploadedFavicon }}">
@else
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
@endif
