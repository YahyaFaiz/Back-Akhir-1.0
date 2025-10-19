<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>{{ $title ?? config('app.name') }}</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

@vite(['resources/css/app.css', 'resources/js/app.js'])

<!-- PWA Meta -->
<meta name="theme-color" content="#6777ef" />
<link rel="apple-touch-icon" href="/images/icons/icon-192x192.png">
<link rel="manifest" href="/manifest.json">


<script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>

@fluxAppearance
<script>
    localStorage.setItem('flux.appearance', 'light');
    document.documentElement.classList.remove('dark');
    document.body?.classList?.remove('dark');
</script>
