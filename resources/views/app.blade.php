<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f5f7f6">
    <title>{{ config('app.name') }}</title>

    {{-- PWA: instalación en Android/Chrome (manifest) e iPhone (etiquetas apple) --}}
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" sizes="192x192" href="/iconos/icono-192.png">
    <link rel="apple-touch-icon" href="/iconos/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-title" content="Glucosa">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-fondo text-tinta antialiased">
    <div id="app"></div>
</body>
</html>
