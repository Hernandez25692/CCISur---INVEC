@php
    $hayFiltrosActivos = ($tipoBien !== 'todos' || ($condicion ?? 'todos') !== 'todos' || $ubicacion || $categoria || $fechaDesde || $fechaHasta || $buscar !== '' || ($orden ?? 'recientes') !== 'recientes');
    $conteoFiltrosActivos = 0;
    if ($tipoBien !== 'todos') $conteoFiltrosActivos++;
    if (($condicion ?? 'todos') !== 'todos') $conteoFiltrosActivos++;
    if ($ubicacion) $conteoFiltrosActivos++;
    if ($categoria) $conteoFiltrosActivos++;
    if ($fechaDesde) $conteoFiltrosActivos++;
    if ($fechaHasta) $conteoFiltrosActivos++;
    if ($buscar !== '') $conteoFiltrosActivos++;
    if (($orden ?? 'recientes') !== 'recientes') $conteoFiltrosActivos++;
@endphp

<x-app-layout>
    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6"
        x-data="{
            seleccionados: JSON.parse(sessionStorage.getItem('invec_etiquetas_sel') || '[]'),
            mapaItems: JSON.parse(sessionStorage.getItem('invec_etiquetas_map') || '{}'),
            itemsDataPagina: @js($paginatedItems->mapWithKeys(fn($i) => [$i['uid'] => [
                'uid' => $i['uid'],
                'etiqueta' => $i['etiqueta'],
                'nombre' => $i['nombre'],
                'tipo_modelo' => $i['tipo_modelo'],
                'serie' => $i['n_serie'] ?: ($i['tipo'] ?? ''),
                'ubicacion' => $i['ubicacion'],
                'estado' => $i['estado_corto'] ?? '',
                'es_baja' => $i['es_baja'] ?? false,
            ]])->all()),
            uidsPagina: @js($paginatedItems->pluck('uid')->all()),
            mostrarEjemplo: false,
            mostrarFiltros: false,
            modalSeleccionados: false,
            init() {
                // Registrar datos de la página actual para los uids seleccionados
                this.seleccionados.forEach(uid => {
                    if (this.itemsDataPagina[uid] && !this.mapaItems[uid]) {
                        this.mapaItems[uid] = this.itemsDataPagina[uid];
                    }
                });
                sessionStorage.setItem('invec_etiquetas_map', JSON.stringify(this.mapaItems));

                this.$watch('seleccionados', val => {
                    sessionStorage.setItem('invec_etiquetas_sel', JSON.stringify(val));
                    val.forEach(uid => {
                        if (this.itemsDataPagina[uid] && !this.mapaItems[uid]) {
                            this.mapaItems[uid] = this.itemsDataPagina[uid];
                        }
                    });
                    // Limpiar uids que ya no están
                    Object.keys(this.mapaItems).forEach(uid => {
                        if (!val.includes(uid)) {
                            delete this.mapaItems[uid];
                        }
                    });
                    sessionStorage.setItem('invec_etiquetas_map', JSON.stringify(this.mapaItems));
                });
            },
            quitarItem(uid) {
                this.seleccionados = this.seleccionados.filter(u => u !== uid);
                delete this.mapaItems[uid];
                sessionStorage.setItem('invec_etiquetas_map', JSON.stringify(this.mapaItems));
            },
            limpiarSeleccion() {
                this.seleccionados = [];
                this.mapaItems = {};
                sessionStorage.removeItem('invec_etiquetas_sel');
                sessionStorage.removeItem('invec_etiquetas_map');
            },
            get todosPaginaSeleccionados() {
                return this.uidsPagina.length > 0 && this.uidsPagina.every(uid => this.seleccionados.includes(uid));
            },
            togglePagina() {
                if (this.todosPaginaSeleccionados) {
                    this.seleccionados = this.seleccionados.filter(uid => !this.uidsPagina.includes(uid));
                } else {
                    const pendientes = this.uidsPagina.filter(uid => !this.seleccionados.includes(uid));
                    pendientes.forEach(uid => {
                        if (this.itemsDataPagina[uid]) {
                            this.mapaItems[uid] = this.itemsDataPagina[uid];
                        }
                    });
                    this.seleccionados = [...this.seleccionados, ...pendientes];
                }
            },
            estaSeleccionado(uid) {
                return this.seleccionados.includes(uid);
            },
            get totalHojas() {
                return Math.ceil(this.seleccionados.length / 24) || 0;
            },
            get listaSeleccionados() {
                return this.seleccionados.map(uid => this.mapaItems[uid] || {
                    uid: uid,
                    etiqueta: uid,
                    nombre: 'Bien seleccionado',
                    tipo_modelo: 'desconocido',
                    serie: '',
                    ubicacion: ''
                });
            }
        }">

        <!-- Encabezado -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-brand-navy flex items-center gap-2.5">
                    <i class="fas fa-tags text-brand-gold text-xl" aria-hidden="true"></i>
                    Etiquetas de Inventario
                </h1>
                <p class="mt-1 text-sm text-gray-500">
                    Genera pliegos listos para imprimir en papel autoadhesivo tamaño carta (24 etiquetas por hoja: 3 columnas × 8 filas).
                </p>
            </div>

            <!-- Acciones de cabecera -->
            <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 sm:gap-2.5 w-full sm:w-auto shrink-0">
                <!-- Botón Toggle Filtros -->
                <button type="button" @click="mostrarFiltros = !mostrarFiltros"
                    class="h-10 w-full sm:w-auto inline-flex items-center justify-center gap-2 px-3 sm:px-4 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold shadow-xs transition cursor-pointer whitespace-nowrap">
                    <i class="fas fa-filter text-brand-gold"></i>
                    <span>Filtros</span>
                    @if ($conteoFiltrosActivos > 0)
                        <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-brand-navy text-white font-bold leading-none">
                            {{ $conteoFiltrosActivos }}
                        </span>
                    @endif
                    <i class="fas fa-chevron-down text-[10px] text-gray-400 transition-transform duration-200" :class="mostrarFiltros ? 'rotate-180' : ''"></i>
                </button>

                <!-- Botón Toggle Formato Etiqueta -->
                <button type="button" @click="mostrarEjemplo = !mostrarEjemplo"
                    class="h-10 w-full sm:w-auto inline-flex items-center justify-center gap-2 px-3 sm:px-4 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold shadow-xs transition cursor-pointer whitespace-nowrap">
                    <i class="fas" :class="mostrarEjemplo ? 'fa-eye-slash text-gray-400' : 'fa-eye text-brand-gold'"></i>
                    <span x-text="mostrarEjemplo ? 'Ocultar formato' : 'Ver formato'"></span>
                </button>

                <!-- Botón de descarga principal -->
                <form action="{{ route('etiquetas.pdf') }}" method="POST" target="_blank" class="col-span-2 sm:col-span-1 w-full sm:w-auto inline-flex items-center m-0">
                    @csrf
                    <template x-for="uid in seleccionados" :key="uid">
                        <input type="hidden" name="items[]" :value="uid">
                    </template>

                    <button type="submit"
                        :disabled="seleccionados.length === 0"
                        :class="seleccionados.length === 0 ? 'opacity-50 cursor-not-allowed bg-gray-400' : 'bg-brand-navy hover:bg-brand-navy-700 shadow-md'"
                        class="h-10 w-full inline-flex items-center justify-center gap-2 px-4 rounded-xl text-white font-semibold text-xs transition focus:outline-none focus:ring-2 focus:ring-brand-gold cursor-pointer whitespace-nowrap">
                        <i class="fas fa-print" aria-hidden="true"></i>
                        <span>Descargar Pliego PDF</span>
                        <span x-show="seleccionados.length > 0" x-cloak
                            class="px-1.5 py-0.5 text-[10px] rounded-full bg-brand-gold text-brand-navy font-bold leading-none"
                            x-text="seleccionados.length">
                        </span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Muestra previa visual de cómo queda la etiqueta (arriba para referencia inmediata) -->
        <div x-show="mostrarEjemplo" x-cloak
            class="bg-white p-5 rounded-xl shadow-sm border border-gray-200 transition">
            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                <!-- Columna informativa -->
                <div class="space-y-2 max-w-xl">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-xs font-bold text-brand-navy uppercase tracking-wider flex items-center gap-1.5">
                            <i class="fas fa-stamp text-brand-gold"></i>
                            Especificación de Pliego Institucional
                        </span>
                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-amber-100 text-amber-800 border border-amber-200 uppercase tracking-wide">
                            Ejemplo Ilustrativo
                        </span>
                    </div>
                    <p class="text-xs text-gray-600 leading-relaxed">
                        Formato optimizado para pliegos tamaño carta con <strong>24 etiquetas autoadhesivas (3 columnas × 8 filas)</strong>.
                        Cada sticker mide aprox. <strong>64 mm × 27 mm</strong>, con código de barras legible, datos institucionales CCISUR y área compacta para bordes o chasis sin obstruir puertos ni ventilación.
                    </p>
                    <div class="flex items-center gap-4 text-[11px] text-gray-500 pt-1">
                        <span class="flex items-center gap-1"><i class="fas fa-check text-emerald-600 text-[10px]"></i> Compatible con hojas estándar 3×8</span>
                        <span class="flex items-center gap-1"><i class="fas fa-check text-emerald-600 text-[10px]"></i> PDF vectorial nítido</span>
                    </div>
                </div>

                <!-- Tarjeta visual de la etiqueta real a escala -->
                <div class="w-full sm:w-72 shrink-0 rounded-lg border border-slate-300 border-t-4 border-t-brand-navy bg-white shadow-sm overflow-hidden flex flex-col justify-between p-3 space-y-2">
                    <!-- Encabezado con logo nítido sobre blanco -->
                    <div class="flex items-center justify-between border-b border-gray-100 pb-1.5">
                        <img src="{{ asset('Logo/logo_devo.png') }}" class="h-5 w-auto object-contain" alt="CCISUR">
                        <span class="text-[9px] uppercase font-bold text-brand-navy tracking-wider">Activo Fijo <span class="text-brand-gold-600">·</span> CCISUR</span>
                    </div>

                    <!-- Código a ancho completo -->
                    <div class="text-sm font-black text-brand-navy tracking-tight">
                        INV-DIS-2026-0095
                    </div>

                    <!-- Nombre -->
                    <div class="text-xs font-bold text-gray-800 truncate">
                        Laptop HP ProBook 450 G9
                    </div>

                    <!-- Serie y Sede -->
                    <div class="flex items-center justify-between text-[10px] text-gray-500 font-mono">
                        <span class="font-bold text-slate-700">S/N: HP-TEST-2026-01</span>
                        <span class="font-sans font-bold px-1.5 py-0.5 bg-slate-100 text-slate-600 rounded text-[9px] uppercase">Choluteca</span>
                    </div>

                    <!-- Pie -->
                    <div class="pt-1.5 border-t border-slate-100 flex justify-between items-center text-[8px] font-bold text-slate-400 uppercase tracking-wider">
                        <span>Propiedad Institucional</span>
                        <span class="text-amber-700">No Remover</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Barra flotante de selección activa con persistencia entre páginas -->
        <div x-show="seleccionados.length > 0" x-cloak
            class="rounded-xl bg-amber-50 border border-amber-200 p-3.5 sm:p-4 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 shadow-xs transition">
            <div class="flex items-center gap-2.5 sm:gap-3">
                <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                    <i class="fas fa-check-double text-xs sm:text-sm"></i>
                </div>
                <div class="min-w-0">
                    <span class="text-xs sm:text-sm font-bold text-brand-navy block sm:inline">
                        <span x-text="seleccionados.length"></span> bienes seleccionados
                    </span>
                    <span class="text-[11px] sm:text-xs text-amber-800 block sm:inline sm:ml-2">
                        (<strong x-text="totalHojas"></strong> <span x-text="totalHojas === 1 ? 'hoja carta' : 'hojas carta'"></span> de 24)
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:flex items-center gap-2 w-full sm:w-auto">
                <button type="button" @click="modalSeleccionados = true"
                    class="w-full sm:w-auto justify-center text-xs font-semibold text-brand-navy hover:bg-amber-100 px-3 py-2 rounded-lg border border-amber-300 bg-white transition cursor-pointer flex items-center gap-1.5 shadow-2xs">
                    <i class="fas fa-list-check text-brand-gold"></i>
                    <span>Ver lista</span>
                    <span class="px-1.5 py-0.2 rounded-full bg-brand-navy text-white text-[10px] font-bold" x-text="seleccionados.length"></span>
                </button>

                <button type="button" @click="limpiarSeleccion()"
                    class="w-full sm:w-auto justify-center text-xs font-semibold text-gray-600 hover:text-red-600 px-3 py-2 rounded-lg border border-gray-300 bg-white transition cursor-pointer flex items-center gap-1">
                    <i class="fas fa-times-circle text-[11px]"></i>
                    <span>Deseleccionar</span>
                </button>
            </div>
        </div>

        <!-- Panel de Filtros Avanzados (Colapsable) -->
        <div x-show="mostrarFiltros" x-cloak
            class="bg-white p-5 rounded-xl shadow-sm border border-gray-100 space-y-4 transition">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-brand-navy uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fas fa-filter text-brand-gold"></i> Filtros de Búsqueda
                    </span>
                    @if ($conteoFiltrosActivos > 0)
                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-amber-100 text-amber-800 border border-amber-200">
                            {{ $conteoFiltrosActivos }} {{ $conteoFiltrosActivos === 1 ? 'activo' : 'activos' }}
                        </span>
                    @endif
                </div>

                <div class="flex items-center gap-3">
                    @if ($hayFiltrosActivos)
                        <a href="{{ route('etiquetas.index') }}"
                            class="text-xs font-semibold text-brand-gold-700 hover:text-brand-navy transition flex items-center gap-1">
                            <i class="fas fa-undo text-[10px]"></i> Limpiar filtros
                        </a>
                    @endif

                    <button type="button" @click="mostrarFiltros = false"
                        aria-label="Ocultar panel de filtros"
                        title="Ocultar panel de filtros"
                        class="text-xs font-semibold text-gray-400 hover:text-gray-600 p-1 transition cursor-pointer">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>

            <form method="GET" action="{{ route('etiquetas.index') }}"
                x-data="{
                    fechaDesde: @js($fechaDesde ?? ''),
                    fechaHasta: @js($fechaHasta ?? ''),
                    get fechasInvertidas() {
                        return this.fechaDesde && this.fechaHasta && this.fechaDesde > this.fechaHasta;
                    },
                    validarSubmit(e) {
                        if (this.fechasInvertidas) {
                            e.preventDefault();
                            this.fechaHasta = this.fechaDesde;
                        }
                    }
                }"
                @submit="validarSubmit($event)"
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Tipo de bien -->
                <div>
                    <label for="tipo_bien" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                        Tipo de Bien
                    </label>
                    <select id="tipo_bien" name="tipo_bien"
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                        <option value="todos" @selected($tipoBien === 'todos')>Todos los bienes</option>
                        <option value="dispositivo" @selected($tipoBien === 'dispositivo')>Solo Dispositivos</option>
                        <option value="mobiliario" @selected($tipoBien === 'mobiliario')>Solo Mobiliario</option>
                    </select>
                </div>

                <!-- Condición / Estado de Registro (Activos o Dados de Baja) -->
                <div>
                    <label for="condicion" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                        Condición / Estado
                    </label>
                    <select id="condicion" name="condicion"
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                        <option value="todos" @selected(($condicion ?? 'todos') === 'todos')>Todos (Activos, Taller y Bajas)</option>
                        <option value="activos" @selected(($condicion ?? 'todos') === 'activos')>Solo Operativos</option>
                        <option value="taller" @selected(($condicion ?? 'todos') === 'taller')>Solo en Taller / Reparación</option>
                        <option value="bajas" @selected(($condicion ?? 'todos') === 'bajas')>Solo Dados de Baja</option>
                    </select>
                </div>

                <!-- Sede -->
                <div>
                    <label for="ubicacion" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                        Sede / Ubicación
                    </label>
                    <select id="ubicacion" name="ubicacion"
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                        <option value="">Todas las sedes</option>
                        @foreach ($ubicaciones as $ub)
                            <option value="{{ $ub }}" @selected($ubicacion === $ub)>{{ $ub }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Categoría / Tipo de activo con búsqueda rápida -->
                <div x-data="{
                    todasCategorias: @js($categorias),
                    busqueda: @js($categoria ?? ''),
                    abierto: false,
                    get categoriasFiltradas() {
                        const q = (this.busqueda || '').trim().toLowerCase();
                        if (!q) {
                            return this.todasCategorias;
                        }
                        return this.todasCategorias.filter(c => c.toLowerCase().includes(q));
                    },
                    seleccionar(c) {
                        this.busqueda = c;
                        this.abierto = false;
                    },
                    limpiar() {
                        this.busqueda = '';
                        this.abierto = false;
                    }
                }" class="relative">
                    <label for="filtro_categoria" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                        Categoría / Tipo
                    </label>
                    <div class="relative">
                        <input type="text" id="filtro_categoria" name="categoria"
                            x-model="busqueda"
                            @focus="abierto = true"
                            @input="abierto = true"
                            @keydown.escape="abierto = false"
                            @keydown.enter.prevent="if (abierto && categoriasFiltradas.length > 0) { seleccionar(categoriasFiltradas[0]); } else { $el.closest('form').submit(); }"
                            autocomplete="off"
                            placeholder="Todas (escribir para buscar...)"
                            class="block w-full rounded-lg border-gray-300 pr-14 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">

                        <div class="absolute inset-y-0 right-0 flex items-center pr-2 gap-1 text-gray-400">
                            <button type="button" x-show="busqueda" x-cloak @click="limpiar()"
                                title="Quitar filtro de categoría"
                                class="p-0.5 hover:text-red-500 focus:outline-none">
                                <i class="fas fa-times text-xs"></i>
                            </button>
                            <button type="button" @mousedown.prevent @click="abierto = !abierto" tabindex="-1"
                                class="p-0.5 hover:text-gray-600 focus:outline-none">
                                <i class="fas fa-chevron-down text-xs transition-transform duration-150" :class="abierto ? 'rotate-180' : ''"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Dropdown con scroll -->
                    <div x-show="abierto" x-cloak
                        @mousedown.outside="abierto = false"
                        class="absolute z-30 mt-1 w-full bg-white rounded-lg shadow-lg border border-gray-200 max-h-56 overflow-y-auto text-sm divide-y divide-gray-100">
                        <div class="py-1">
                            <button type="button"
                                @click="limpiar()"
                                class="w-full text-left px-3 py-1.5 hover:bg-gray-100 flex items-center justify-between text-gray-500 text-xs italic">
                                <span>-- Todas las categorías --</span>
                                <span x-show="!busqueda" class="text-brand-navy font-bold">✓</span>
                            </button>
                            <template x-for="c in categoriasFiltradas" :key="c">
                                <button type="button"
                                    @click="seleccionar(c)"
                                    class="w-full text-left px-3 py-1.5 hover:bg-amber-50 hover:text-brand-navy flex items-center justify-between text-gray-700 transition-colors">
                                    <span x-text="c"></span>
                                    <span x-show="(busqueda || '').toLowerCase() === c.toLowerCase()" class="text-amber-600 font-bold text-xs">✓</span>
                                </button>
                            </template>
                            <template x-if="categoriasFiltradas.length === 0">
                                <div class="px-3 py-2 text-xs text-gray-400 italic">
                                    No hay categorías que coincidan
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Orden de visualización -->
                <div>
                    <label for="orden" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                        Orden
                    </label>
                    <select id="orden" name="orden"
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold font-medium">
                        <option value="recientes" @selected(($orden ?? 'recientes') === 'recientes')>Más recientes primero</option>
                        <option value="antiguos" @selected(($orden ?? 'recientes') === 'antiguos')>Más antiguos primero</option>
                        <option value="codigo" @selected(($orden ?? 'recientes') === 'codigo')>Por código (A - Z)</option>
                    </select>
                </div>

                <!-- Fecha Desde -->
                <div>
                    <label for="fecha_desde" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                        Registrado desde
                    </label>
                    <input type="date" id="fecha_desde" name="fecha_desde"
                        x-model="fechaDesde"
                        :max="fechaHasta || null"
                        @change="if (fechaHasta && fechaDesde && fechaDesde > fechaHasta) fechaHasta = fechaDesde"
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                </div>

                <!-- Fecha Hasta -->
                <div>
                    <label for="fecha_hasta" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                        Registrado hasta
                    </label>
                    <input type="date" id="fecha_hasta" name="fecha_hasta"
                        x-model="fechaHasta"
                        :min="fechaDesde || null"
                        @change="if (fechaDesde && fechaHasta && fechaHasta < fechaDesde) fechaDesde = fechaHasta"
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                    <template x-if="fechasInvertidas">
                        <p class="text-[11px] text-red-600 font-semibold mt-1 flex items-center gap-1">
                            <i class="fas fa-exclamation-triangle text-[10px]"></i> No puede ser anterior a la fecha inicial.
                        </p>
                    </template>
                </div>

                <!-- Buscador por texto -->
                <div class="sm:col-span-2">
                    <label for="buscar" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                        Buscar por etiqueta, nombre o serie
                    </label>
                    <div class="flex gap-2">
                        <input type="text" id="buscar" name="buscar" value="{{ $buscar }}"
                            placeholder="Ej. INV-DIS-2026, Laptop, Dell..."
                            class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">

                        <button type="submit"
                            class="px-5 py-2 bg-brand-navy text-white text-sm font-semibold rounded-lg hover:bg-brand-navy-700 transition shrink-0 cursor-pointer flex items-center gap-1.5 shadow-sm">
                            <i class="fas fa-search"></i>
                            <span>Filtrar</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        @if ($hayFiltrosActivos)
            <!-- Recordatorio sutil cuando los filtros están colapsados pero hay filtros aplicados -->
            <div x-show="!mostrarFiltros" x-cloak
                class="flex items-center justify-between text-xs bg-amber-50/80 border border-amber-200 px-4 py-2.5 rounded-xl text-amber-900 shadow-sm transition">
                <div class="flex items-center gap-2 flex-wrap">
                    <i class="fas fa-filter text-amber-600 text-xs"></i>
                    <span>Hay <strong>{{ $conteoFiltrosActivos }}</strong> {{ $conteoFiltrosActivos === 1 ? 'filtro aplicado' : 'filtros aplicados' }} a la lista actual.</span>
                    <button type="button" @click="mostrarFiltros = true" class="underline font-bold text-brand-navy hover:text-brand-gold ml-1 cursor-pointer">
                        Ver o modificar filtros
                    </button>
                </div>
                <a href="{{ route('etiquetas.index') }}" class="text-xs font-semibold text-amber-800 hover:text-red-700 underline shrink-0">
                    Limpiar todo
                </a>
            </div>
        @endif

        <!-- Tabla de Bienes para Etiquetar -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-3 sm:p-4 border-b border-gray-100 bg-gray-50/70 flex flex-wrap items-center justify-between gap-2 sm:gap-3">
                <div class="flex items-center gap-2 sm:gap-3">
                    <label class="inline-flex items-center gap-2 cursor-pointer text-xs sm:text-sm font-semibold text-brand-navy">
                        <input type="checkbox" @click="togglePagina()"
                            :checked="todosPaginaSeleccionados"
                            class="rounded border-gray-300 text-brand-navy focus:ring-brand-gold h-4 w-4">
                        <span>Seleccionar página (<span x-text="uidsPagina.length"></span>)</span>
                    </label>
                </div>

                <span class="text-[11px] sm:text-xs text-gray-500">
                    Mostrando {{ $paginatedItems->firstItem() ?? 0 }} - {{ $paginatedItems->lastItem() ?? 0 }} de {{ $paginatedItems->total() }} bienes
                </span>
            </div>

            <!-- Vista de Tabla para Escritorio y Tablet (md+) -->
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase tracking-wider text-left">
                        <tr>
                            <th scope="col" class="w-10 px-3 py-3 text-center">
                                <span class="sr-only">Seleccionar</span>
                            </th>
                            <th scope="col" class="px-4 py-3 w-56">Código y Estado</th>
                            <th scope="col" class="px-4 py-3">Descripción / Serie</th>
                            <th scope="col" class="px-4 py-3 w-44">Sede y Registro</th>
                            <th scope="col" class="px-3 py-3 text-right w-24">Individual</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($paginatedItems as $item)
                            <tr class="hover:bg-amber-50/40 transition-colors"
                                :class="estaSeleccionado('{{ $item['uid'] }}') ? 'bg-amber-50/60' : ''">
                                <!-- Checkbox -->
                                <td class="px-3 py-3 text-center">
                                    <input type="checkbox" value="{{ $item['uid'] }}"
                                        x-model="seleccionados"
                                        class="rounded border-gray-300 text-brand-navy focus:ring-brand-gold cursor-pointer">
                                </td>

                                <!-- Código + Badges (Tipo y Estado) -->
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-mono font-bold text-brand-navy text-sm">
                                        {{ $item['etiqueta'] }}
                                    </div>
                                    <div class="flex items-center gap-1.5 mt-1 flex-wrap">
                                        @if ($item['tipo_modelo'] === 'dispositivo')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                                <i class="fas fa-laptop text-[9px]"></i> Dispositivo
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                                <i class="fas fa-couch text-[9px]"></i> Mobiliario
                                            </span>
                                        @endif

                                        @if ($item['es_baja'])
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-700 border border-gray-300" title="Dado de baja el {{ $item['deleted_at'] ?? '' }}">
                                                <i class="fas fa-archive text-[9px] text-gray-500"></i> Dado de baja
                                            </span>
                                        @elseif (str_contains(strtolower($item['estado'] ?? ''), 'reparación') || str_contains(strtolower($item['estado'] ?? ''), 'revisión'))
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                                                <i class="fas fa-tools text-[9px]"></i> En taller
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <i class="fas fa-check text-[9px]"></i> Operativo
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <!-- Descripción + Serie/Modelo -->
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-gray-900 text-sm">
                                        {{ $item['nombre'] }}
                                    </div>
                                    <div class="text-xs text-gray-500 flex items-center gap-2 mt-0.5 flex-wrap">
                                        <span>{{ $item['subtitulo'] }}</span>
                                        @if ($item['n_serie'])
                                            <span class="text-gray-300">·</span>
                                            <span class="font-mono text-gray-600 font-medium">S/N: {{ $item['n_serie'] }}</span>
                                        @elseif (!empty($item['tipo']))
                                            <span class="text-gray-300">·</span>
                                            <span class="text-gray-600 font-medium">{{ $item['tipo'] }}</span>
                                        @endif
                                    </div>
                                </td>

                                <!-- Sede y Fecha de Registro -->
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-800 flex items-center gap-1.5">
                                        <i class="fas fa-map-marker-alt text-[11px] text-brand-gold-600"></i>
                                        <span>{{ $item['ubicacion'] }}</span>
                                    </div>
                                    <div class="text-xs text-gray-500 mt-0.5">
                                        Reg: {{ $item['fecha_registro'] ?? '—' }}
                                    </div>
                                </td>

                                <!-- Botón Individual -->
                                <td class="px-3 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('etiquetas.individual', ['tipo' => $item['tipo_modelo'], 'id' => $item['id']]) }}"
                                        target="_blank"
                                        title="Imprimir solo esta etiqueta"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg text-brand-navy bg-gray-100 hover:bg-brand-navy hover:text-white transition shadow-xs">
                                        <i class="fas fa-print text-[11px]"></i>
                                        <span>PDF</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-gray-400">
                                    <i class="fas fa-tags text-4xl mb-3 text-gray-300 block"></i>
                                    No se encontraron bienes con los filtros seleccionados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Vista de Tarjetas para Pantallas Móviles (< md) -->
            <div class="md:hidden divide-y divide-gray-100 bg-white">
                @forelse ($paginatedItems as $item)
                    <div class="p-3.5 space-y-2.5 transition-colors"
                        :class="estaSeleccionado('{{ $item['uid'] }}') ? 'bg-amber-50/60' : 'hover:bg-gray-50/50'">
                        
                        <!-- Fila 1: Checkbox + Código + Botón Individual -->
                        <div class="flex items-center justify-between gap-2">
                            <label class="inline-flex items-center gap-2.5 cursor-pointer min-w-0 flex-1">
                                <input type="checkbox" value="{{ $item['uid'] }}"
                                    x-model="seleccionados"
                                    class="rounded border-gray-300 text-brand-navy focus:ring-brand-gold cursor-pointer h-4 w-4 shrink-0">
                                <span class="font-mono font-bold text-brand-navy text-sm truncate">
                                    {{ $item['etiqueta'] }}
                                </span>
                            </label>

                            <a href="{{ route('etiquetas.individual', ['tipo' => $item['tipo_modelo'], 'id' => $item['id']]) }}"
                                target="_blank"
                                title="Imprimir solo esta etiqueta"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-lg text-brand-navy bg-gray-100 hover:bg-brand-navy hover:text-white transition shadow-2xs shrink-0">
                                <i class="fas fa-print text-[11px]"></i>
                                <span>PDF</span>
                            </a>
                        </div>

                        <!-- Fila 2: Nombre y Detalles / Serie -->
                        <div>
                            <div class="font-semibold text-gray-900 text-sm leading-snug">
                                {{ $item['nombre'] }}
                            </div>
                            <div class="text-xs text-gray-500 mt-0.5 flex items-center gap-1.5 flex-wrap">
                                <span>{{ $item['subtitulo'] }}</span>
                                @if ($item['n_serie'])
                                    <span class="text-gray-300">·</span>
                                    <span class="font-mono text-gray-600 font-medium">S/N: {{ $item['n_serie'] }}</span>
                                @elseif (!empty($item['tipo']))
                                    <span class="text-gray-300">·</span>
                                    <span class="font-medium text-gray-600">{{ $item['tipo'] }}</span>
                                @endif
                            </div>
                        </div>

                        <!-- Fila 3: Badges de Tipo y Estado + Sede y Fecha -->
                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-gray-100 text-xs flex-wrap">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                @if ($item['tipo_modelo'] === 'dispositivo')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                        <i class="fas fa-laptop text-[9px]"></i> Dispositivo
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i class="fas fa-couch text-[9px]"></i> Mobiliario
                                    </span>
                                @endif

                                @if ($item['es_baja'])
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-700 border border-gray-300">
                                        <i class="fas fa-archive text-[9px] text-gray-500"></i> Baja
                                    </span>
                                @elseif (str_contains(strtolower($item['estado'] ?? ''), 'reparación') || str_contains(strtolower($item['estado'] ?? ''), 'revisión'))
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                                        <i class="fas fa-tools text-[9px]"></i> Taller
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="fas fa-check text-[9px]"></i> Operativo
                                    </span>
                                @endif
                            </div>

                            <div class="text-[11px] text-gray-500 flex items-center gap-1.5 shrink-0 ml-auto">
                                <span class="flex items-center gap-1">
                                    <i class="fas fa-map-marker-alt text-[10px] text-brand-gold-600"></i>
                                    {{ $item['ubicacion'] }}
                                </span>
                                <span class="text-gray-300">·</span>
                                <span>Reg: {{ $item['fecha_registro'] ?? '—' }}</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="px-6 py-10 text-center text-gray-400">
                        <i class="fas fa-tags text-3xl mb-2 text-gray-300 block"></i>
                        No se encontraron bienes con los filtros seleccionados.
                    </div>
                @endforelse
            </div>

            <!-- Paginación -->
            @if ($paginatedItems->hasPages())
                <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                    {{ $paginatedItems->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Compacto de Bienes Seleccionados -->
        <div x-show="modalSeleccionados" x-cloak
            @keydown.escape.window="modalSeleccionados = false"
            class="fixed inset-0 z-50 overflow-y-auto"
            aria-labelledby="modal-titulo" role="dialog" aria-modal="true">
            
            <!-- Backdrop -->
            <div x-show="modalSeleccionados"
                x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
                @click="modalSeleccionados = false"></div>

            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <div x-show="modalSeleccionados"
                    x-transition:enter="ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg border border-slate-200">
                    
                    <!-- Encabezado del Modal -->
                    <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between bg-slate-50/70">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                                <i class="fas fa-list-check text-sm"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-brand-navy" id="modal-titulo">
                                    Bienes Seleccionados para Imprimir
                                </h3>
                                <p class="text-xs text-gray-500">
                                    <span x-text="seleccionados.length"></span> activos seleccionados · <span x-text="totalHojas"></span> hoja(s) de 24 etiquetas
                                </p>
                            </div>
                        </div>

                        <button type="button" @click="modalSeleccionados = false"
                            aria-label="Cerrar modal de bienes seleccionados"
                            title="Cerrar modal"
                            class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg hover:bg-gray-100 transition cursor-pointer">
                            <i class="fas fa-times text-sm"></i>
                        </button>
                    </div>

                    <!-- Lista con Scroll -->
                    <div class="px-5 py-3 max-h-80 overflow-y-auto divide-y divide-gray-100">
                        <template x-for="item in listaSeleccionados" :key="item.uid">
                            <div class="py-2.5 flex items-center justify-between gap-3 hover:bg-slate-50/60 px-2 rounded-lg transition-colors">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-mono text-xs font-bold text-brand-navy" x-text="item.etiqueta"></span>
                                        <span x-show="item.tipo_modelo === 'dispositivo'"
                                            class="px-1.5 py-0.2 text-[9px] font-bold rounded bg-blue-50 text-blue-700 border border-blue-200 uppercase">
                                            Dispositivo
                                        </span>
                                        <span x-show="item.tipo_modelo === 'mobiliario'"
                                            class="px-1.5 py-0.2 text-[9px] font-bold rounded bg-amber-50 text-amber-700 border border-amber-200 uppercase">
                                            Mobiliario
                                        </span>
                                        <span x-show="item.es_baja"
                                            class="px-1.5 py-0.2 text-[9px] font-bold rounded bg-gray-100 text-gray-700 border border-gray-300 uppercase">
                                            Baja
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-700 truncate font-medium mt-0.5" x-text="item.nombre"></p>
                                    <div class="flex items-center gap-2 text-[10px] text-gray-400 font-mono mt-0.5">
                                        <span x-show="item.serie" x-text="'S/N: ' + item.serie"></span>
                                        <span x-show="item.ubicacion" class="font-sans font-semibold text-slate-500" x-text="'· ' + item.ubicacion"></span>
                                    </div>
                                </div>

                                <button type="button" @click="quitarItem(item.uid)"
                                    title="Quitar este bien de la selección"
                                    class="shrink-0 p-1.5 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition cursor-pointer">
                                    <i class="fas fa-trash-alt text-xs"></i>
                                </button>
                            </div>
                        </template>

                        <div x-show="seleccionados.length === 0" class="py-8 text-center text-gray-400 text-xs">
                            <i class="fas fa-inbox text-3xl mb-2 text-gray-300 block"></i>
                            No tienes ningún bien seleccionado.
                        </div>
                    </div>

                    <!-- Pie del Modal -->
                    <div class="px-4 py-3 sm:px-5 sm:py-3.5 border-t border-gray-100 bg-gray-50 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-2.5">
                        <button type="button" @click="limpiarSeleccion()" :disabled="seleccionados.length === 0"
                            :class="seleccionados.length === 0 ? 'opacity-40 cursor-not-allowed' : 'hover:text-red-700'"
                            class="text-xs font-semibold text-red-600 transition flex items-center justify-center sm:justify-start gap-1 py-1 cursor-pointer">
                            <i class="fas fa-trash text-[11px]"></i>
                            <span>Vaciar lista</span>
                        </button>

                        <div class="flex items-center gap-2 w-full sm:w-auto">
                            <button type="button" @click="modalSeleccionados = false"
                                class="flex-1 sm:flex-none px-3.5 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-xl transition cursor-pointer text-center">
                                Cerrar
                            </button>

                            <form action="{{ route('etiquetas.pdf') }}" method="POST" target="_blank" class="flex-1 sm:flex-none m-0">
                                @csrf
                                <template x-for="uid in seleccionados" :key="uid">
                                    <input type="hidden" name="items[]" :value="uid">
                                </template>

                                <button type="submit"
                                    :disabled="seleccionados.length === 0"
                                    :class="seleccionados.length === 0 ? 'opacity-50 cursor-not-allowed bg-gray-400' : 'bg-brand-navy hover:bg-brand-navy-700 shadow-md'"
                                    class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs font-semibold text-white rounded-xl transition focus:outline-none focus:ring-2 focus:ring-brand-gold cursor-pointer whitespace-nowrap">
                                    <i class="fas fa-print"></i>
                                    <span>Descargar Pliego</span>
                                    <span class="px-1.5 py-0.2 rounded-full bg-brand-gold text-brand-navy font-bold text-[10px]" x-text="seleccionados.length"></span>
                                </button>
                            </form>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>
</x-app-layout>
