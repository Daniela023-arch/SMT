<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'MULTIVERSE') : config('app.name', 'MULTIVERSE') }}
</title>

<link rel="icon" href="/images/multiverse-eclipse.png?v=2" type="image/png">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance
