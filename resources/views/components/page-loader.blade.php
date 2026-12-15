<div id="multiverse-page-loader" class="page-loader" aria-hidden="true">
    <div class="page-loader__content" role="status" aria-live="polite" aria-label="Cargando página">
        <span class="page-loader__wordmark">MULTIVERSE</span>
        <span class="page-loader__dots" aria-hidden="true">
            <span class="page-loader__circle"></span>
            <span class="page-loader__circle"></span>
            <span class="page-loader__circle"></span>
        </span>
        <span class="page-loader__label">Cargando</span>
    </div>
</div>


{{-- Dialog shared by existing wire:confirm actions, with the native confirmation as a fallback. --}}
<script>
(() => {
    if (window.multiverseConfirmDialogInstalled) return;
    window.multiverseConfirmDialogInstalled = true;
    let replaying = false;
    let activeDialog = null;

    document.addEventListener('click', (event) => {
        if (replaying || !(event.target instanceof Element)) return;
        const control = event.target.closest('[wire\\:confirm]');
        if (!control || control.disabled || !control.isConnected) return;
        // Keep Livewire's built-in behavior if the browser cannot display an accessible dialog.
        if (typeof HTMLDialogElement === 'undefined' || !HTMLDialogElement.prototype.showModal) return;

        event.preventDefault();
        event.stopImmediatePropagation();
        if (activeDialog) return;

        const dialog = document.createElement('dialog');
        activeDialog = dialog;
        dialog.setAttribute('aria-labelledby', 'multiverse-confirm-title');
        dialog.setAttribute('aria-describedby', 'multiverse-confirm-message');
        dialog.style.cssText = 'width:min(28rem,calc(100% - 2rem));max-width:28rem;padding:0;border:0;border-radius:22px;background:#fff;color:#101a33;box-shadow:0 24px 70px rgba(15,23,42,.3);font-family:inherit;';
        dialog.innerHTML = `<div style="padding:28px"><div style="display:flex;align-items:center;gap:14px"><span aria-hidden="true" style="display:grid;place-items:center;width:44px;height:44px;flex:none;border-radius:14px;background:#eef2ff;color:#4338ca;font-size:22px;font-weight:800">!</span><h2 id="multiverse-confirm-title" style="margin:0;font-size:1.125rem;font-weight:800;line-height:1.4">Confirmar acción</h2></div><p id="multiverse-confirm-message" style="margin:20px 0 0;color:#475569;font-size:.95rem;line-height:1.65;white-space:pre-line"></p><div style="display:flex;flex-wrap:wrap;justify-content:flex-end;gap:10px;margin-top:26px"><button type="button" data-confirm-cancel style="padding:11px 18px;border:1px solid #cbd5e1;border-radius:12px;background:#fff;color:#334155;font:inherit;font-size:.875rem;font-weight:700;cursor:pointer">Cancelar</button><button type="button" data-confirm-accept style="padding:11px 18px;border:1px solid #4338ca;border-radius:12px;background:#4338ca;color:white;font:inherit;font-size:.875rem;font-weight:700;cursor:pointer">Confirmar</button></div></div>`;
        dialog.querySelector('#multiverse-confirm-message').textContent = control.getAttribute('wire:confirm').replaceAll('\\n', '\n') || '¿Deseas continuar?';
        document.body.append(dialog);
        let accepted = false;
        const close = () => dialog.close();
        dialog.querySelector('[data-confirm-cancel]').addEventListener('click', close);
        dialog.querySelector('[data-confirm-accept]').addEventListener('click', () => { accepted = true; close(); });
        dialog.addEventListener('click', (click) => { if (click.target === dialog) close(); });
        dialog.addEventListener('close', () => {
            activeDialog = null;
            dialog.remove();
            if (!accepted || !control.isConnected || control.disabled) {
                if (control.isConnected) control.focus();
                return;
            }
            // Replay only this click; Livewire executes its original action once.
            const originalConfirm = control.__livewire_confirm;
            try {
                control.__livewire_confirm = (action) => action();
                replaying = true;
                control.click();
            } finally {
                replaying = false;
                control.__livewire_confirm = originalConfirm;
            }
        }, { once: true });
        dialog.showModal();
        dialog.querySelector('[data-confirm-cancel]').focus();
    }, true);

    document.addEventListener('livewire:navigating', () => { if (activeDialog?.open) activeDialog.close(); });
})();
</script>
<style>
    dialog[aria-labelledby="multiverse-confirm-title"]::backdrop { background: rgba(15, 23, 42, .58); backdrop-filter: blur(3px); }
    dialog[aria-labelledby="multiverse-confirm-title"] button:focus-visible { outline: 3px solid #818cf8; outline-offset: 3px; }
</style>
