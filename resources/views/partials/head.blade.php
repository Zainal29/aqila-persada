<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
@stack('meta')

@php
    $aqilaAppName = (string) config('app.name', 'Aqila Persada');
    $aqilaSectionTitle = trim((string) $__env->yieldContent('title'));
    $aqilaPageTitle = $aqilaSectionTitle !== ''
        ? html_entity_decode($aqilaSectionTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8')
        : (filled($title ?? null) ? trim((string) $title) : '');
    $aqilaTitleHasBrand = $aqilaPageTitle !== '' && (
        str_contains(mb_strtolower($aqilaPageTitle), mb_strtolower($aqilaAppName))
        || str_contains(mb_strtolower($aqilaPageTitle), 'aqila persada')
    );
@endphp
<title>{{ $aqilaPageTitle === '' ? $aqilaAppName : ($aqilaTitleHasBrand ? $aqilaPageTitle : $aqilaPageTitle.' - '.$aqilaAppName) }}</title>

<link rel="icon" href="/favicon.ico?v=2" sizes="any">
<link rel="icon" href="/favicon.png?v=2" type="image/png" sizes="64x64">
<link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
@stack('head')
<script>
    document.documentElement.classList.remove('dark');
    try {
        window.localStorage.removeItem('flux.appearance');
        window.localStorage.removeItem('aqila.appearance.initialized');
    } catch {}
</script>