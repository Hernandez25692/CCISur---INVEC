@once
    <script>
        window.invecActaDescarteCreate = function (cfg) {
            return {
                bienes: Array.isArray(cfg.bienes) ? cfg.bienes : [],
                categoria: cfg.categoriaInicial || 'todos',
                busqueda: '',
                filtroTipo: '',
                filtroSede: '',
                seleccionados: [], // array de { key, categoria, id, etiqueta, nombre, tipo, marca, modelo, n_serie, observacion }
                normalizar(txt) {
                    return String(txt || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
                },
                get bienesFiltrados() {
                    const q = this.normalizar(this.busqueda);
                    return this.bienes.filter(b => {
                        if (this.categoria !== 'todos' && b.categoria !== this.categoria) return false;
                        if (this.filtroTipo && b.tipo !== this.filtroTipo) return false;
                        if (this.filtroSede && b.ubicacion !== this.filtroSede) return false;
                        if (q) {
                            const hay = [b.etiqueta, b.nombre, b.tipo, b.marca, b.modelo, b.n_serie, b.ubicacion, b.motivo_baja]
                                .some(v => this.normalizar(v).includes(q));
                            if (!hay) return false;
                        }
                        return true;
                    });
                },
                estaSeleccionado(key) {
                    return this.seleccionados.some(s => s.key === key);
                },
                toggleBien(bien) {
                    const idx = this.seleccionados.findIndex(s => s.key === bien.key);
                    if (idx >= 0) {
                        this.seleccionados.splice(idx, 1);
                    } else {
                        this.seleccionados.push({
                            key: bien.key,
                            categoria: bien.categoria,
                            id: bien.id,
                            etiqueta: bien.etiqueta,
                            nombre: bien.nombre,
                            tipo: bien.tipo,
                            marca: bien.marca,
                            modelo: bien.modelo,
                            n_serie: bien.n_serie,
                            motivo_baja: bien.motivo_baja || '',
                            observacion: bien.observacion_default || '',
                        });
                    }
                },
                seleccionarTodosFiltrados() {
                    for (const bien of this.bienesFiltrados) {
                        if (!this.estaSeleccionado(bien.key)) {
                            this.toggleBien(bien);
                        }
                    }
                },
                quitarTodosFiltrados() {
                    const keys = new Set(this.bienesFiltrados.map(b => b.key));
                    this.seleccionados = this.seleccionados.filter(s => !keys.has(s.key));
                },
                quitarSeleccionado(key) {
                    this.seleccionados = this.seleccionados.filter(s => s.key !== key);
                },
                limpiarFiltros() {
                    this.categoria = 'todos';
                    this.busqueda = '';
                    this.filtroTipo = '';
                    this.filtroSede = '';
                },
                get totalDispositivosSel() {
                    return this.seleccionados.filter(s => s.categoria === 'dispositivo').length;
                },
                get totalMobiliarioSel() {
                    return this.seleccionados.filter(s => s.categoria === 'mobiliario').length;
                },
                get tipoActaTexto() {
                    if (this.totalDispositivosSel > 0 && this.totalMobiliarioSel > 0) return 'Acta Mixta (Equipos + Mobiliario)';
                    if (this.totalDispositivosSel > 0) return 'Acta de Equipos Dañados';
                    if (this.totalMobiliarioSel > 0) return 'Acta de Mobiliario Dañado';
                    return 'Sin bienes seleccionados';
                }
            };
        };
    </script>
@endonce

<x-app-layout>
    @php
        $createCfgJs = [
            'bienes' => $bienes,
            'categoriaInicial' => $categoriaInicial,
        ];
    @endphp

    <div class="py-4 space-y-6" x-data="window.invecActaDescarteCreate(@js($createCfgJs))">
        <!-- Encabezado -->
        @php
            $backCreateUrl = \App\Support\SmartBack::url(route('actas-descarte.index'));
            $backCreateLabel = \App\Support\SmartBack::label($backCreateUrl, 'Volver a Actas de Descarte');
        @endphp
        <div>
            <a href="{{ $backCreateUrl }}"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-navy hover:text-brand-gold-700 transition mb-2">
                <i class="fas fa-arrow-left text-[10px]" aria-hidden="true"></i>
                {{ $backCreateLabel }}
            </a>
            <h1 class="text-2xl sm:text-3xl font-bold text-brand-navy">Nueva Acta de Descarte</h1>
            <p class="mt-1 text-sm text-gray-500">
                Seleccioná los bienes dados de baja (podés filtrar y buscar sin perder lo que ya marcaste), revisá firmantes y emití el acta oficial CCISUR.
            </p>
        </div>

        @if (empty($bienes))
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-10 text-center space-y-2">
                <i class="fas fa-check-double text-3xl text-emerald-500" aria-hidden="true"></i>
                <h2 class="text-base font-bold text-brand-navy">No hay bienes pendientes de acta de descarte</h2>
                <p class="text-xs text-gray-500">Todos los bienes en el Archivo de Bajas ya cuentan con un acta activa, o aún no existen bienes dados de baja.</p>
                <div class="pt-3">
                    <a href="{{ route('actas-descarte.index') }}"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-navy text-white text-xs font-semibold hover:bg-brand-navy-700 transition">
                        Volver al listado de actas
                    </a>
                </div>
            </div>
        @else
            <form method="POST" action="{{ route('actas-descarte.store') }}" class="space-y-6">
                @csrf

                <!-- 1. Selección de bienes estilo Etiquetas (filtrado instantáneo sin perder selección) -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-gray-100">
                        <div>
                            <h2 class="text-base font-bold text-brand-navy">1. Seleccionar Bienes Dados de Baja (Pendientes de Acta)</h2>
                            <p class="text-xs text-gray-500">Ordenados del más reciente al más viejo. Podés combinar Dispositivos y Mobiliario en la misma acta.</p>
                        </div>
                        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-bold"
                            :class="seleccionados.length > 0 ? 'bg-brand-navy text-white' : 'bg-gray-100 text-gray-500'">
                            <i class="fas fa-check-square text-brand-gold" aria-hidden="true"></i>
                            <span x-text="seleccionados.length + (seleccionados.length === 1 ? ' bien seleccionado' : ' bienes seleccionados')"></span>
                        </div>
                    </div>

                    <!-- Filtros instantáneos en cliente -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                        <div class="lg:col-span-3">
                            <label class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">Categoría</label>
                            <div class="grid grid-cols-3 rounded-lg border border-gray-300 overflow-hidden text-xs font-semibold">
                                <button type="button" @click="categoria = 'todos'"
                                    class="py-2 text-center transition cursor-pointer"
                                    :class="categoria === 'todos' ? 'bg-brand-navy text-white' : 'bg-white text-gray-600 hover:bg-gray-50'">Todos</button>
                                <button type="button" @click="categoria = 'dispositivo'"
                                    class="py-2 text-center border-x border-gray-300 transition cursor-pointer"
                                    :class="categoria === 'dispositivo' ? 'bg-brand-navy text-white' : 'bg-white text-gray-600 hover:bg-gray-50'">Equipos</button>
                                <button type="button" @click="categoria = 'mobiliario'"
                                    class="py-2 text-center transition cursor-pointer"
                                    :class="categoria === 'mobiliario' ? 'bg-brand-navy text-white' : 'bg-white text-gray-600 hover:bg-gray-50'">Muebles</button>
                            </div>
                        </div>

                        <div class="lg:col-span-4">
                            <label for="busqueda_bienes" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">Buscar bien</label>
                            <input type="text" id="busqueda_bienes" x-model="busqueda"
                                placeholder="Etiqueta, serie, marca, modelo o nombre..."
                                class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                        </div>

                        <div class="lg:col-span-2">
                            <label for="filtro_tipo_bien" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">Tipo</label>
                            <select id="filtro_tipo_bien" x-model="filtroTipo"
                                class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                                <option value="">Todos</option>
                                @foreach ($tipos as $t)
                                    <option value="{{ $t }}">{{ $t }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="lg:col-span-3">
                            <label for="filtro_sede_bien" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">Sede</label>
                            <div class="flex items-center gap-1.5">
                                <select id="filtro_sede_bien" x-model="filtroSede"
                                    class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                                    <option value="">Todas</option>
                                    @foreach ($sedes as $s)
                                        <option value="{{ $s }}">{{ $s }}</option>
                                    @endforeach
                                </select>
                                <button type="button" @click="limpiarFiltros()" title="Limpiar filtros"
                                    x-show="categoria !== 'todos' || busqueda || filtroTipo || filtroSede" x-cloak
                                    class="px-2.5 py-2 rounded-lg border border-gray-300 text-gray-500 hover:bg-gray-50 text-xs cursor-pointer">
                                    <i class="fas fa-times" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Acciones rápidas sobre filtrados -->
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500">
                        <span>Mostrando <strong class="text-brand-navy" x-text="bienesFiltrados.length"></strong> de {{ count($bienes) }} pendientes</span>
                        <div class="flex items-center gap-3">
                            <button type="button" @click="seleccionarTodosFiltrados()"
                                class="font-semibold text-brand-navy hover:text-brand-gold-700 cursor-pointer">
                                + Seleccionar visibles
                            </button>
                            <button type="button" @click="quitarTodosFiltrados()"
                                class="font-semibold text-red-600 hover:text-red-800 cursor-pointer">
                                × Quitar visibles
                            </button>
                        </div>
                    </div>

                    <!-- Lista desplazable de bienes disponibles -->
                    <div style="max-height: 20rem;" class="overflow-y-auto rounded-xl border border-gray-200 divide-y divide-gray-100">
                        <template x-if="bienesFiltrados.length === 0">
                            <div class="px-4 py-8 text-center text-xs text-gray-400 italic">
                                No hay bienes pendientes que coincidan con esos filtros.
                            </div>
                        </template>
                        <template x-for="bien in bienesFiltrados" :key="bien.key">
                            <label class="flex items-start gap-3 px-3.5 py-2.5 cursor-pointer transition"
                                :class="estaSeleccionado(bien.key) ? 'bg-blue-50/80' : 'hover:bg-amber-50/40'">
                                <input type="checkbox" :checked="estaSeleccionado(bien.key)" @change="toggleBien(bien)"
                                    class="mt-1 rounded border-gray-300 text-brand-navy focus:ring-brand-gold cursor-pointer">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs font-bold text-brand-navy" x-text="bien.etiqueta"></span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold"
                                            :class="bien.categoria === 'dispositivo' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800'"
                                            x-text="bien.categoria === 'dispositivo' ? 'Equipo' : 'Mobiliario'"></span>
                                        <span class="text-xs font-semibold text-gray-800" x-text="bien.nombre"></span>
                                    </div>
                                    <div class="text-[11px] text-gray-500 mt-0.5 flex flex-wrap items-center gap-2">
                                        <span x-text="bien.tipo"></span>
                                        <template x-if="bien.marca || bien.modelo">
                                            <span x-text="'· ' + [bien.marca, bien.modelo].filter(Boolean).join(' ')"></span>
                                        </template>
                                        <template x-if="bien.n_serie">
                                            <span class="font-mono" x-text="'· Serie: ' + bien.n_serie"></span>
                                        </template>
                                        <span x-text="'· ' + bien.ubicacion"></span>
                                        <span x-text="'· Baja: ' + bien.fecha_baja"></span>
                                    </div>
                                </div>
                            </label>
                        </template>
                    </div>
                    @error('items')
                        <p class="text-red-600 text-xs">{{ $message }}</p>
                    @enderror
                </div>

                <!-- 2. Carrito de bienes seleccionados (persiste al filtrar + observación editable por bien) -->
                <div x-show="seleccionados.length > 0" x-cloak class="bg-white rounded-xl shadow-sm border border-blue-200 p-5 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-blue-100">
                        <div>
                            <h2 class="text-sm font-bold text-brand-navy">
                                Bienes incluidos en esta acta (<span x-text="seleccionados.length"></span>) — <span class="text-blue-700" x-text="tipoActaTexto"></span>
                            </h2>
                            <p class="text-[11px] text-gray-500">Podés ajustar la columna <strong>Observación</strong> que saldrá en el PDF para cada bien (ej. "8 Canales", "Pantalla quebrada").</p>
                        </div>
                        <button type="button" @click="seleccionados = []"
                            class="text-xs font-semibold text-red-600 hover:text-red-800 cursor-pointer">
                            Vaciar selección
                        </button>
                    </div>

                    <div style="max-height: 18rem;" class="overflow-y-auto space-y-2 pr-1">
                        <template x-for="(item, idx) in seleccionados" :key="item.key">
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2 bg-blue-50/40 border border-blue-100 rounded-lg px-3 py-2">
                                <input type="hidden" :name="'items[' + idx + '][categoria]'" :value="item.categoria">
                                <input type="hidden" :name="'items[' + idx + '][id]'" :value="item.id">

                                <div class="min-w-0 sm:w-5/12">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-mono text-xs font-bold text-brand-navy" x-text="item.etiqueta"></span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold"
                                            :class="item.categoria === 'dispositivo' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800'"
                                            x-text="item.categoria === 'dispositivo' ? 'Equipo' : 'Mobiliario'"></span>
                                    </div>
                                    <p class="text-xs text-gray-700 truncate" x-text="item.nombre"></p>
                                    <p class="text-[10px] text-gray-500 truncate" x-show="item.motivo_baja" x-text="'Motivo baja: ' + item.motivo_baja"></p>
                                </div>

                                <div class="flex-1">
                                    <input type="text" :name="'items[' + idx + '][observacion]'" x-model="item.observacion"
                                        maxlength="255" placeholder="Observación para el PDF (opcional; si queda vacío usa el motivo de baja)..."
                                        class="block w-full rounded-md border-gray-300 text-xs shadow-sm focus:border-brand-gold focus:ring-brand-gold bg-white">
                                </div>

                                <button type="button" @click="quitarSeleccionado(item.key)"
                                    class="self-end sm:self-center p-1.5 text-red-500 hover:bg-red-50 rounded-lg cursor-pointer" title="Quitar de esta acta">
                                    <i class="fas fa-times text-xs" aria-hidden="true"></i>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- 3. Datos del Acta y Firmantes -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-5">
                    <h2 class="text-base font-bold text-brand-navy pb-2 border-b border-gray-100">2. Datos del Acta y Firmantes</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="ciudad" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">Ciudad *</label>
                            <input type="text" id="ciudad" name="ciudad" value="{{ old('ciudad', 'Choluteca') }}" required
                                class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                        </div>
                        <div>
                            <label for="fecha_acta" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">Fecha del Acta *</label>
                            <input type="date" id="fecha_acta" name="fecha_acta" value="{{ old('fecha_acta', now()->format('Y-m-d')) }}" required
                                class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                        </div>
                    </div>

                    <div>
                        <label for="motivo" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">Motivo de la Descarga *</label>
                        <textarea id="motivo" name="motivo" rows="2" required
                            class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">{{ old('motivo', \App\Models\ActaDescarte::MOTIVO_DEFAULT) }}</textarea>
                    </div>

                    <div>
                        <label for="disposiciones" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">Disposiciones</label>
                        <textarea id="disposiciones" name="disposiciones" rows="2"
                            class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">{{ old('disposiciones', \App\Models\ActaDescarte::DISPOSICIONES_DEFAULT) }}</textarea>
                    </div>

                    <div class="space-y-2.5">
                        <p class="text-xs font-bold text-brand-navy uppercase tracking-wider">Firmantes (editables solo para esta acta si firma un suplente)</p>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            @foreach ([1, 2, 3] as $ord)
                                <div class="rounded-xl bg-gray-50 border border-gray-200 p-3 space-y-2">
                                    <span class="text-[10px] font-bold uppercase text-gray-400">Firmante {{ $ord }}</span>
                                    <input type="text" name="firmante_{{ $ord }}_nombre"
                                        value="{{ old("firmante_{$ord}_nombre", $firmantes[$ord]['nombre'] ?? '') }}" required
                                        placeholder="Nombre completo"
                                        class="block w-full rounded-lg border-gray-300 text-xs font-semibold shadow-sm focus:border-brand-gold focus:ring-brand-gold bg-white">
                                    <input type="text" name="firmante_{{ $ord }}_cargo"
                                        value="{{ old("firmante_{$ord}_cargo", $firmantes[$ord]['cargo'] ?? '') }}" required
                                        placeholder="Cargo / Gerencia"
                                        class="block w-full rounded-lg border-gray-300 text-xs shadow-sm focus:border-brand-gold focus:ring-brand-gold bg-white">
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-gray-100">
                        <a href="{{ route('actas-descarte.index') }}"
                            class="text-sm font-medium text-gray-600 hover:text-brand-navy transition">
                            ← Cancelar
                        </a>
                        <button type="submit" :disabled="seleccionados.length === 0"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-brand-gold text-brand-navy text-sm font-semibold shadow-sm hover:bg-brand-gold-400 disabled:opacity-50 disabled:cursor-not-allowed transition cursor-pointer">
                            <i class="fas fa-file-signature text-xs" aria-hidden="true"></i>
                            <span>Guardar y Generar Acta (<span x-text="seleccionados.length"></span>)</span>
                        </button>
                    </div>
                </div>
            </form>
        @endif
    </div>
</x-app-layout>
