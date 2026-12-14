<div class="caja-pausa-wrap">
    <style>
        .caja-pausa-wrap { display:flex; justify-content:center; padding:clamp(1rem, 4vh, 2.5rem) 1rem; }
        .caja-pausa-card { width:100%; max-width:460px; overflow:hidden; border:1px solid #dbe5f1; border-radius:24px; background:#fff; box-shadow:0 16px 40px -24px rgba(15,23,42,.28), 0 2px 7px rgba(15,23,42,.04); }
        .caja-pausa-hero { position:relative; overflow:hidden; padding:20px 24px 0; text-align:center; background:linear-gradient(180deg,#eff6ff 0%,#f8fbff 75%,#fff 100%); }
        .caja-pausa-badge { display:inline-flex; align-items:center; gap:7px; padding:7px 11px; border-radius:999px; background:#fff; color:#1d4ed8; font-size:12px; font-weight:700; box-shadow:0 1px 4px rgba(30,64,175,.1); }
        .caja-pausa-dot { width:7px; height:7px; border-radius:50%; background:#3b82f6; }
        .caja-pausa-image { height:150px; max-width:290px; margin:0 auto; overflow:hidden; }
        .caja-pausa-image img { display:block; width:100%; height:auto; margin-top:-67px; }
        .caja-pausa-body { padding:6px 28px 28px; }
        .caja-pausa-title { margin:0; color:#0f172a; font-size:26px; font-weight:800; letter-spacing:-.03em; line-height:1.2; text-align:center; }
        .caja-pausa-description { margin:10px auto 0; max-width:350px; color:#52647d; font-size:14px; line-height:1.6; text-align:center; }
        .caja-pausa-note { display:flex; align-items:flex-start; gap:10px; margin-top:20px; padding:12px 14px; border:1px solid #dbeafe; border-radius:14px; background:#f5f9ff; color:#31517d; font-size:12px; line-height:1.5; }
        .caja-pausa-note svg { flex:none; width:18px; height:18px; color:#2563eb; }
        .caja-pausa-form { margin-top:22px; }
        .caja-pausa-label { display:block; margin-bottom:8px; color:#1e293b; font-size:13px; font-weight:700; }
        .caja-pausa-input-wrap { position:relative; }
        .caja-pausa-input { display:block; width:100%; min-height:48px; border:1px solid #cbd5e1; border-radius:13px; background:#fff; padding:12px 76px 12px 14px; color:#0f172a; font-size:15px; outline:none; }
        .caja-pausa-input:focus { border-color:#3b82f6; box-shadow:0 0 0 3px rgba(59,130,246,.15); }
        .caja-pausa-toggle { position:absolute; top:50%; right:12px; transform:translateY(-50%); border:0; background:transparent; color:#315ea8; font-size:12px; font-weight:700; cursor:pointer; }
        .caja-pausa-error { margin-top:8px; color:#be123c; font-size:13px; }
        .caja-pausa-submit { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; min-height:48px; margin-top:16px; border:0; border-radius:13px; background:#1d4ed8; color:#fff; font-size:14px; font-weight:700; cursor:pointer; transition:background .15s; }
        .caja-pausa-submit:hover { background:#1e40af; }
        .caja-pausa-submit:disabled { cursor:wait; opacity:.6; }
        .caja-pausa-submit svg { width:17px; height:17px; }
        .dark .caja-pausa-card { border-color:#334155; background:#0f172a; }
        .dark .caja-pausa-hero { background:linear-gradient(180deg,#172b4a 0%,#0f172a 100%); }
        .dark .caja-pausa-badge { background:#1e293b; color:#93c5fd; }
        .dark .caja-pausa-title, .dark .caja-pausa-label { color:#f8fafc; }
        .dark .caja-pausa-description { color:#cbd5e1; }
        .dark .caja-pausa-note { border-color:#1e3a5f; background:#14233a; color:#bfdbfe; }
        .dark .caja-pausa-input { border-color:#475569; background:#020617; color:#fff; }
        .dark .caja-pausa-toggle { color:#93c5fd; }
        .dark .caja-pausa-error { color:#fda4af; }
        @media (max-width:480px) { .caja-pausa-wrap { padding:16px 0; } .caja-pausa-body { padding:4px 20px 22px; } .caja-pausa-title { font-size:24px; } }
    </style>

    <section aria-labelledby="caja-pausada-titulo" class="caja-pausa-card">
        <div class="caja-pausa-hero">
            <span class="caja-pausa-badge"><span class="caja-pausa-dot" aria-hidden="true"></span> Punto de venta</span>
            <div class="caja-pausa-image" aria-hidden="true">
                <img src="{{ asset('images/gatito-caja-pausada.png') }}" alt="">
            </div>
        </div>
        <div class="caja-pausa-body">
            <h1 id="caja-pausada-titulo" class="caja-pausa-title">Tu caja está en pausa</h1>
            <p class="caja-pausa-description">Tómate un momento. Cuando estés listo, ingresa tu contraseña para continuar.</p>
            <div class="caja-pausa-note">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3 4 7v5c0 5 3.5 8 8 9 4.5-1 8-4 8-9V7l-8-4Z"/><path d="m9 12 2 2 4-4"/></svg>
                <span>Tu turno sigue abierto y tu carrito está guardado.</span>
            </div>
            <form class="caja-pausa-form" x-data="{ mostrar: false }" data-no-page-loader
                x-on:submit.prevent="const clave = $refs.clave.value; $refs.clave.value = ''; mostrar = false; $wire.reanudarCaja(clave)">
                <label for="clave-reanudar-caja" class="caja-pausa-label">Tu contraseña</label>
                <div class="caja-pausa-input-wrap">
                    <input id="clave-reanudar-caja" x-ref="clave" x-bind:type="mostrar ? 'text' : 'password'" type="password" autocomplete="current-password" required maxlength="255" placeholder="Ingresa tu contraseña" class="caja-pausa-input" @error('reanudarCaja') aria-invalid="true" aria-describedby="error-reanudar-caja" @enderror>
                    <button type="button" class="caja-pausa-toggle" x-on:click="mostrar = !mostrar" x-text="mostrar ? 'Ocultar' : 'Mostrar'" x-bind:aria-label="mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña'"></button>
                </div>
                @error('reanudarCaja')
                    <p id="error-reanudar-caja" role="alert" class="caja-pausa-error">{{ $message }}</p>
                @enderror
                <button type="submit" wire:loading.attr="disabled" wire:target="reanudarCaja" class="caja-pausa-submit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M8 5v14l11-7L8 5Z"/></svg>
                    <span wire:loading.remove wire:target="reanudarCaja">Reanudar caja</span>
                    <span wire:loading wire:target="reanudarCaja">Verificando…</span>
                </button>
            </form>
        </div>
    </section>
</div>
