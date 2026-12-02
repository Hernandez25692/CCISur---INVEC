@php
    $mostrarAlertas = auth()->check()
        && auth()->user()->esAdministrador()
        && ! request()->routeIs('dispositivos.bajas', 'mobiliario.bajas');

    $alertasReactivacion = $mostrarAlertas
        ? \App\Support\AlertasReactivacionInventario::obtenerParaUsuario(auth()->user(), request()->fullUrl())
        : [];
@endphp

@if (! empty($alertasReactivacion))
    <div
        x-data="{
            items: @js($alertasReactivacion),
            storageKey: @js('invec_alertas_reactivacion_ocultas_u' . auth()->id() . '_' . substr(hash('sha256', (string) session()->getId()), 0, 12)),
            uiStateKey: @js('invec_alertas_reactivacion_ui_u' . auth()->id() . '_' . substr(hash('sha256', (string) session()->getId()), 0, 12)),
            noVolverAMostrar: false,
            guardando: false,
            minimizada: false,
            visibles: [],
            posX: null,
            posBottom: null,
            arrastrando: false,
            offsetX: 0,
            offsetBottom: 0,
            init() {
                let ocultas = [];
                try {
                    const raw = sessionStorage.getItem(this.storageKey);
                    if (raw) {
                        const parsed = JSON.parse(raw);
                        if (Array.isArray(parsed)) {
                            ocultas = parsed;
                        }
                    }
                } catch (e) {}

                this.visibles = this.items.filter(item => !ocultas.includes(item.key));

                try {
                    const uiRaw = sessionStorage.getItem(this.uiStateKey);
                    if (uiRaw) {
                        const ui = JSON.parse(uiRaw);
                        if (typeof ui.minimizada === 'boolean') {
                            this.minimizada = ui.minimizada;
                        }
                        if (typeof ui.posX === 'number' && typeof ui.posBottom === 'number') {
                            this.posX = ui.posX;
                            this.posBottom = ui.posBottom;
                        }
                    }
                } catch (e) {}

                this.$nextTick(() => this.ajustarDentroDePantalla());
                window.addEventListener('resize', () => this.ajustarDentroDePantalla());
            },
            guardarUi() {
                try {
                    sessionStorage.setItem(this.uiStateKey, JSON.stringify({
                        minimizada: this.minimizada,
                        posX: this.posX,
                        posBottom: this.posBottom,
                    }));
                } catch (e) {}
            },
            alternarMinimizar() {
                this.minimizada = !this.minimizada;
                this.guardarUi();
                this.$nextTick(() => this.ajustarDentroDePantalla());
            },
            ajustarDentroDePantalla() {
                if (this.posX === null || this.posBottom === null || !this.$refs.ventana) return;
                const rect = this.$refs.ventana.getBoundingClientRect();
                const margen = 8;
                const maxX = Math.max(margen, window.innerWidth - rect.width - margen);
                const maxBottom = Math.max(margen, window.innerHeight - rect.height - margen);
                this.posX = Math.min(Math.max(margen, this.posX), maxX);
                this.posBottom = Math.min(Math.max(margen, this.posBottom), maxBottom);
            },
            iniciarArrastre(event) {
                if (event.target.closest('button, a, input, label')) return;
                if (!this.$refs.ventana) return;

                const rect = this.$refs.ventana.getBoundingClientRect();
                this.posX = rect.left;
                this.posBottom = window.innerHeight - rect.bottom;
                this.offsetX = event.clientX - rect.left;
                this.offsetBottom = (window.innerHeight - event.clientY) - this.posBottom;
                this.arrastrando = true;

                const onMove = (e) => {
                    if (!this.arrastrando || !this.$refs.ventana) return;
                    const r = this.$refs.ventana.getBoundingClientRect();
                    const margen = 8;
                    const maxX = Math.max(margen, window.innerWidth - r.width - margen);
                    const maxBottom = Math.max(margen, window.innerHeight - r.height - margen);
                    this.posX = Math.min(Math.max(margen, e.clientX - this.offsetX), maxX);
                    this.posBottom = Math.min(Math.max(margen, (window.innerHeight - e.clientY) - this.offsetBottom), maxBottom);
                };

                const onUp = () => {
                    this.arrastrando = false;
                    this.guardarUi();
                    window.removeEventListener('pointermove', onMove);
                    window.removeEventListener('pointerup', onUp);
                    window.removeEventListener('pointercancel', onUp);
                };

                window.addEventListener('pointermove', onMove);
                window.addEventListener('pointerup', onUp);
                window.addEventListener('pointercancel', onUp);
            },
            get estiloPosicion() {
                if (this.posX !== null && this.posBottom !== null) {
                    return `left: ${this.posX}px; bottom: ${this.posBottom}px; right: auto; top: auto;`;
                }
                return '';
            },
            ocultarEnSesion(claves) {
                try {
                    const raw = sessionStorage.getItem(this.storageKey);
                    const actuales = raw ? JSON.parse(raw) : [];
                    const combinadas = Array.from(new Set([...(Array.isArray(actuales) ? actuales : []), ...claves]));
                    sessionStorage.setItem(this.storageKey, JSON.stringify(combinadas));
                } catch (e) {}
            },
            async silenciarEnServidor(lista) {
                const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                const resp = await fetch(@js(route('alertas-reactivacion.silenciar')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        items: lista.map(i => ({
                            tipo: i.tipo,
                            id: i.id,
                            fecha_baja: i.fecha_baja,
                        })),
                    }),
                });
                return resp.ok;
            },
            async cerrar() {
                if (this.guardando || this.visibles.length === 0) return;

                if (this.noVolverAMostrar) {
                    this.guardando = true;
                    try {
                        await this.silenciarEnServidor(this.visibles);
                    } catch (e) {}
                    this.guardando = false;
                }

                this.ocultarEnSesion(this.visibles.map(i => i.key));
                this.visibles = [];
            },
            async silenciarUno(item) {
                if (this.guardando) return;
                this.guardando = true;
                try {
                    await this.silenciarEnServidor([item]);
                } catch (e) {}
                this.guardando = false;
                this.ocultarEnSesion([item.key]);
                this.visibles = this.visibles.filter(i => i.key !== item.key);
            }
        }"
        x-ref="ventana"
        x-show="visibles.length > 0"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        :style="estiloPosicion"
        role="region"
        aria-label="Recordatorio de plazo de reactivación de inventario"
        class="fixed bottom-5 right-5 z-40 w-[calc(100vw-2.5rem)] max-w-md bg-white rounded-xl shadow-lg border border-amber-200 border-l-4 border-l-amber-500 overflow-hidden"
        :class="{ 'ring-2 ring-amber-400/70': arrastrando }"
    >
        <!-- Encabezado arrastrable con botones de minimizar y cerrar -->
        <div
            @pointerdown="iniciarArrastre($event)"
            style="touch-action: none;"
            title="Arrastrá desde aquí para mover la ventana"
            class="flex items-start justify-between gap-2 px-4 py-3 bg-amber-50/70 select-none cursor-move"
            :class="minimizada ? '' : 'border-b border-amber-100'"
        >
            <div class="flex items-center gap-2 min-w-0">
                <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-amber-100 text-amber-700 shrink-0">
                    <i class="fas fa-clock text-xs" aria-hidden="true"></i>
                </span>
                <div class="min-w-0">
                    <h3 class="text-xs font-bold text-amber-950 uppercase tracking-wide leading-tight flex items-center gap-1.5">
                        <span class="truncate">Plazo de reactivación por vencer</span>
                        <span x-show="minimizada"
                            class="inline-flex items-center justify-center px-1.5 py-0.5 rounded-full bg-amber-200/80 text-amber-950 text-[10px] font-bold shrink-0"
                            x-text="visibles.length"></span>
                    </h3>
                    <p class="text-[11px] text-amber-800/90 mt-0.5" x-show="!minimizada && visibles.length > 1">
                        <span x-text="visibles.length"></span> bienes dados de baja están por vencer su plazo
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-1 shrink-0">
                <button type="button" @click="alternarMinimizar()"
                    :title="minimizada ? 'Expandir recordatorio' : 'Minimizar recordatorio'"
                    :aria-label="minimizada ? 'Expandir recordatorio' : 'Minimizar recordatorio'"
                    :aria-expanded="(!minimizada).toString()"
                    class="p-1 rounded-lg text-amber-700/70 hover:text-amber-950 hover:bg-amber-100 transition cursor-pointer">
                    <i class="fas text-xs transition-transform duration-150"
                        :class="minimizada ? 'fa-chevron-up' : 'fa-chevron-down'" aria-hidden="true"></i>
                </button>
                <button type="button" @click="cerrar()" :disabled="guardando"
                    title="Cerrar recordatorio"
                    aria-label="Cerrar recordatorio"
                    class="p-1 rounded-lg text-amber-700/70 hover:text-amber-950 hover:bg-amber-100 transition cursor-pointer">
                    <i class="fas fa-times text-xs" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <!-- Contenido colapsable -->
        <div x-show="!minimizada" x-transition>
            <!-- Cuerpo: Caso de 1 solo bien -->
            <template x-if="visibles.length === 1">
                <div class="px-4 py-3 space-y-3">
                    <p class="text-xs text-gray-700 leading-relaxed">
                        <span x-text="visibles[0].es_hoy ? 'Hoy vence el plazo para poder reactivar el ' : 'Queda 1 día hábil para poder reactivar el '"></span><span x-text="visibles[0].tipo_label"></span>
                        <strong class="text-brand-navy font-semibold" x-text="visibles[0].etiqueta + ' (' + visibles[0].nombre + ')'"></strong>,
                        en caso de que sea un error.
                    </p>
                    <div class="flex items-center justify-between gap-2 text-[11px] text-gray-500">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 font-semibold ring-1 ring-inset ring-amber-300/60">
                            <i class="fas fa-hourglass-half text-[9px]" aria-hidden="true"></i>
                            <span x-text="visibles[0].tiempo_texto"></span>
                        </span>
                        <a :href="visibles[0].url_bajas"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-brand-navy text-white text-xs font-semibold shadow-sm hover:bg-brand-navy-700 transition">
                            <i class="fas fa-archive text-[10px]" aria-hidden="true"></i>
                            <span>Ir a Bajas</span>
                        </a>
                    </div>
                </div>
            </template>

            <!-- Cuerpo: Caso de múltiples bienes (máximo 2 visibles + scroll) -->
            <template x-if="visibles.length > 1">
                <div class="px-4 py-2.5 space-y-2">
                    <p class="text-xs text-gray-600 leading-relaxed">
                        Queda 1 día hábil o menos para reactivar estos bienes en caso de que alguno haya sido dado de baja por error:
                    </p>
                    <div style="max-height: 7.25rem;" class="overflow-y-auto divide-y divide-gray-100 pr-1">
                        <template x-for="item in visibles" :key="item.key">
                            <div class="py-2 flex items-start justify-between gap-2.5">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="px-1.5 py-0.5 rounded bg-gray-100 text-brand-navy font-mono text-[10px] font-semibold" x-text="item.etiqueta"></span>
                                        <span class="text-[10px] font-semibold text-amber-800" x-text="item.tiempo_texto"></span>
                                    </div>
                                    <p class="text-xs font-medium text-gray-800 truncate mt-0.5" :title="item.nombre" x-text="item.nombre"></p>
                                </div>
                                <div class="flex items-center gap-1 shrink-0 pt-0.5">
                                    <a :href="item.url_bajas"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-brand-navy text-white text-[11px] font-semibold hover:bg-brand-navy-700 transition"
                                        title="Ir a Bajas para revisar este bien">
                                        <span>Ir a Bajas</span>
                                    </a>
                                    <button type="button" @click="silenciarUno(item)" :disabled="guardando"
                                        class="p-1.5 rounded-md text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition cursor-pointer"
                                        title="No volver a mostrar aviso para este bien">
                                        <i class="fas fa-bell-slash text-[11px]" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            <!-- Pie con opción "No volver a mostrar" -->
            <div class="px-4 py-2.5 bg-gray-50 border-t border-gray-100 flex items-center justify-between gap-3">
                <label class="inline-flex items-center gap-2 text-[11px] text-gray-600 cursor-pointer select-none">
                    <input type="checkbox" x-model="noVolverAMostrar"
                        class="rounded border-gray-300 text-amber-600 focus:ring-amber-500 w-3.5 h-3.5 cursor-pointer">
                    <span x-text="visibles.length === 1 ? 'No volver a mostrar este aviso' : 'No volver a mostrar estos avisos'"></span>
                </label>
                <button type="button" @click="cerrar()" :disabled="guardando"
                    class="text-[11px] font-semibold text-brand-navy hover:text-amber-700 transition cursor-pointer shrink-0">
                    <span x-text="guardando ? 'Guardando...' : (noVolverAMostrar ? 'Silenciar' : 'Cerrar')"></span>
                </button>
            </div>
        </div>
    </div>
@endif
