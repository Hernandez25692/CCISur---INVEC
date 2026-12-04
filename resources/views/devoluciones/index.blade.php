<x-app-layout>
    @php
        $conteoFiltrosActivos = 0;
        if (request()->filled('buscar')) $conteoFiltrosActivos++;
        if (request()->filled('tipo')) $conteoFiltrosActivos++;
        if (request()->filled('sede')) $conteoFiltrosActivos++;
        if (request('estado_acta', 'activas') !== 'activas') $conteoFiltrosActivos++;
        if (request()->filled('estado')) $conteoFiltrosActivos++;
        if (request()->filled('fecha_inicio')) $conteoFiltrosActivos++;
        if (request()->filled('fecha_fin')) $conteoFiltrosActivos++;
        $hayFiltros = $conteoFiltrosActivos > 0;
    @endphp

    <div class="py-4 space-y-6" x-data="{ mostrarFiltros: @js((bool) $hayFiltros) }">
        <!-- Encabezado -->
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-brand-navy">Actas de Devolución</h1>
                <p class="mt-1 text-sm text-gray-500">Control formal de recepciones, estado físico del bien y finiquito de responsabilidad</p>
            </div>
            <div class="flex flex-wrap xl:flex-nowrap items-center gap-2 sm:gap-2.5 shrink-0">
                <!-- Botón Toggle Filtros -->
                <button type="button" @click="mostrarFiltros = !mostrarFiltros"
                    class="inline-flex items-center justify-center gap-2 px-3 sm:px-3.5 py-2 sm:py-2.5 rounded-lg border border-gray-300 bg-white text-gray-700 text-xs sm:text-sm font-semibold shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-gold transition cursor-pointer whitespace-nowrap shrink-0">
                    <i class="fas fa-filter text-brand-gold"></i>
                    <span>Filtros</span>
                    @if ($conteoFiltrosActivos > 0)
                        <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-brand-navy text-white font-bold leading-none">
                            {{ $conteoFiltrosActivos }}
                        </span>
                    @endif
                    <i class="fas fa-chevron-down text-[10px] text-gray-400 transition-transform duration-200" :class="mostrarFiltros ? 'rotate-180' : ''"></i>
                </button>

                <button type="button"
                    onclick="const f = document.getElementById('filtroDevolucionesForm'); if (f) { const oldAction = f.action; f.action = '{{ route('devoluciones.exportar') }}'; f.submit(); f.action = oldAction; } else { window.location.href = '{{ route('devoluciones.exportar', request()->query()) }}'; }"
                    class="inline-flex items-center justify-center gap-2 px-3 sm:px-3.5 py-2 sm:py-2.5 rounded-lg bg-emerald-600 text-white text-xs sm:text-sm font-semibold shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition cursor-pointer whitespace-nowrap shrink-0"
                    title="Exportar listado a Excel con los filtros aplicados">
                    <i class="fas fa-file-excel text-sm" aria-hidden="true"></i>
                    <span>Exportar Excel</span>
                </button>
                <a href="{{ route('devoluciones.bajas') }}"
                    class="inline-flex items-center justify-center gap-2 px-3 sm:px-3.5 py-2 sm:py-2.5 rounded-lg border border-gray-300 bg-white text-gray-700 text-xs sm:text-sm font-semibold shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-gold transition whitespace-nowrap shrink-0">
                    <i class="fas fa-archive text-xs text-gray-500" aria-hidden="true"></i>
                    <span>Dados de baja</span>
                    @if (($totalAnuladas ?? 0) > 0)
                        <span class="px-2 py-0.5 text-xs rounded-full bg-gray-200 text-gray-800 font-bold">
                            {{ $totalAnuladas }}
                        </span>
                    @endif
                </a>
                @can('admin')
                    <a href="{{ route('devoluciones.create') }}"
                        class="inline-flex items-center justify-center gap-2 px-3.5 sm:px-4 py-2 sm:py-2.5 rounded-lg bg-brand-gold text-brand-navy text-xs sm:text-sm font-semibold shadow-sm hover:bg-brand-gold-400 focus:outline-none focus:ring-2 focus:ring-brand-gold focus:ring-offset-2 transition whitespace-nowrap shrink-0">
                        <i class="fas fa-plus text-xs" aria-hidden="true"></i>
                        <span>Registrar Devolución</span>
                    </a>
                @endcan
            </div>
        </div>

        {{-- Alertas de sesión --}}
        @if (session('success'))
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm flex items-center justify-between shadow-2xs">
                <div class="flex items-center gap-2.5">
                    <i class="fas fa-check-circle text-emerald-600 text-base" aria-hidden="true"></i>
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs sm:text-sm flex items-center justify-between shadow-2xs">
                <div class="flex items-center gap-2.5">
                    <i class="fas fa-exclamation-circle text-red-600 text-base" aria-hidden="true"></i>
                    <span>{{ session('error') }}</span>
                </div>
            </div>
        @endif

        {{-- Tarjetas de Métricas ejecutivas (2x2 en móvil con títulos legibles) --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
            {{-- Total Devoluciones --}}
            <div class="p-3 sm:p-4 rounded-xl border border-gray-200 bg-white shadow-sm flex flex-col justify-between">
                <div>
                    <p class="text-[11px] sm:text-xs font-semibold text-gray-500 uppercase tracking-wide leading-tight min-h-[2rem] flex items-center">
                        Total Devoluciones
                    </p>
                    <div class="mt-1 sm:mt-2 flex items-center justify-between">
                        <p class="text-xl sm:text-2xl font-bold text-brand-navy">{{ number_format($metricas['total']) }}</p>
                        <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg bg-brand-navy/10 text-brand-navy flex items-center justify-center shrink-0">
                            <i class="fas fa-file-invoice text-sm sm:text-lg" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
                <p class="mt-2 pt-1.5 sm:pt-2 border-t border-gray-100 text-[10px] sm:text-xs text-gray-500 truncate">
                    Actas de entrega emitidas
                </p>
            </div>

            {{-- Devoluciones Este Mes --}}
            <div class="p-3 sm:p-4 rounded-xl border border-gray-200 bg-white shadow-sm flex flex-col justify-between">
                <div>
                    <p class="text-[11px] sm:text-xs font-semibold text-gray-500 uppercase tracking-wide leading-tight min-h-[2rem] flex items-center">
                        Devoluciones del Mes
                    </p>
                    <div class="mt-1 sm:mt-2 flex items-center justify-between">
                        <p class="text-xl sm:text-2xl font-bold text-blue-600">{{ number_format($metricas['mes']) }}</p>
                        <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                            <i class="fas fa-calendar-check text-sm sm:text-lg" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
                <p class="mt-2 pt-1.5 sm:pt-2 border-t border-gray-100 text-[10px] sm:text-xs text-gray-500 truncate">
                    Registradas mes en curso
                </p>
            </div>

            {{-- Recibidos Operativos --}}
            <div class="p-3 sm:p-4 rounded-xl border border-gray-200 bg-white shadow-sm flex flex-col justify-between">
                <div>
                    <p class="text-[11px] sm:text-xs font-semibold text-gray-500 uppercase tracking-wide leading-tight min-h-[2rem] flex items-center">
                        Recibidos Operativos
                    </p>
                    <div class="mt-1 sm:mt-2 flex items-center justify-between">
                        <p class="text-xl sm:text-2xl font-bold text-emerald-600">{{ number_format($metricas['buen_estado']) }}</p>
                        <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                            <i class="fas fa-check-double text-sm sm:text-lg" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
                <div class="mt-2 pt-1.5 sm:pt-2 border-t border-gray-100 flex items-center gap-1.5 text-[10px] sm:text-xs text-emerald-700 font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
                    <span class="truncate">Disponibles inventario</span>
                </div>
            </div>

            {{-- Dañados o En Revisión --}}
            <div class="p-3 sm:p-4 rounded-xl border border-gray-200 bg-white shadow-sm flex flex-col justify-between">
                <div>
                    <p class="text-[11px] sm:text-xs font-semibold text-gray-500 uppercase tracking-wide leading-tight min-h-[2rem] flex items-center">
                        Dañados / En Revisión
                    </p>
                    <div class="mt-1 sm:mt-2 flex items-center justify-between">
                        <p class="text-xl sm:text-2xl font-bold text-red-600">{{ number_format($metricas['no_asignables']) }}</p>
                        <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                            <i class="fas fa-tools text-sm sm:text-lg" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
                <p class="mt-2 pt-1.5 sm:pt-2 border-t border-gray-100 text-[10px] sm:text-xs text-red-600 font-medium truncate">
                    No aplican para asignación
                </p>
            </div>
        </div>

        {{-- Panel de Filtros (Colapsable) --}}
        <div x-show="mostrarFiltros" x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">

            <div class="px-4 sm:px-5 pt-4 pb-2.5 flex items-center justify-between border-b border-gray-100">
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
                <button type="button" @click="mostrarFiltros = false"
                    class="text-gray-400 hover:text-gray-600 text-xs flex items-center gap-1 transition cursor-pointer">
                    <i class="fas fa-times"></i> Ocultar
                </button>
            </div>

            <form id="filtroDevolucionesForm" method="GET" action="{{ route('devoluciones.index') }}"
                x-data="{ fechaInicio: '{{ request('fecha_inicio') }}', fechaFin: '{{ request('fecha_fin') }}' }"
                class="p-4 sm:p-5 space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-7 gap-3 items-end">
                    {{-- Buscador general --}}
                    <div>
                        <label for="buscar" class="block text-xs font-semibold text-gray-600 mb-1">Buscar</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                <i class="fas fa-search text-xs" aria-hidden="true"></i>
                            </div>
                            <input type="text" name="buscar" id="buscar"
                                value="{{ request('buscar') }}"
                                placeholder="Correlativo, bien, custodio..."
                                class="block w-full pl-9 pr-3 py-2 text-xs rounded-lg border-gray-300 focus:border-brand-navy focus:ring-brand-navy shadow-xs placeholder-gray-400">
                        </div>
                    </div>

                    {{-- Tipo de Bien --}}
                    <div>
                        <label for="tipo" class="block text-xs font-semibold text-gray-600 mb-1">Tipo de Bien</label>
                        <select name="tipo" id="tipo"
                            class="block w-full py-2 px-3 text-xs rounded-lg border-gray-300 focus:border-brand-navy focus:ring-brand-navy shadow-xs">
                            <option value="">Todos los tipos</option>
                            <option value="dispositivo" {{ request('tipo') === 'dispositivo' ? 'selected' : '' }}>Dispositivos</option>
                            <option value="mobiliario" {{ request('tipo') === 'mobiliario' ? 'selected' : '' }}>Mobiliario</option>
                        </select>
                    </div>

                    {{-- Sede Institucional --}}
                    <div>
                        <label for="sede" class="block text-xs font-semibold text-gray-600 mb-1">Sede</label>
                        <select name="sede" id="sede"
                            class="block w-full py-2 px-3 text-xs rounded-lg border-gray-300 focus:border-brand-navy focus:ring-brand-navy shadow-xs">
                            <option value="">Todas las sedes</option>
                            @foreach (\App\Models\Empleado::UBICACIONES as $u)
                                <option value="{{ $u }}" {{ request('sede') === $u ? 'selected' : '' }}>Sede {{ $u }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Estado al Devolver --}}
                    <div>
                        <label for="estado" class="block text-xs font-semibold text-gray-600 mb-1">Estado al Recibir</label>
                        <select name="estado" id="estado"
                            class="block w-full py-2 px-3 text-xs rounded-lg border-gray-300 focus:border-brand-navy focus:ring-brand-navy shadow-xs">
                            <option value="">Todos los estados</option>
                            @foreach (\App\Models\Devolucion::ESTADOS_DEVOLUCION as $est)
                                <option value="{{ $est }}" {{ request('estado') === $est ? 'selected' : '' }}>
                                    {{ \App\Models\Dispositivo::ESTADOS_CORTOS[$est] ?? $est }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Estado del Acta --}}
                    <div>
                        <label for="estado_acta" class="block text-xs font-semibold text-gray-600 mb-1">Estado de Acta</label>
                        <select name="estado_acta" id="estado_acta"
                            class="block w-full py-2 px-3 text-xs rounded-lg border-gray-300 focus:border-brand-navy focus:ring-brand-navy shadow-xs">
                            <option value="activas" {{ ($estadoActa ?? 'activas') === 'activas' ? 'selected' : '' }}>Activas / Válidas</option>
                            <option value="todas" {{ ($estadoActa ?? '') === 'todas' ? 'selected' : '' }}>Todas (Historial completo)</option>
                        </select>
                    </div>

                    {{-- Fecha Inicio --}}
                    <div>
                        <label for="fecha_inicio" class="block text-xs font-semibold text-gray-600 mb-1">Desde</label>
                        <input type="date" name="fecha_inicio" id="fecha_inicio"
                            x-model="fechaInicio"
                            :max="fechaFin || '{{ date('Y-m-d') }}'"
                            value="{{ request('fecha_inicio') }}"
                            class="block w-full min-w-[130px] py-2 px-3 text-xs rounded-lg border-gray-300 focus:border-brand-navy focus:ring-brand-navy shadow-xs">
                    </div>

                    {{-- Fecha Fin --}}
                    <div>
                        <label for="fecha_fin" class="block text-xs font-semibold text-gray-600 mb-1">Hasta</label>
                        <input type="date" name="fecha_fin" id="fecha_fin"
                            x-model="fechaFin"
                            :min="fechaInicio || undefined"
                            max="{{ date('Y-m-d') }}"
                            value="{{ request('fecha_fin') }}"
                            class="block w-full min-w-[130px] py-2 px-3 text-xs rounded-lg border-gray-300 focus:border-brand-navy focus:ring-brand-navy shadow-xs">
                    </div>
                </div>

                {{-- Botones de acción claramente visibles --}}
                <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100">
                    <a href="{{ route('devoluciones.index') }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-gray-300 bg-white text-gray-700 text-xs font-semibold hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-gold transition shadow-2xs"
                        title="Restablecer todos los filtros">
                        <i class="fas fa-undo text-[11px] text-gray-500" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </a>
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-brand-navy text-white text-xs font-semibold rounded-lg shadow-sm hover:bg-brand-navy-700 focus:outline-none focus:ring-2 focus:ring-brand-gold transition cursor-pointer"
                        title="Aplicar filtros de búsqueda">
                        <i class="fas fa-filter text-[11px]" aria-hidden="true"></i>
                        <span>Filtrar</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Tabla de Actas de Devolución --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            @if ($devoluciones->total() > 0)
                <div class="px-5 py-3 border-b border-gray-100 bg-gray-50/60 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-600">
                    <p>
                        Mostrando <span class="font-semibold text-brand-navy">{{ $devoluciones->firstItem() }}–{{ $devoluciones->lastItem() }}</span>
                        de <span class="font-semibold text-brand-navy">{{ $devoluciones->total() }}</span>
                        {{ $devoluciones->total() === 1 ? 'acta de devolución' : 'actas de devolución' }}
                    </p>
                    @if ($hayFiltros ?? false)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-brand-gold-50 text-brand-navy font-medium">
                            <i class="fas fa-filter text-[10px]" aria-hidden="true"></i>
                            Filtros aplicados
                        </span>
                    @endif
                </div>
            @endif

            {{-- Tabla para pantallas medianas y grandes (>= md) --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                    <thead class="bg-gray-50 text-gray-700 font-semibold uppercase tracking-wider text-[11px]">
                        <tr>
                            <th scope="col" class="px-2.5 py-3 whitespace-nowrap">Correlativo</th>
                            <th scope="col" class="px-2.5 py-3">Custodio Saliente</th>
                            <th scope="col" class="px-2 py-3 text-center">Tipo</th>
                            <th scope="col" class="px-2.5 py-3">Bien(es) y Placas</th>
                            <th scope="col" class="px-2 py-3 text-center whitespace-nowrap">Estado al Recibir</th>
                            <th scope="col" class="px-2 py-3 text-center whitespace-nowrap">Fecha</th>
                            <th scope="col" class="px-2 py-3 text-center whitespace-nowrap">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse ($devoluciones as $dev)
                            @php
                                $asig = $dev->asignacion;
                                $item = $dev->detalles->isNotEmpty()
                                    ? $dev->detalles->first()->bien
                                    : ($asig ? ($asig->tipo === \App\Models\Asignacion::TIPO_MOBILIARIO
                                        ? ($asig->mobiliario ?? \App\Models\Mobiliario::withTrashed()->find($asig->id_referencia))
                                        : ($asig->dispositivo ?? \App\Models\Dispositivo::withTrashed()->find($asig->id_referencia))) : null);

                                $tipoFiltro = request('tipo');
                                $esDevMultiple = $dev->detalles->count() > 1;
                                $tipoEfectivo = $dev->detalles->isNotEmpty()
                                    ? $dev->detalles->first()->tipo
                                    : ($asig?->tipo);
                                $detallesFiltrados = ($esDevMultiple && in_array($tipoFiltro, ['dispositivo', 'mobiliario']))
                                    ? $dev->detalles->where('tipo', $tipoFiltro)
                                    : $dev->detalles;
                                $conteoBienes = $detallesFiltrados->count();
                                $correlativo = 'DEV-INV-' . ($dev->fecha_devolucion ? $dev->fecha_devolucion->format('Y') : date('Y')) . '-' . str_pad((string) $dev->id, 4, '0', STR_PAD_LEFT);
                                $clasesEstado = \App\Models\Dispositivo::ESTADOS_CLASES[$dev->estado_devuelto] ?? 'bg-gray-50 text-gray-700 ring-gray-600/20';
                                $estadoCorto = match ($dev->estado_devuelto) {
                                    'En reparación / En revisión' => 'En reparación',
                                    'Usado / Segunda mano' => 'Usado',
                                    'Dañado / Defectuoso' => 'Dañado',
                                    default => $dev->estado_devuelto ?? 'No especificado',
                                };
                            @endphp
                            <tr class="hover:bg-brand-navy-50/30 transition">
                                {{-- Correlativo --}}
                                <td class="px-2.5 py-2.5 whitespace-nowrap">
                                    <div class="font-mono font-bold text-brand-navy">{{ $correlativo }}</div>
                                    <div class="text-[11px] text-gray-400 mt-0.5">Acta #{{ $dev->id }}</div>
                                </td>

                                {{-- Custodio Saliente / Área --}}
                                <td class="px-2.5 py-2.5">
                                    @if ($asig && $asig->es_area_comun)
                                        <div class="flex items-center gap-1.5">
                                            <span class="w-6 h-6 rounded-md bg-amber-50 text-brand-gold-700 flex items-center justify-center shrink-0">
                                                <i class="fas fa-building text-[10px]" aria-hidden="true"></i>
                                            </span>
                                            <div>
                                                <p class="font-bold text-gray-900 leading-tight">Área Común</p>
                                                <p class="text-[11px] text-gray-500 leading-tight">{{ $asig->area }}</p>
                                            </div>
                                        </div>
                                    @elseif ($asig && $asig->empleado)
                                        <div class="flex items-center gap-1.5">
                                            <div class="w-6 h-6 rounded-md bg-brand-navy text-brand-gold flex items-center justify-center font-bold text-[10px] shrink-0">
                                                {{ strtoupper(substr($asig->empleado->nombre_completo, 0, 1)) }}
                                            </div>
                                            <div>
                                                <p class="font-semibold text-brand-navy leading-tight" title="{{ $asig->empleado->nombre_completo }}">
                                                    {{ $asig->empleado->nombre_completo }}
                                                </p>
                                                <p class="text-[11px] text-gray-500 leading-tight">
                                                    <span class="font-mono">{{ $asig->empleado->codigo }}</span> &bull; {{ $asig->area }}
                                                </p>
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-gray-400 italic">Asignación no disponible</span>
                                    @endif
                                </td>

                                {{-- Tipo --}}
                                <td class="px-2 py-2.5 whitespace-nowrap text-center">
                                    @if ($esDevMultiple)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-purple-50 text-purple-700 ring-1 ring-inset ring-purple-600/20" title="Múltiple">
                                            <i class="fas fa-boxes-stacked text-[9px]" aria-hidden="true"></i>
                                            Múltiple ({{ $conteoBienes }})
                                        </span>
                                    @elseif ($tipoEfectivo === 'dispositivo')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/20" title="Dispositivo">
                                            <i class="fas fa-laptop text-[9px]" aria-hidden="true"></i>
                                            Dispositivo
                                        </span>
                                    @elseif ($tipoEfectivo === 'mobiliario')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20" title="Mobiliario">
                                            <i class="fas fa-chair text-[9px]" aria-hidden="true"></i>
                                            Mobiliario
                                        </span>
                                    @else
                                        <span class="text-gray-400">---</span>
                                    @endif
                                </td>

                                {{-- Bien(es) y Placas --}}
                                <td class="px-2.5 py-2.5">
                                    @if ($esDevMultiple)
                                        <div x-data="{ abierto: false }" class="space-y-1.5">
                                            <div class="flex items-center gap-2">
                                                <span class="font-medium text-gray-900 leading-tight">
                                                    {{ $conteoBienes }} {{ $tipoFiltro ? ($tipoFiltro === 'dispositivo' ? ($conteoBienes === 1 ? 'dispositivo devuelto' : 'dispositivos devueltos') : ($conteoBienes === 1 ? 'mobiliario devuelto' : 'mobiliarios devueltos')) : ($conteoBienes === 1 ? 'bien devuelto' : 'bienes devueltos') }}
                                                </span>
                                                <button type="button" @click="abierto = !abierto"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-purple-50 hover:bg-purple-100 text-purple-700 border border-purple-200 transition shadow-2xs cursor-pointer select-none">
                                                    <i class="fas fa-tags text-[10px] text-purple-600" aria-hidden="true"></i>
                                                    <span>{{ $conteoBienes }} {{ $conteoBienes === 1 ? 'etiqueta' : 'etiquetas' }}</span>
                                                    <i class="fas fa-chevron-down text-[8px] text-purple-500 transition-transform duration-200"
                                                        :class="abierto ? 'rotate-180' : ''" aria-hidden="true"></i>
                                                </button>
                                            </div>

                                            <div x-show="abierto" x-cloak
                                                class="mt-2 p-2 bg-purple-50/60 rounded-xl border border-purple-200 space-y-1.5 shadow-xs max-w-sm">
                                                @foreach ($detallesFiltrados as $det)
                                                    @if ($det->bien?->etiqueta)
                                                        <div class="p-1.5 bg-white rounded-lg border border-purple-100 shadow-2xs">
                                                            <div class="flex items-center justify-between gap-1 mb-1">
                                                                <span class="font-mono text-[10px] font-bold text-brand-navy bg-gray-50 px-1.5 py-0.5 rounded border border-gray-200">
                                                                    {{ $det->bien->etiqueta }}
                                                                </span>
                                                                <span class="text-[9px] font-semibold px-1.5 py-0.5 rounded {{ $det->tipo === 'dispositivo' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                                                    {{ ucfirst($det->tipo) }}
                                                                </span>
                                                            </div>
                                                            <div class="text-[11px] font-medium text-gray-800 leading-snug">
                                                                {{ $det->bien->nombre }}
                                                            </div>
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    @else
                                        <div>
                                            <div class="font-medium text-gray-900 leading-tight">{{ $item->nombre ?? 'N/A' }}</div>
                                            <div class="flex items-center flex-wrap gap-1.5 mt-1">
                                                @if (!empty($item?->etiqueta))
                                                    <span class="font-mono text-[10px] font-bold text-brand-navy bg-gray-100 px-1.5 py-0.5 rounded border border-gray-200">
                                                        {{ $item->etiqueta }}
                                                    </span>
                                                @endif
                                                @if ($item && !empty($item?->marca))
                                                    <span class="text-[10px] text-gray-500">{{ $item->marca }} {{ $item->modelo ?? '' }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                </td>

                                {{-- Estado al Recibir --}}
                                <td class="px-2 py-2.5 whitespace-nowrap text-center">
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-medium ring-1 ring-inset {{ $clasesEstado }}" title="{{ $dev->estado_devuelto }}">
                                        {{ $estadoCorto }}
                                    </span>
                                </td>

                                {{-- Fecha Devolución --}}
                                <td class="px-2 py-2.5 whitespace-nowrap text-center text-gray-600">
                                    {{ $dev->fecha_devolucion ? $dev->fecha_devolucion->format('d/m/Y') : '---' }}
                                </td>

                                {{-- Acciones --}}
                                <td class="px-2 py-2.5 whitespace-nowrap text-center">
                                    @if ($dev->trashed())
                                        <div class="inline-flex items-center gap-1.5">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20">
                                                <i class="fas fa-ban text-[9px]" aria-hidden="true"></i>
                                                Anulada
                                            </span>
                                            <a href="{{ route('devoluciones.show', $dev->id) }}"
                                                class="inline-flex items-center gap-1 px-2 py-1 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded text-xs font-semibold transition"
                                                title="Ver acta y auditoría">
                                                <i class="fas fa-eye text-[11px]"></i> Ver
                                            </a>
                                        </div>
                                    @else
                                        <div class="inline-flex items-center gap-1.5">
                                            {{-- Ver Acta --}}
                                            <a href="{{ route('devoluciones.show', $dev->id) }}"
                                                class="w-7 h-7 rounded inline-flex items-center justify-center text-gray-500 hover:text-brand-navy hover:bg-gray-100 transition"
                                                title="Ver acta de devolución">
                                                <i class="fas fa-eye text-xs" aria-hidden="true"></i>
                                            </a>

                                            {{-- Descargar PDF --}}
                                            <a href="{{ route('devoluciones.pdf', $dev->id) }}"
                                                target="_blank"
                                                class="w-7 h-7 rounded inline-flex items-center justify-center text-purple-600 hover:text-purple-900 hover:bg-purple-50 transition"
                                                title="Descargar Acta en PDF">
                                                <i class="fas fa-file-pdf text-xs" aria-hidden="true"></i>
                                            </a>

                                            {{-- Anular Devolución con confirmación protegida --}}
                                            @can('admin')
                                                @if ($dev->puedeSerAnuladaPor(auth()->user()))
                                                    <button type="button"
                                                        class="w-7 h-7 rounded inline-flex items-center justify-center text-red-600 hover:text-red-900 hover:bg-red-50 transition btn-anular"
                                                        title="Anular acta de devolución por error (Plazo vence: {{ $dev->fechaLimiteAnulacion(auth()->user())?->format('d/m/Y H:i') }})"
                                                        data-id="{{ $dev->id }}"
                                                        data-correlativo="{{ $correlativo }}"
                                                        data-bien="{{ $item->nombre ?? 'Bien institucional' }}"
                                                        data-etiqueta="{{ $item->etiqueta ?? 'S/E' }}">
                                                        <i class="fas fa-trash-alt text-xs" aria-hidden="true"></i>
                                                    </button>
                                                @else
                                                    <span class="w-7 h-7 rounded inline-flex items-center justify-center text-gray-300 cursor-not-allowed"
                                                        title="{{ $dev->motivoNoAnulable(auth()->user()) ?? 'Plazo de anulación expirado (Acta consolidada)' }}">
                                                        <i class="fas fa-lock text-xs" aria-hidden="true"></i>
                                                    </span>
                                                @endif
                                            @endcan
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center">
                                    <div class="mx-auto w-12 h-12 rounded-full bg-gray-100 flex items-center justify-center text-gray-400 mb-3">
                                        <i class="fas fa-inbox text-xl" aria-hidden="true"></i>
                                    </div>
                                    <p class="text-sm font-semibold text-gray-700">No hay actas de devolución registradas</p>
                                    <p class="text-xs text-gray-400 mt-1">
                                        {{ $hayFiltros ? 'No se encontraron actas con los criterios de búsqueda aplicados.' : 'Cuando un colaborador entregue un bien asignado, regístrelo para concluir la asignación.' }}
                                    </p>
                                    @if ($hayFiltros)
                                        <div class="mt-3">
                                            <a href="{{ route('devoluciones.index') }}"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-xs font-semibold text-brand-navy hover:bg-gray-50 transition shadow-2xs">
                                                <i class="fas fa-undo text-[11px]" aria-hidden="true"></i> Limpiar filtros y ver todas
                                            </a>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Tarjetas para pantallas móviles (< md) --}}
            <div class="md:hidden divide-y divide-gray-100">
                @forelse ($devoluciones as $dev)
                    @php
                        $asig = $dev->asignacion;
                        $item = $dev->detalles->isNotEmpty()
                            ? $dev->detalles->first()->bien
                            : ($asig ? ($asig->tipo === \App\Models\Asignacion::TIPO_MOBILIARIO
                                ? ($asig->mobiliario ?? \App\Models\Mobiliario::withTrashed()->find($asig->id_referencia))
                                : ($asig->dispositivo ?? \App\Models\Dispositivo::withTrashed()->find($asig->id_referencia))) : null);

                        $tipoFiltro = request('tipo');
                        $esDevMultiple = $dev->detalles->count() > 1;
                        $tipoEfectivo = $dev->detalles->isNotEmpty()
                            ? $dev->detalles->first()->tipo
                            : ($asig?->tipo);
                        $detallesFiltrados = ($esDevMultiple && in_array($tipoFiltro, ['dispositivo', 'mobiliario']))
                            ? $dev->detalles->where('tipo', $tipoFiltro)
                            : $dev->detalles;
                        $conteoBienes = $detallesFiltrados->count();
                        $correlativo = 'DEV-INV-' . ($dev->fecha_devolucion ? $dev->fecha_devolucion->format('Y') : date('Y')) . '-' . str_pad((string) $dev->id, 4, '0', STR_PAD_LEFT);
                        $clasesEstado = \App\Models\Dispositivo::ESTADOS_CLASES[$dev->estado_devuelto] ?? 'bg-gray-50 text-gray-700 ring-gray-600/20';
                    @endphp
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                    <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-brand-navy-50 text-brand-navy border border-brand-navy/10 shrink-0">
                                        {{ $correlativo }}
                                    </span>
                                    @if ($esDevMultiple)
                                        <div x-data="{ abierto: false }" class="w-full">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-purple-50 text-purple-700 ring-1 ring-inset ring-purple-600/20 shrink-0">
                                                    <i class="fas fa-boxes-stacked text-[9px]" aria-hidden="true"></i> Múltiple ({{ $conteoBienes }})
                                                </span>
                                                <button type="button" @click="abierto = !abierto"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-xs font-semibold bg-purple-50 hover:bg-purple-100 text-purple-800 border border-purple-200 transition cursor-pointer">
                                                    <i class="fas fa-tags text-[9px] text-purple-600"></i>
                                                    <span>{{ $conteoBienes }} {{ $conteoBienes === 1 ? 'etiqueta' : 'etiquetas' }}</span>
                                                    <i class="fas fa-chevron-down text-[8px] text-purple-500 transition-transform duration-200"
                                                        :class="abierto ? 'rotate-180' : ''"></i>
                                                </button>
                                            </div>
                                            <div x-show="abierto" x-cloak class="mt-2 p-2 bg-purple-50/60 rounded-xl border border-purple-200 space-y-1.5 shadow-xs">
                                                @foreach ($detallesFiltrados as $det)
                                                    @if ($det->bien?->etiqueta)
                                                        <div class="p-1.5 bg-white rounded-lg border border-purple-100 shadow-2xs">
                                                            <div class="flex items-center justify-between gap-1 mb-1">
                                                                <span class="font-mono text-[10px] font-bold text-brand-navy bg-gray-50 px-1.5 py-0.5 rounded border border-gray-200">
                                                                    {{ $det->bien->etiqueta }}
                                                                </span>
                                                                <span class="text-[9px] font-semibold px-1.5 py-0.5 rounded {{ $det->tipo === 'dispositivo' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                                                    {{ ucfirst($det->tipo) }}
                                                                </span>
                                                            </div>
                                                            <div class="text-[11px] font-medium text-gray-800 leading-snug">
                                                                {{ $det->bien->nombre }}
                                                            </div>
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    @else
                                        <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-gray-100 text-brand-navy border border-gray-200 shrink-0">
                                            {{ $item->etiqueta ?? 'Sin Placa' }}
                                        </span>
                                        @if ($tipoEfectivo === 'dispositivo')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/20 shrink-0">
                                                <i class="fas fa-laptop text-[9px]" aria-hidden="true"></i> Dispositivo
                                            </span>
                                        @elseif ($tipoEfectivo === 'mobiliario')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 shrink-0">
                                                <i class="fas fa-chair text-[9px]" aria-hidden="true"></i> Mobiliario
                                            </span>
                                        @endif
                                    @endif
                                </div>
                                <h3 class="text-sm font-bold text-gray-900 break-words mt-1">
                                    @if ($esDevMultiple)
                                        {{ $conteoBienes }} {{ $tipoFiltro ? ($tipoFiltro === 'dispositivo' ? ($conteoBienes === 1 ? 'dispositivo devuelto' : 'dispositivos devueltos') : ($conteoBienes === 1 ? 'mobiliario devuelto' : 'mobiliarios devueltos')) : ($conteoBienes === 1 ? 'bien devuelto' : 'bienes devueltos') }}
                                    @else
                                        {{ $item->nombre ?? 'Bien Devuelto' }}
                                    @endif
                                </h3>
                                @if (! $esDevMultiple && $item && !empty($item?->marca))
                                    <p class="text-[11px] text-gray-500 break-words mt-0.5">
                                        {{ $item->marca }} {{ $item->modelo ?? '' }}
                                    </p>
                                @endif
                            </div>
                            @if ($dev->trashed())
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 shrink-0">
                                    <i class="fas fa-ban text-[9px]" aria-hidden="true"></i> Anulada
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-medium ring-1 ring-inset {{ $clasesEstado }} shrink-0">
                                    {{ $dev->estado_devuelto ?? 'No especificado' }}
                                </span>
                            @endif
                        </div>

                        {{-- Custodio Saliente y Fecha --}}
                        <div class="bg-gray-50/80 rounded-lg p-2.5 text-xs space-y-1.5 border border-gray-100">
                            <div class="flex items-center gap-2">
                                <span class="text-gray-400 text-xs shrink-0"><i class="fas fa-user-circle" aria-hidden="true"></i></span>
                                @if ($asig && $asig->es_area_comun)
                                    <span class="font-semibold text-amber-900">Área Común: {{ $asig->area }}</span>
                                @elseif ($asig && $asig->empleado)
                                    <span class="font-semibold text-brand-navy truncate">{{ $asig->empleado->nombre_completo }}</span>
                                    <span class="text-gray-400 font-mono text-[11px] shrink-0">({{ $asig->empleado->codigo }})</span>
                                @else
                                    <span class="text-gray-400 italic">Asignación no disponible</span>
                                @endif
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-gray-500 pt-1 border-t border-gray-200/50">
                                <span class="truncate"><i class="fas fa-map-marker-alt text-gray-400 mr-1" aria-hidden="true"></i>{{ $asig->area ?? 'Sin área' }}</span>
                                <span class="shrink-0"><i class="far fa-calendar-alt text-gray-400 mr-1" aria-hidden="true"></i>{{ $dev->fecha_devolucion ? $dev->fecha_devolucion->format('d/m/Y') : 'S/F' }}</span>
                            </div>
                        </div>

                        {{-- Acciones en móvil con botones cómodos --}}
                        <div class="flex items-center justify-between gap-2 pt-1 border-t border-gray-50">
                            <div class="flex items-center gap-1.5">
                                <a href="{{ route('devoluciones.show', $dev->id) }}"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-gray-100 text-gray-700 text-xs font-semibold hover:bg-gray-200 transition"
                                    title="Ver detalle del acta">
                                    <i class="fas fa-eye text-[11px]" aria-hidden="true"></i> Ver
                                </a>
                                <a href="{{ route('devoluciones.pdf', $dev->id) }}" target="_blank"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-purple-50 text-purple-700 text-xs font-semibold hover:bg-purple-100 transition"
                                    title="Descargar PDF">
                                    <i class="fas fa-file-pdf text-[11px]" aria-hidden="true"></i> PDF
                                </a>
                            </div>

                            @can('admin')
                                @if (! $dev->trashed())
                                    <div>
                                        @if ($dev->puedeSerAnuladaPor(auth()->user()))
                                            <button type="button"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-red-600 hover:bg-red-50 text-xs font-semibold transition btn-anular"
                                                title="Anular acta de devolución"
                                                data-id="{{ $dev->id }}"
                                                data-correlativo="{{ $correlativo }}"
                                                data-bien="{{ $item->nombre ?? 'Bien institucional' }}"
                                                data-etiqueta="{{ $item->etiqueta ?? 'S/E' }}">
                                                <i class="fas fa-trash-alt text-xs" aria-hidden="true"></i> Anular
                                            </button>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-1 text-gray-300 text-xs cursor-not-allowed"
                                                title="{{ $dev->motivoNoAnulable(auth()->user()) ?? 'Plazo de anulación expirado' }}">
                                                <i class="fas fa-lock text-xs" aria-hidden="true"></i> Bloqueada
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            @endcan
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center">
                        <div class="mx-auto w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center text-gray-400 mb-2">
                            <i class="fas fa-inbox text-lg" aria-hidden="true"></i>
                        </div>
                        <p class="text-xs font-semibold text-gray-700">No hay actas de devolución registradas</p>
                        <p class="text-[11px] text-gray-400 mt-1">
                            {{ $hayFiltros ? 'No se encontraron actas con los filtros aplicados.' : 'No hay registros disponibles.' }}
                        </p>
                    </div>
                @endforelse
            </div>

            {{-- Paginación --}}
            @if ($devoluciones->hasPages())
                <div class="px-4 py-3 border-t border-gray-200">
                    {{ $devoluciones->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Formulario oculto para anular devolución con contraseña y motivo --}}
    <form id="form-anular-devolucion" method="POST" style="display: none;">
        @csrf
        @method('DELETE')
        <input type="hidden" name="password" id="input-password-anulacion">
        <input type="hidden" name="motivo_anulacion" id="input-motivo-anulacion">
    </form>

    {{-- Script seguro contra XSS utilizando data attributes y SweetAlert2 --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            function escapeHtml(str) {
                const div = document.createElement('div');
                div.textContent = str || '';
                return div.innerHTML;
            }

            const botonesAnular = document.querySelectorAll('.btn-anular');
            const formAnular = document.getElementById('form-anular-devolucion');
            const inputPassword = document.getElementById('input-password-anulacion');
            const inputMotivo = document.getElementById('input-motivo-anulacion');

            botonesAnular.forEach(btn => {
                btn.addEventListener('click', () => {
                    const id = btn.getAttribute('data-id');
                    const correlativo = escapeHtml(btn.getAttribute('data-correlativo') || '');
                    const bien = escapeHtml(btn.getAttribute('data-bien') || 'Bien institucional');
                    const etiqueta = escapeHtml(btn.getAttribute('data-etiqueta') || '');

                    Swal.fire({
                        title: '¿Anular Acta de Devolución?',
                        html: `
                            <p class="text-sm text-gray-600 mb-3">
                                Al anular el acta <strong>${correlativo}</strong> (${bien} - ${etiqueta}), el bien volverá a estar asignado a su custodio anterior en el inventario.
                            </p>
                            <div class="text-left space-y-3 mt-3">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                                        Motivo de anulación <span class="text-red-500">*</span>:
                                    </label>
                                    <textarea id="swal-motivo" class="w-full text-xs p-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-brand-gold focus:border-brand-navy" rows="2" placeholder="Ej: Error al registrar el estado físico o fecha"></textarea>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                                        Ingrese su contraseña para autorizar <span class="text-red-500">*</span>:
                                    </label>
                                    <input type="password" id="swal-password" class="w-full text-xs p-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-brand-gold focus:border-brand-navy" placeholder="Su contraseña actual de sesión...">
                                </div>
                            </div>
                        `,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#002855',
                        cancelButtonColor: '#6B7280',
                        confirmButtonText: 'Sí, anular devolución',
                        cancelButtonText: 'Cancelar',
                        focusConfirm: false,
                        preConfirm: () => {
                            const motivo = document.getElementById('swal-motivo')?.value.trim();
                            const password = document.getElementById('swal-password')?.value;
                            if (!motivo || motivo.length < 5) {
                                Swal.showValidationMessage('Debe ingresar un motivo de anulación válido (mínimo 5 caracteres).');
                                return false;
                            }
                            if (!password) {
                                Swal.showValidationMessage('Debe ingresar su contraseña.');
                                return false;
                            }
                            return { motivo, password };
                        },
                        customClass: {
                            popup: 'rounded-xl text-left',
                            confirmButton: 'rounded-lg text-xs font-semibold px-4 py-2',
                            cancelButton: 'rounded-lg text-xs font-semibold px-4 py-2'
                        }
                    }).then((result) => {
                        if (result.isConfirmed && result.value) {
                            formAnular.action = `/devoluciones/${id}`;
                            inputPassword.value = result.value.password;
                            inputMotivo.value = result.value.motivo;
                            formAnular.submit();
                        }
                    });
                });
            });
        });
    </script>
</x-app-layout>
