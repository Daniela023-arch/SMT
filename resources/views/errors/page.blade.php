<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f1f5f9">
    <title>{{ $errorCode }} · MULTIVERSE</title>
    <style>
        :root { color-scheme: light; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; color: #101828; background: #f1f5f9; }
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; display: grid; place-items: center; padding: 28px 18px; background: #f1f5f9; }
        main { width: min(100%, 720px); padding: clamp(28px, 6vw, 52px); border: 1px solid #dce4ee; border-radius: 22px; background: #fff; box-shadow: 0 12px 32px rgb(16 24 40 / 7%); }
        .brand { display: inline-flex; align-items: center; gap: 10px; margin-bottom: 8px; color: #101828; font-size: 15px; font-weight: 750; letter-spacing: -.025em; text-decoration: none; }
        .brand-mark { display: grid; width: 34px; height: 34px; place-items: center; border-radius: 50%; background: #4934df; color: white; font-size: 16px; }
        .error-scene { display: flex; align-items: center; justify-content: flex-start; min-width: 0; margin: 0 0 5px; }
        .error-number { position: relative; z-index: 1; margin: 0; color: #4934df; font-size: clamp(90px, 20vw, 150px); font-weight: 850; letter-spacing: -.08em; line-height: .9; }
        .error-cat { position: relative; z-index: 2; display: block; width: clamp(155px, 33vw, 235px); height: auto; margin-left: clamp(-68px, -9vw, -42px); filter: drop-shadow(0 10px 9px rgb(16 24 40 / 12%)); }
        .code { margin: 0 0 12px; color: #4934df; font-size: 13px; font-weight: 750; letter-spacing: .14em; }
        @media (max-width: 400px) { .error-number { font-size: 84px; } .error-cat { width: 155px; margin-left: -45px; } }
        h1 { margin: 0; font-size: clamp(27px, 5vw, 36px); line-height: 1.15; letter-spacing: -.04em; }
        .message { max-width: 470px; margin: 14px 0 0; color: #53647d; font-size: 16px; line-height: 1.65; }
        .actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 30px; }
        .button { min-height: 46px; display: inline-flex; align-items: center; justify-content: center; padding: 0 19px; border: 1px solid #ccd7e6; border-radius: 12px; color: #26364d; background: #fff; font: inherit; font-size: 14px; font-weight: 650; text-decoration: none; transition: background .15s ease, border-color .15s ease, transform .15s ease; }
        .button:hover { border-color: #aebed3; background: #f8fafc; transform: translateY(-1px); }
        .button-primary { border-color: #4934df; background: #4934df; color: #fff; }
        .button-primary:hover { border-color: #3927c7; background: #3927c7; }
        .help { margin: 28px 0 0; padding-top: 18px; border-top: 1px solid #e8edf3; color: #718096; font-size: 12px; }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; } }
    </style>
</head>
<body>
    <main>
        <a class="brand" href="{{ url('/') }}" aria-label="MULTIVERSE, ir al inicio">
            <span class="brand-mark" aria-hidden="true">M</span>
            <span>MULTIVERSE</span>
        </a>
        <div class="error-scene" aria-hidden="true"><p class="error-number">{{ $errorCode }}</p><img class="error-cat" src="{{ asset('images/gatito-error.png') }}" alt=""></div>
        <p class="code">ERROR {{ $errorCode }}</p>
        <h1>{{ $errorTitle }}</h1>
        <p class="message">{{ $errorMessage }}</p>
        <div class="actions">
            <a class="button button-primary" href="{{ url('/') }}">Ir al inicio</a>
            <a class="button" href="{{ url('/login') }}">Iniciar sesión</a>
        </div>
        <p class="help">Si el problema continúa, vuelve a intentarlo más tarde o contacta al administrador de tu espacio.</p>
    </main>
</body>
</html>
