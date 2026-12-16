<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>Arropa</title>
<meta name="theme-color" content="#10294a">
<link rel="manifest" href="/manifest.json"><link rel="icon" type="image/svg+xml" href="/icons/logo.svg"><link rel="apple-touch-icon" href="/icons/icon-192.png">
<link rel="stylesheet" href="/intro.css">
<link rel="preload" href="/intro.js" as="script">
@vite(['resources/css/app.css', 'resources/js/app.js'])
@inertiaHead
</head>
<body class="{{ auth()->check() ? 'logged' : '' }}">
@include('preloader')
@inertia
@include('intro')

</body></html>
