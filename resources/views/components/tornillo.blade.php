@props(['publico' => false])

<div class="tornillo-asistente fixed bottom-3 right-3 z-40 sm:bottom-5 sm:right-5" x-data="{
    abierto: false,
    pregunta: '',
    ocupado: false,
    mensajes: [],
    sugerencias: [],
    opciones: [],
    async cargarOpciones() {
        try {
            const respuesta = await fetch(this.$refs.config.dataset.opciones, {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            });
            if (respuesta.ok) this.opciones = (await respuesta.json()).opciones;
            else this.opciones = [];
        } catch {
            this.opciones = [];
        }
    },
    elegirOpcion(opcion) {
        if (opcion.relleno) {
            this.solicitud++;
            this.sugerencias = [];
            this.pregunta = opcion.relleno;
            this.$refs.entrada.focus();
        } else {
            this.enviar(opcion.texto);
        }
    },
    solicitud: 0,
    async sugerir() {
        const actual = ++this.solicitud;
        this.sugerencias = [];
        const texto = this.pregunta;
        const parte = texto.match(/^(?:existencias:\s*|¿?cu[aá]nt(?:as piezas|as unidades|os|as|o)? (?:quedan|queda|hay) de\s+)(.+)$/i);
        const termino = parte?.[1].trim().replace(/\?$/, '');
        if (!this.$refs.config.dataset.sugerencias || this.ocupado || !termino || termino.length < 2 || termino.length > 100) return;
        try {
            const respuesta = await fetch(this.$refs.config.dataset.sugerencias, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.$refs.config.dataset.csrf
                },
                body: JSON.stringify({ termino })
            });
            if (!respuesta.ok) return;
            const datos = await respuesta.json();
            if (actual === this.solicitud && this.pregunta === texto) this.sugerencias = datos.productos;
        } catch {
            // El chat puede enviar la pregunta aunque falle el autocompletado.
        }
    },
    elegir(producto) {
        this.solicitud++;
        this.sugerencias = [];
        this.pregunta = 'Existencias: ' + producto.sku;
        this.$refs.entrada.focus();
    },
    async enviar(texto) {
        texto = texto.trim();
        if (!texto || this.ocupado) return;
        this.solicitud++;
        this.sugerencias = [];
        this.pregunta = '';
        this.ocupado = true;
        this.mensajes.push({ propio: true, texto });
        try {
            const respuesta = await fetch(this.$refs.config.dataset.endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.$refs.config.dataset.csrf
                },
                body: JSON.stringify({ pregunta: texto })
            });
            if (!respuesta.ok) {
                const aviso = {
                    401: 'Tu sesión terminó. Vuelve a iniciar sesión.',
                    403: 'Tu cuenta no tiene acceso a Tornillo.',
                    419: 'Tu sesión cambió. Recarga la página y vuelve a intentarlo.',
                    429: 'Hay muchas consultas seguidas. Espera un minuto y vuelve a intentarlo.'
                };
                if (!aviso[respuesta.status]) throw new Error(respuesta.status);
                this.mensajes.push({ propio: false, texto: aviso[respuesta.status] });
                return;
            }
            const datos = await respuesta.json();
            this.mensajes.push({ propio: false, texto: datos.respuesta, enlaces: datos.enlaces ?? [] });
        } catch {
            this.mensajes.push({ propio: false, texto: 'No pude consultar el sistema. Verifica tu sesión o vuelve a intentarlo en unos momentos.' });
        } finally {
            this.mensajes = this.mensajes.slice(-24);
            this.ocupado = false;
            await this.$nextTick();
            this.$refs.historial.scrollTop = this.$refs.historial.scrollHeight;
        }
    }
}">
    <section x-ref="config" data-endpoint="{{ route($publico ? 'tornillo.publico.responder' : 'tornillo.responder', [], false) }}" data-opciones="{{ route($publico ? 'tornillo.publico.opciones' : 'tornillo.opciones', [], false) }}" data-sugerencias="{{ $publico ? '' : route('tornillo.sugerencias', [], false) }}" data-csrf="{{ csrf_token() }}" id="tornillo-chat" aria-label="Chat con Tornillo" x-show="abierto" x-cloak
        @keydown.escape.stop="abierto = false; $refs.boton.focus()"
        class="mb-3 flex max-h-[calc(100dvh-6rem)] w-[min(22rem,calc(100vw-2.5rem))] flex-col rounded-2xl border border-zinc-200 bg-white p-4 text-zinc-900 shadow-xl dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
        <header class="mb-3 flex shrink-0 items-center justify-between">
            <h2 class="font-semibold">Tornillo</h2>
            <button type="button" aria-label="Cerrar chat" class="rounded px-2 py-1 text-xl"
                @click="abierto = false; $refs.boton.focus()">×</button>
        </header>
        @if ($publico)
            <p class="mb-2 shrink-0 text-sm text-zinc-600">Pregúntame por las funciones, planes o acceso a MULTIVERSE.</p>
        @endif
        <div x-ref="historial" role="log" aria-label="Mensajes" class="min-h-12 max-h-[35dvh] space-y-2 overflow-y-auto overscroll-contain text-sm">
            <p class="rounded-xl bg-zinc-100 p-3 dark:bg-zinc-800">¡Hola! Soy Tornillo 🐾 ¿En qué te puedo ayudar hoy?</p>
            <template x-for="(mensaje, indice) in mensajes" :key="indice + '-' + mensaje.texto">
                <div class="rounded-xl p-3" :class="mensaje.propio ? 'ml-6 bg-amber-100 text-zinc-900' : 'mr-6 bg-zinc-100 dark:bg-zinc-800'">
                    <p class="whitespace-pre-wrap break-words" x-text="mensaje.texto"></p>
                    <template x-for="enlace in mensaje.enlaces ?? []" :key="enlace.url">
                        <a :href="enlace.url" x-text="enlace.texto" class="mt-2 block font-medium text-blue-700 underline dark:text-blue-300"></a>
                    </template>
                </div>
            </template>
        </div>
        <div aria-label="Sugerencias de Tornillo" role="group" class="my-2 flex min-h-0 max-h-[25dvh] flex-wrap content-start gap-2 overflow-y-auto overscroll-contain text-xs">
            <template x-for="opcion in opciones" :key="opcion.texto">
                <button type="button" class="rounded-full border border-zinc-300 px-2 py-1 dark:border-zinc-600"
                    :disabled="ocupado" @click="elegirOpcion(opcion)" x-text="opcion.texto"></button>
            </template>
        </div>
        <p x-show="ocupado" x-cloak role="status" aria-live="polite" class="mb-2 text-xs text-zinc-500 dark:text-zinc-400">Tornillo está preparando la respuesta…</p>
        <form class="flex shrink-0 gap-2" data-no-page-loader @submit.prevent="enviar(pregunta)">
            <input x-ref="entrada" x-model="pregunta" @input.debounce.350ms="sugerir()" autocomplete="off" maxlength="300" aria-label="Tu pregunta"
                placeholder="Escribe tu pregunta" class="min-w-0 flex-1 rounded-lg border border-zinc-300 px-3 py-2 text-sm dark:border-zinc-600 dark:bg-zinc-800">
            <button type="submit" :disabled="ocupado || !pregunta.trim()" class="rounded-lg bg-amber-400 px-3 text-sm font-semibold text-zinc-950 disabled:opacity-50">Enviar</button>
        </form>
        <ul x-show="sugerencias.length > 0" aria-label="Productos sugeridos" class="mt-2 min-h-0 max-h-[16dvh] overflow-y-auto overscroll-contain rounded-lg border border-zinc-300 dark:border-zinc-600">
            <template x-for="producto in sugerencias" :key="producto.sku">
                <li>
                    <button type="button" @click="elegir(producto)" class="block w-full px-3 py-2 text-left text-sm hover:bg-amber-100 hover:text-zinc-950 focus-visible:bg-amber-100 focus-visible:text-zinc-950">
                        <span class="block" x-text="producto.nombre"></span>
                        <span class="block text-xs opacity-75" x-text="producto.sku"></span>
                    </button>
                </li>
            </template>
        </ul>
    </section>
    <button x-ref="boton" type="button" aria-label="Abrir o cerrar el chat con Tornillo" aria-controls="tornillo-chat"
        :aria-expanded="abierto" @click="abierto = !abierto; if (abierto) { cargarOpciones(); $nextTick(() => $refs.entrada.focus()); }"
        class="ml-auto grid size-16 place-items-center overflow-hidden rounded-full border-2 border-amber-400 bg-amber-50 shadow-lg">
        <img src="{{ asset('images/tornillo.png') }}" alt="" width="64" height="64" class="size-full object-contain">
    </button>
</div>
