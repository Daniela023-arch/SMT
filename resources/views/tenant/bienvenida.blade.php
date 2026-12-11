<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f3ff"><title>¡Bienvenido! · MULTIVERSE</title>
    <link rel="icon" href="{{ asset('images/multiverse-eclipse.png') }}" type="image/png">
    <style>
        *{box-sizing:border-box} body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;font-family:ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:#14142e;background:radial-gradient(circle at top,#e9ddff,#f7f8ff 55%,#eef2ff)}
        main{width:min(100%,700px);overflow:hidden;border:1px solid #e6e0fa;border-radius:28px;background:white;box-shadow:0 24px 70px #40328a1a;text-align:center;padding:clamp(24px,6vw,48px)}
        .eyebrow{margin:0;color:#6d3fe3;font-size:12px;font-weight:800;letter-spacing:.18em;text-transform:uppercase}.cat{display:block;width:min(100%,270px);height:auto;margin:8px auto 2px;filter:drop-shadow(0 12px 15px #38236c20)}
        h1{margin:0;font-size:clamp(30px,7vw,44px);line-height:1.12;letter-spacing:-.04em} .message{max-width:500px;margin:14px auto 0;color:#5d6780;font-size:16px;line-height:1.65}.confirmed{display:inline-flex;align-items:center;gap:8px;margin:22px 0 0;border-radius:999px;padding:9px 15px;background:#e9fbf2;color:#087b51;font-size:13px;font-weight:750}.dot{width:8px;height:8px;border-radius:50%;background:#0aaf72}
        .button{display:inline-flex;align-items:center;justify-content:center;gap:10px;min-height:50px;margin-top:24px;padding:0 24px;border-radius:14px;background:#5134e8;color:white;font-size:15px;font-weight:750;text-decoration:none;transition:background .15s}.button:hover{background:#3f27c8}.button:focus-visible{outline:3px solid #b5a5ff;outline-offset:4px}.hint{margin:18px 0 0;color:#77829a;font-size:12px;line-height:1.5}
    </style>
</head>
<body>
    <main>
        <p class="eyebrow">¡Tu espacio está listo!</p>
        <img class="cat" src="{{ asset('images/gatito-bienvenida.png') }}" alt="Gatito celebrando la activación">
        <h1>¡Bienvenido a MULTIVERSE!</h1>
        <p class="message">Tu pago fue confirmado y <strong>{{ $tenant->nombre }}</strong> ya está listo para comenzar. Ahora puedes entrar y administrar tu negocio.</p>
        <p class="confirmed"><span class="dot" aria-hidden="true"></span> Pago confirmado · Espacio activo</p><br>
        <a class="button" href="{{ route('dashboard') }}">Entrar a mi negocio <span aria-hidden="true">→</span></a>
        <p class="hint">Puedes comenzar a registrar productos y trabajar con tu equipo.</p>
    </main>
</body>
</html>