<!DOCTYPE html>
<html lang="id" data-theme="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <script>
            try {
                var savedTheme = localStorage.getItem('masda_theme');
                document.documentElement.dataset.theme = savedTheme === 'light' ? 'light' : 'dark';
            } catch (e) {
                document.documentElement.dataset.theme = 'dark';
            }
        </script>
        @php
            $seoData = $seo ?? null;
            $pageTitle = $seoData['title'] ?? config('app.name', 'MAS DAAA JEMBER');
            $robots = $seoData['robots'] ?? 'noindex, nofollow';
        @endphp
        <title inertia>{{ $pageTitle }}</title>
        <meta name="robots" content="{{ $robots }}">
        @if ($seoData)
            <meta head-key="description" name="description" content="{{ $seoData['description'] }}">
            <link head-key="canonical" rel="canonical" href="{{ $seoData['canonical'] }}">

            <meta head-key="og:type" property="og:type" content="{{ $seoData['type'] }}">
            <meta head-key="og:site_name" property="og:site_name" content="{{ $seoData['siteName'] }}">
            <meta head-key="og:locale" property="og:locale" content="id_ID">
            <meta head-key="og:title" property="og:title" content="{{ $seoData['title'] }}">
            <meta head-key="og:description" property="og:description" content="{{ $seoData['description'] }}">
            <meta head-key="og:url" property="og:url" content="{{ $seoData['canonical'] }}">
            <meta head-key="og:image" property="og:image" content="{{ $seoData['image'] }}">

            <meta head-key="twitter:card" name="twitter:card" content="summary_large_image">
            <meta head-key="twitter:title" name="twitter:title" content="{{ $seoData['title'] }}">
            <meta head-key="twitter:description" name="twitter:description" content="{{ $seoData['description'] }}">
            <meta head-key="twitter:image" name="twitter:image" content="{{ $seoData['image'] }}">

            @foreach ($seoData['schemas'] ?? [] as $schema)
                <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
            @endforeach
        @endif
        <link rel="icon" type="image/png" href="/favicon.png">
        <link rel="icon" href="/favicon.ico" sizes="any">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @inertiaHead
    </head>
    <body class="bg-canvas font-sans text-ink antialiased">
        @inertia
    </body>
</html>
