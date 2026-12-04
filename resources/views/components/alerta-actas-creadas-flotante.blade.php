@php
    $enFormularioCreacion = request()->routeIs('dispositivos.create', 'mobiliario.create');
    $actasRecientes = (auth()->check() && ! $enFormularioCreacion)
        ? session(\App\Services\AsignacionInmediataService::SESSION_KEY_ACTAS_RECIENTES, [])
        : [];
    if (! is_array($actasRecientes)) {
        $actasRecientes = [];
    }
@endphp

@if (! empty($actasRecientes))
    <div
        x-data="{
            items: @js(array_values($actasRecientes)),
            uiStateKey: @js('invec_actas_recientes_ui_u' . auth()->id() . '_' . substr(hash('sha256', (string) session()->getId()), 0, 12)),
            minimizada: false,
            cerrando: false,
            posX: null,
            posBottom: null,
            arrastrando: false,
            offsetX: 0,
            offsetBottom: 0,
            init() {
                const latestId = this.items.length > 0 ? this.items[0].id : null;
                try {
                    const uiRaw = sessionStorage.getItem(this.uiStateKey);
                    if (uiRaw) {
                        const ui = JSON.parse(uiRaw);
                        if (typeof ui.posX === 'number' && typeof ui.posBottom === 'number') {
                            this.posX = ui.posX;
                            this.posBottom = ui.posBottom;
                        }
                        if (typeof ui.minimizada === 'boolean' && ui.latestId === latestId) {
                            this.minimizada = ui.minimizada;
                        }
                    }
                } catch (e) {}

                this.guardarUi();
                this.$nextTick(() => this.ajustarDentroDePantalla());
                window.addEventListener('resize', () => this.ajustarDentroDePantalla());
            },
            guardarUi() {
                const latestId = this.items.length > 0 ? this.items[0].id : null;
                try {
                    sessionStorage.setItem(this.uiStateKey, JSON.stringify({
                        minimizada: this.minimizada,
                        posX: this.posX,
                        posBottom: this.posBottom,
                        latestId: latestId,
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
            async limpiarEnServidor(id = null) {
                const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                try {
                    await fetch(@js(route('notificaciones.actas-recientes.cerrar')), {
                        method: 'POST',
                        keepalive: true,
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify(id ? { id } : {}),
                    });
                } catch (e) {}
            },
            async cerrarTodas() {
                if (this.cerrando) return;
                this.cerrando = true;
                await this.limpiarEnServidor(null);
                try {
                    sessionStorage.removeItem(this.uiStateKey);
                } catch (e) {}
                this.items = [];
                this.cerrando = false;
            },
            async cerrarUna(id) {
                if (this.cerrando) return;
                this.cerrando = true;
                await this.limpiarEnServidor(id);
                this.items = this.items.filter(i => i.id !== id);
                if (this.items.length === 0) {
                    try {
                        sessionStorage.removeItem(this.uiStateKey);
                    } catch (e) {}
                } else {
                    this.guardarUi();
                }
                this.cerrando = false;
            }
        }"
        x-ref="ventana"
        x-show="items.length > 0"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        :style="estiloPosicion"
        role="region"
        aria-label="Actas de asignación recién generadas"
        class="fixed bottom-5 right-5 z-[45] w-[calc(100vw-2.5rem)] max-w-md bg-white rounded-xl shadow-lg border border-emerald-200 border-l-4 border-l-emerald-500 overflow-hidden"
        :class="{ 'ring-2 ring-emerald-400/70': arrastrando }"
    >
        <!-- Encabezado arrastrable -->
        <div
            @pointerdown="iniciarArrastre($event)"
            style="touch-action: none;"
            title="Arrastrá desde aquí para mover la ventana"
            class="flex items-start justify-between gap-2 px-4 py-3 bg-emerald-50/80 select-none cursor-move"
            :class="minimizada ? '' : 'border-b border-emerald-100'"
        >
            <div class="flex items-center gap-2 min-w-0">
                <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-emerald-100 text-emerald-700 shrink-0">
                    <i class="fas fa-file-signature text-xs" aria-hidden="true"></i>
                </span>
                <div class="min-w-0">
                    <h3 class="text-xs font-bold text-emerald-950 uppercase tracking-wide leading-tight flex items-center gap-1.5">
                        <span class="truncate" x-text="items.length === 1 ? 'Nueva acta de asignación creada' : 'Nuevas actas de asignación creadas'"></span>
                        <span x-show="minimizada || items.length > 1"
                            class="inline-flex items-center justify-center px-1.5 py-0.5 rounded-full bg-emerald-200/80 text-emerald-950 text-[10px] font-bold shrink-0"
                            x-text="items.length"></span>
                    </h3>
                    <p class="text-[11px] text-emerald-800/90 mt-0.5" x-show="!minimizada && items.length > 1">
                        Se generaron <span x-text="items.length"></span> actas durante tu registro
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-1 shrink-0">
                <button type="button" @click="alternarMinimizar()"
                    :title="minimizada ? 'Expandir notificación' : 'Minimizar notificación'"
                    :aria-label="minimizada ? 'Expandir notificación' : 'Minimizar notificación'"
                    :aria-expanded="(!minimizada).toString()"
                    class="p-1 rounded-lg text-emerald-700/70 hover:text-emerald-950 hover:bg-emerald-100 transition cursor-pointer">
                    <i class="fas text-xs transition-transform duration-150"
                        :class="minimizada ? 'fa-chevron-up' : 'fa-chevron-down'" aria-hidden="true"></i>
                </button>
                <button type="button" @click="cerrarTodas()" :disabled="cerrando"
                    title="Cerrar notificación"
                    aria-label="Cerrar notificación"
                    class="p-1 rounded-lg text-emerald-700/70 hover:text-emerald-950 hover:bg-emerald-100 transition cursor-pointer">
                    <i class="fas fa-times text-xs" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <!-- Contenido colapsable -->
        <div x-show="!minimizada" x-transition>
            <!-- Caso de 1 sola acta -->
            <template x-if="items.length === 1">
                <div class="px-4 py-3 space-y-3">
                    <div class="space-y-1">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="px-1.5 py-0.5 rounded bg-brand-navy-50 text-brand-navy font-mono text-[10px] font-bold border border-brand-navy/10" x-text="items[0].correlativo"></span>
                            <span class="px-1.5 py-0.5 rounded bg-gray-100 text-gray-700 font-mono text-[10px] font-semibold" x-text="items[0].etiqueta"></span>
                        </div>
                        <p class="text-xs font-semibold text-gray-900 break-words" x-text="items[0].bien_nombre"></p>
                        <p class="text-[11px] text-gray-600 break-words">
                            <i :class="items[0].es_area_comun ? 'fas fa-building text-amber-600 mr-1' : 'fas fa-user-tie text-brand-navy mr-1'" aria-hidden="true"></i>
                            <span x-text="items[0].destinatario"></span>
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-2">
                        <a :href="items[0].url_pdf" target="_blank" rel="noopener noreferrer"
                            @click="cerrarUna(items[0].id)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 text-red-700 text-xs font-semibold hover:bg-red-100 transition">
                            <i class="fas fa-file-pdf text-[10px]" aria-hidden="true"></i>
                            <span>PDF</span>
                        </a>
                        <a :href="items[0].url_ver"
                            @click="cerrarUna(items[0].id)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-brand-navy text-white text-xs font-semibold shadow-sm hover:bg-brand-navy-700 transition">
                            <i class="fas fa-eye text-[10px]" aria-hidden="true"></i>
                            <span>Ver Acta</span>
                        </a>
                    </div>
                </div>
            </template>

            <!-- Caso de múltiples actas (2 visibles + scroll) -->
            <template x-if="items.length > 1">
                <div class="px-4 py-2.5">
                    <div style="max-height: 9.5rem;" class="overflow-y-auto divide-y divide-gray-100 pr-1">
                        <template x-for="item in items" :key="item.id">
                            <div class="py-2 flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="px-1.5 py-0.5 rounded bg-brand-navy-50 text-brand-navy font-mono text-[10px] font-bold" x-text="item.correlativo"></span>
                                        <span class="px-1.5 py-0.5 rounded bg-gray-100 text-gray-700 font-mono text-[10px] font-semibold" x-text="item.etiqueta"></span>
                                    </div>
                                    <p class="text-xs font-medium text-gray-800 break-words mt-0.5" x-text="item.bien_nombre"></p>
                                    <p class="text-[11px] text-gray-500 break-words" x-text="item.destinatario"></p>
                                </div>
                                <div class="flex items-center gap-1 shrink-0 pt-0.5">
                                    <a :href="item.url_ver"
                                        @click="cerrarUna(item.id)"
                                        class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-brand-navy text-white text-[11px] font-semibold hover:bg-brand-navy-700 transition"
                                        title="Ver detalle del acta">
                                        <span>Ver</span>
                                    </a>
                                    <a :href="item.url_pdf" target="_blank" rel="noopener noreferrer"
                                        @click="cerrarUna(item.id)"
                                        class="p-1.5 rounded-md bg-red-50 text-red-700 hover:bg-red-100 transition"
                                        title="Abrir PDF del acta">
                                        <i class="fas fa-file-pdf text-[11px]" aria-hidden="true"></i>
                                    </a>
                                    <button type="button" @click="cerrarUna(item.id)" :disabled="cerrando"
                                        class="p-1.5 rounded-md text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition cursor-pointer"
                                        title="Descartar esta notificación">
                                        <i class="fas fa-times text-[10px]" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            <!-- Pie -->
            <div class="px-4 py-2 bg-gray-50 border-t border-gray-100 flex items-center justify-between gap-2">
                <a href="{{ route('asignaciones.index') }}"
                    class="text-[11px] font-semibold text-brand-navy hover:text-emerald-700 transition">
                    Ir a Asignaciones &rarr;
                </a>
                <button type="button" @click="cerrarTodas()" :disabled="cerrando"
                    class="text-[11px] font-semibold text-gray-500 hover:text-gray-800 transition cursor-pointer">
                    <span x-text="items.length === 1 ? 'Cerrar' : 'Cerrar todas'"></span>
                </button>
            </div>
        </div>
    </div>
@endif
