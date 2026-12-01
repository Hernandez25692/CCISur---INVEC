<x-app-layout>
    @php
        $conteoFiltrosActivos = 0;
        if (request()->filled('buscar')) $conteoFiltrosActivos++;
        if (request()->filled('tipo')) $conteoFiltrosActivos++;
        if (request()->filled('sede')) $conteoFiltrosActivos++;
        if (request('estado_acta', 'activas') !== 'activas') $conteoFiltrosActivos++;
        if (request()->filled('fecha_inicio')) $conteoFiltrosActivos++;
        if (request()->filled('fecha_fin')) $conteoFiltrosActivos++;
        $hayFiltros = $conteoFiltrosActivos > 0;
    @endphp

    <div class="py-4 space-y-6" x-data="{ mostrarFiltros: @js((bool) $hayFiltros) }">
        <!-- Encabezado -->
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-brand-navy">Gestión de Asignaciones</h1>
                <p class="mt-1 text-sm text-gray-500">Control de bienes institucionales actualmente en uso y custodia</p>
            </div>
            <div class="flex flex-wrap xl:flex-nowrap items-center gap-2 sm:gap-2.5 shrink-0 pb-1 xl:pb-0">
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
                    onclick="const f = document.getElementById('filtroAsignacionesForm'); if (f) { const oldAction = f.action; f.action = '{{ route('asignaciones.exportar') }}'; f.submit(); f.action = oldAction; } else { window.location.href = '{{ route('asignaciones.exportar', request()->query()) }}'; }"
                    class="inline-flex items-center justify-center gap-2 px-3 sm:px-3.5 py-2 sm:py-2.5 rounded-lg bg-emerald-600 text-white text-xs sm:text-sm font-semibold shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition cursor-pointer whitespace-nowrap shrink-0"
                    title="Exportar listado a Excel con los filtros aplicados">
                    <i class="fas fa-file-excel text-sm" aria-hidden="true"></i>
                    <span>Exportar Excel</span>
                </button>
                <a href="{{ route('asignaciones.bajas') }}"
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
                    <a href="{{ route('asignaciones.create') }}"
                        class="inline-flex items-center justify-center gap-2 px-3.5 sm:px-4 py-2 sm:py-2.5 rounded-lg bg-brand-gold text-brand-navy text-xs sm:text-sm font-semibold shadow-sm hover:bg-brand-gold-400 focus:outline-none focus:ring-2 focus:ring-brand-gold focus:ring-offset-2 transition whitespace-nowrap shrink-0">
                        <i class="fas fa-plus text-xs" aria-hidden="true"></i>
                        <span>Nueva Asignación</span>
                    </a>
                @endcan
            </div>
        </div>

        {{-- Tarjetas de métricas rápidas (Inventario activo) - 2x2 en móvil con títulos legibles --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
            {{-- Activas en uso --}}
            <div class="p-3 sm:p-4 rounded-xl border border-gray-200 bg-white shadow-sm flex flex-col justify-between">
                <div>
                    <p class="text-[11px] sm:text-xs font-semibold text-gray-500 uppercase tracking-wide leading-tight min-h-[2rem] flex items-center">
                        Activas en Uso
                    </p>
                    <div class="mt-1 sm:mt-2 flex items-center justify-between">
                        <p class="text-xl sm:text-2xl font-bold text-brand-navy">{{ number_format($totalActivas) }}</p>
                        <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                            <i class="fas fa-hand-holding text-sm sm:text-lg" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
                <div class="mt-2 pt-1.5 sm:pt-2 border-t border-gray-100 flex items-center gap-1.5 text-[10px] sm:text-xs text-emerald-700 font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
                    <span class="truncate">Bienes bajo custodia</span>
                </div>
            </div>

            {{-- Dispositivos Activos --}}
            <div class="p-3 sm:p-4 rounded-xl border border-gray-200 bg-white shadow-sm flex flex-col justify-between">
                <div>
                    <p class="text-[11px] sm:text-xs font-semibold text-gray-500 uppercase tracking-wide leading-tight min-h-[2rem] flex items-center">
                        Dispositivos Activos
                    </p>
                    <div class="mt-1 sm:mt-2 flex items-center justify-between">
                        <p class="text-xl sm:text-2xl font-bold text-brand-navy">{{ number_format($totalDispositivos) }}</p>
                        <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                            <i class="fas fa-laptop text-sm sm:text-lg" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
                <p class="mt-2 pt-1.5 sm:pt-2 border-t border-gray-100 text-[10px] sm:text-xs text-gray-500 truncate">
                    Equipos computación y red
                </p>
            </div>

            {{-- Mobiliario Activo --}}
            <div class="p-3 sm:p-4 rounded-xl border border-gray-200 bg-white shadow-sm flex flex-col justify-between">
                <div>
                    <p class="text-[11px] sm:text-xs font-semibold text-gray-500 uppercase tracking-wide leading-tight min-h-[2rem] flex items-center">
                        Mobiliario Activo
                    </p>
                    <div class="mt-1 sm:mt-2 flex items-center justify-between">
                        <p class="text-xl sm:text-2xl font-bold text-brand-navy">{{ number_format($totalMobiliario) }}</p>
                        <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                            <i class="fas fa-chair text-sm sm:text-lg" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
                <p class="mt-2 pt-1.5 sm:pt-2 border-t border-gray-100 text-[10px] sm:text-xs text-gray-500 truncate">
                    Muebles y estaciones trabajo
                </p>
            </div>

            {{-- Custodios / Colaboradores --}}
            <div class="p-3 sm:p-4 rounded-xl border border-gray-200 bg-white shadow-sm flex flex-col justify-between">
                <div>
                    <p class="text-[11px] sm:text-xs font-semibold text-gray-500 uppercase tracking-wide leading-tight min-h-[2rem] flex items-center">
                        Colaboradores con Bienes
                    </p>
                    <div class="mt-1 sm:mt-2 flex items-center justify-between">
                        <p class="text-xl sm:text-2xl font-bold text-brand-navy">{{ number_format($totalCustodios) }}</p>
                        <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                            <i class="fas fa-users text-sm sm:text-lg" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
                <p class="mt-2 pt-1.5 sm:pt-2 border-t border-gray-100 text-[10px] sm:text-xs text-gray-500 truncate">
                    Personal con actas activas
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

            <form id="filtroAsignacionesForm" method="GET" action="{{ route('asignaciones.index') }}"
                x-data="{ fechaInicio: '{{ request('fecha_inicio') }}', fechaFin: '{{ request('fecha_fin') }}' }"
                class="p-4 sm:p-5 space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3 items-end">
                    {{-- Buscador general --}}
                    <div>
                        <label for="buscar" class="block text-xs font-semibold text-gray-600 mb-1">Buscar</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                <i class="fas fa-search text-xs" aria-hidden="true"></i>
                            </div>
                            <input type="text" name="buscar" id="buscar"
                                value="{{ $buscar }}"
                                placeholder="Colaborador, DNI, etiqueta o bien..."
                                class="block w-full pl-9 pr-3 py-2 text-xs rounded-lg border-gray-300 focus:border-brand-navy focus:ring-brand-navy shadow-xs placeholder-gray-400">
                        </div>
                    </div>

                    {{-- Tipo de Bien --}}
                    <div>
                        <label for="tipo" class="block text-xs font-semibold text-gray-600 mb-1">Tipo de Bien</label>
                        <select name="tipo" id="tipo"
                            class="block w-full py-2 px-3 text-xs rounded-lg border-gray-300 focus:border-brand-navy focus:ring-brand-navy shadow-xs">
                            <option value="">Todos los tipos</option>
                            <option value="dispositivo" {{ $tipo === 'dispositivo' ? 'selected' : '' }}>Dispositivos</option>
                            <option value="mobiliario" {{ $tipo === 'mobiliario' ? 'selected' : '' }}>Mobiliario</option>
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

                    {{-- Estado de Acta --}}
                    <div>
                        <label for="estado_acta" class="block text-xs font-semibold text-gray-600 mb-1">Estado de Acta</label>
                        <select name="estado_acta" id="estado_acta"
                            class="block w-full py-2 px-3 text-xs rounded-lg border-gray-300 focus:border-brand-navy focus:ring-brand-navy shadow-xs">
                            <option value="activas" {{ ($estadoActa ?? 'activas') === 'activas' ? 'selected' : '' }}>Activas en Custodia</option>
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
                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-gray-100">
                    <a href="{{ route('asignaciones.index') }}"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg border border-gray-300 bg-white text-gray-700 text-xs font-semibold hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-gold transition shadow-sm w-full sm:w-auto"
                        title="Restablecer todos los filtros">
                        <i class="fas fa-undo text-[11px] text-gray-500" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </a>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-brand-navy text-white text-xs font-semibold rounded-lg shadow-sm hover:bg-brand-navy-700 focus:outline-none focus:ring-2 focus:ring-brand-gold transition cursor-pointer w-full sm:w-auto"
                        title="Aplicar filtros de búsqueda">
                        <i class="fas fa-filter text-[11px]" aria-hidden="true"></i>
                        <span>Filtrar</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Tabla y Tarjetas de Asignaciones --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            @if ($asignaciones->total() > 0)
                <div class="px-5 py-3 border-b border-gray-100 bg-gray-50/60 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-600">
                    <p>
                        Mostrando <span class="font-semibold text-brand-navy">{{ $asignaciones->firstItem() }}–{{ $asignaciones->lastItem() }}</span>
                        de <span class="font-semibold text-brand-navy">{{ $asignaciones->total() }}</span>
                        {{ ($estadoActa ?? 'activas') === 'todas' ? ($asignaciones->total() === 1 ? 'acta en historial' : 'actas en historial') : ($asignaciones->total() === 1 ? 'asignación activa' : 'asignaciones activas') }}
                    </p>
                    @if (request()->anyFilled(['buscar', 'tipo', 'fecha_inicio', 'fecha_fin']) || request('estado_acta', 'activas') !== 'activas')
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-brand-gold-50 text-brand-navy font-medium">
                            <i class="fas fa-filter text-[10px]" aria-hidden="true"></i>
                            Filtros aplicados
                        </span>
                    @endif
                </div>
            @endif

            {{-- Vista de Tabla para Escritorio y Tablet (md+) --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                    <thead class="bg-gray-50 text-gray-700 font-semibold uppercase tracking-wider text-[11px]">
                        <tr>
                            <th scope="col" class="px-3 py-3 text-center w-10">#</th>
                            <th scope="col" class="px-3 py-3">Destinatario</th>
                            <th scope="col" class="px-3 py-3">Tipo</th>
                            <th scope="col" class="px-3 py-3">Bien(es) y Placas</th>
                            <th scope="col" class="px-3 py-3">Área / Ubicación</th>
                            <th scope="col" class="px-3 py-3 text-center whitespace-nowrap">Fecha Entrega</th>
                            <th scope="col" class="px-3 py-3 text-center whitespace-nowrap">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse ($asignaciones as $item)
                            @php
                                $referencia = $item->tipo === 'mobiliario' ? $item->mobiliario : $item->dispositivo;
                                $tipoFiltro = request('tipo');
                                $esActivas = ($estadoActa ?? 'activas') === 'activas' && ! $item->trashed();

                                // Cuando se consultan 'activas', se consideran solo los bienes en custodia vigente
                                $detallesBase = ($item->esMultiple() && $esActivas)
                                    ? $item->detalles->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA)
                                    : $item->detalles;

                                $detallesFiltrados = ($item->esMultiple() && in_array($tipoFiltro, ['dispositivo', 'mobiliario']))
                                    ? $detallesBase->where('tipo', $tipoFiltro)
                                    : $detallesBase;

                                $conteoBienes = $detallesFiltrados->count();
                                $totalDevueltos = $item->totalDevueltos();
                                $devueltosDeEsteTipo = $item->detalles->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_DEVUELTO)
                                    ->when($tipoFiltro, fn ($c) => $c->where('tipo', $tipoFiltro));
                            @endphp
                            <tr class="hover:bg-brand-navy-50/30 transition">
                                {{-- ID --}}
                                <td class="px-4 py-3 text-center font-mono text-gray-500 font-medium">
                                    {{ $item->id }}
                                </td>

                                {{-- Destinatario --}}
                                <td class="px-4 py-3">
                                    @if ($item->es_area_comun)
                                        <div class="flex items-center gap-2">
                                            <span class="w-7 h-7 rounded-lg bg-amber-50 text-brand-gold-700 flex items-center justify-center shrink-0">
                                                <i class="fas fa-building text-xs" aria-hidden="true"></i>
                                            </span>
                                            <div>
                                                <p class="font-bold text-gray-900">Área Común</p>
                                                <p class="text-[11px] text-gray-500">{{ $item->area }}</p>
                                            </div>
                                        </div>
                                    @elseif ($item->empleado)
                                        <div class="flex items-center gap-2">
                                            <div class="w-7 h-7 rounded-lg bg-brand-navy text-brand-gold flex items-center justify-center font-bold text-xs shrink-0">
                                                {{ strtoupper(substr($item->empleado->nombre_completo, 0, 1)) }}
                                            </div>
                                            <div>
                                                <a href="{{ route('empleados.historial', $item->empleado_id) }}"
                                                    class="font-semibold text-brand-navy hover:underline">
                                                    {{ $item->empleado->nombre_completo }}
                                                </a>
                                                <p class="text-[11px] text-gray-500 font-mono">
                                                    {{ $item->empleado->codigo }} &bull; {{ $item->empleado->identidad_formateada ?? $item->empleado->identidad ?? 'Sin DNI' }}
                                                </p>
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-gray-400 italic">No asignado</span>
                                    @endif
                                </td>

                                {{-- Tipo --}}
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($item->esMultiple())
                                        @if ($tipoFiltro && $conteoBienes === 1)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium {{ $tipoFiltro === 'dispositivo' ? 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/20' : 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20' }}">
                                                <i class="fas {{ $tipoFiltro === 'dispositivo' ? 'fa-laptop' : 'fa-chair' }} text-[10px]" aria-hidden="true"></i>
                                                {{ ucfirst($tipoFiltro) }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-purple-50 text-purple-700 ring-1 ring-inset ring-purple-600/20">
                                                <i class="fas fa-boxes-stacked text-[10px]" aria-hidden="true"></i>
                                                Múltiple ({{ $conteoBienes }})
                                            </span>
                                        @endif
                                    @elseif ($item->tipo === 'dispositivo')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/20">
                                            <i class="fas fa-laptop text-[10px]" aria-hidden="true"></i>
                                            Dispositivo
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                            <i class="fas fa-chair text-[10px]" aria-hidden="true"></i>
                                            Mobiliario
                                        </span>
                                    @endif
                                </td>

                                {{-- Bien(es) y Placas --}}
                                <td class="px-3 py-3">
                                    @if ($item->esMultiple())
                                        <div x-data="{ abierto: false }" class="space-y-1.5">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-bold text-gray-900">
                                                    {{ $conteoBienes }} {{ $tipoFiltro ? ($tipoFiltro === 'dispositivo' ? ($conteoBienes === 1 ? 'dispositivo' : 'dispositivos') : ($conteoBienes === 1 ? 'mobiliario' : 'mobiliarios')) : ($conteoBienes === 1 ? 'bien' : 'bienes') }} en custodia
                                                </span>
                                                @if ($totalDevueltos > 0 && !$tipoFiltro)
                                                    <span class="text-[10px] text-gray-400 font-medium">({{ $totalDevueltos }} devuelto{{ $totalDevueltos > 1 ? 's' : '' }})</span>
                                                @endif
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
                                                @if ($devueltosDeEsteTipo->isNotEmpty())
                                                    <div class="pt-1.5 border-t border-purple-200/60 mt-1">
                                                        <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Devuelto(s) de esta acta:</p>
                                                        @foreach ($devueltosDeEsteTipo as $detDev)
                                                            <div class="p-1 bg-gray-50 rounded border border-gray-200 text-[10px] text-gray-500 flex items-center justify-between gap-1">
                                                                <span class="font-mono text-[9px] line-through text-gray-400">{{ $detDev->bien?->etiqueta ?? 'Sin placa' }}</span>
                                                                <span class="truncate line-through text-gray-400">{{ $detDev->bien?->nombre }}</span>
                                                                <span class="px-1 py-0.2 bg-amber-50 text-amber-700 text-[8px] font-bold rounded">Devuelto</span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @else
                                        <div>
                                            <div class="font-medium text-gray-900 leading-snug">{{ $referencia->nombre ?? 'N/A' }}</div>
                                            <div class="flex items-center flex-wrap gap-1.5 mt-1">
                                                @if (!empty($referencia?->etiqueta))
                                                    <span class="font-mono text-[10px] font-bold text-brand-navy bg-gray-100 px-1.5 py-0.5 rounded border border-gray-200">
                                                        {{ $referencia->etiqueta }}
                                                    </span>
                                                @endif
                                                @if ($item->tipo === 'dispositivo' && !empty($referencia?->n_serie))
                                                    <span class="text-[10px] text-gray-500 font-mono">S/N: {{ $referencia->n_serie }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                </td>

                                {{-- Área --}}
                                <td class="px-3 py-3 text-gray-600">
                                    {{ $item->area }}
                                </td>

                                {{-- Fecha --}}
                                <td class="px-3 py-3 whitespace-nowrap text-center text-gray-600">
                                    {{ $item->fecha_entrega?->format('d/m/Y') ?? '---' }}
                                </td>

                                {{-- Acciones --}}
                                <td class="px-3 py-3 whitespace-nowrap text-center">
                                    @if ($item->trashed())
                                        <div class="inline-flex items-center gap-1.5">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20">
                                                <i class="fas fa-ban text-[9px]" aria-hidden="true"></i>
                                                Anulada
                                            </span>
                                            <a href="{{ route('asignaciones.show', $item->id) }}"
                                                class="inline-flex items-center gap-1 px-2 py-1 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded text-xs font-semibold transition"
                                                title="Ver acta y auditoría">
                                                <i class="fas fa-eye text-[11px]"></i> Ver
                                            </a>
                                        </div>
                                    @else
                                        <div class="inline-flex items-center gap-1.5">
                                            {{-- Botón rápido: Devolver Bien --}}
                                            @can('admin')
                                                @if ($item->totalEnCustodia() > 0)
                                                    @php
                                                        $conteoDevolver = (in_array($tipoFiltro, ['dispositivo', 'mobiliario'], true) && $item->esMultiple())
                                                            ? $item->detalles->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA)->where('tipo', $tipoFiltro)->count()
                                                            : $item->totalEnCustodia();
                                                    @endphp
                                                    <a href="{{ route('devoluciones.create', ['asignacion_id' => $item->id, 'from' => 'asignaciones']) }}"
                                                        class="inline-flex items-center justify-center px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-300 rounded hover:bg-emerald-600 hover:text-white text-xs font-semibold shadow-sm transition"
                                                        title="Registrar Devolución de esta asignación">
                                                        <i class="fas fa-undo text-xs mr-1" aria-hidden="true"></i>
                                                        Devolver ({{ $conteoDevolver }})
                                                    </a>
                                                @else
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-gray-100 text-gray-500">
                                                        Devuelto
                                                    </span>
                                                @endif
                                            @endcan

                                            {{-- Ver Acta --}}
                                            <a href="{{ route('asignaciones.show', $item->id) }}"
                                                class="w-7 h-7 rounded inline-flex items-center justify-center text-gray-500 hover:text-brand-navy hover:bg-gray-100 transition"
                                                title="Ver acta de entrega">
                                                <i class="fas fa-eye text-xs" aria-hidden="true"></i>
                                            </a>

                                            {{-- Descargar PDF --}}
                                            <a href="{{ route('asignaciones.pdf', $item->id) }}"
                                                target="_blank"
                                                class="w-7 h-7 rounded inline-flex items-center justify-center text-purple-600 hover:text-purple-900 hover:bg-purple-50 transition"
                                                title="Descargar Acta en PDF">
                                                <i class="fas fa-file-pdf text-xs" aria-hidden="true"></i>
                                            </a>

                                            {{-- Anular Asignación con contraseña (data-attributes seguros contra XSS) --}}
                                            @can('admin')
                                                @if ($item->puedeSerAnuladaPor(auth()->user()))
                                                    <button type="button"
                                                        class="w-7 h-7 rounded inline-flex items-center justify-center text-red-600 hover:text-red-900 hover:bg-red-50 transition btn-anular"
                                                        title="Anular asignación por error (Plazo vence: {{ $item->fechaLimiteAnulacion(auth()->user())?->format('d/m/Y H:i') }})"
                                                        data-id="{{ $item->id }}"
                                                        data-nombre="{{ $referencia->nombre ?? 'Bien' }}"
                                                        data-etiqueta="{{ $referencia->etiqueta ?? 'Sin etiqueta' }}">
                                                        <i class="fas fa-trash-alt text-xs" aria-hidden="true"></i>
                                                    </button>
                                                @else
                                                    <span class="w-7 h-7 rounded inline-flex items-center justify-center text-gray-300 cursor-not-allowed"
                                                        title="{{ $item->motivoNoAnulable(auth()->user()) ?? 'Plazo de anulación expirado (Acta consolidada)' }}">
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
                                    <p class="text-sm font-semibold text-gray-700">No se encontraron asignaciones activas</p>
                                    <p class="text-xs text-gray-400 mt-1">
                                        {{ request()->anyFilled(['buscar', 'tipo', 'fecha_inicio', 'fecha_fin']) ? 'Pruebe ajustando los términos de búsqueda o filtros.' : 'No hay asignaciones activas registradas en este momento.' }}
                                    </p>
                                    @if (request()->anyFilled(['buscar', 'tipo', 'fecha_inicio', 'fecha_fin']))
                                        <div class="mt-3">
                                            <a href="{{ route('asignaciones.index') }}"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-xs font-semibold text-brand-navy hover:bg-gray-50 transition shadow-sm">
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

            {{-- Vista de Tarjetas para Móvil (< md) --}}
            <div class="md:hidden divide-y divide-gray-100">
                @forelse ($asignaciones as $item)
                    @php
                        $referencia = $item->tipo === 'mobiliario' ? $item->mobiliario : $item->dispositivo;
                        $tipoFiltro = request('tipo');
                        $esActivas = ($estadoActa ?? 'activas') === 'activas' && ! $item->trashed();

                        // Cuando se consultan 'activas', se consideran solo los bienes en custodia vigente
                        $detallesBase = ($item->esMultiple() && $esActivas)
                            ? $item->detalles->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA)
                            : $item->detalles;

                        $detallesFiltrados = ($item->esMultiple() && in_array($tipoFiltro, ['dispositivo', 'mobiliario']))
                            ? $detallesBase->where('tipo', $tipoFiltro)
                            : $detallesBase;

                        $conteoBienes = $detallesFiltrados->count();
                        $totalDevueltos = $item->totalDevueltos();
                        $devueltosDeEsteTipo = $item->detalles->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_DEVUELTO)
                            ->when($tipoFiltro, fn ($c) => $c->where('tipo', $tipoFiltro));
                    @endphp
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                    <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-brand-navy-50 text-brand-navy border border-brand-navy/10 shrink-0">
                                        #{{ $item->id }}
                                    </span>
                                    @if ($item->esMultiple())
                                        <div x-data="{ abierto: false }" class="w-full">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                @if ($tipoFiltro && $conteoBienes === 1)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $tipoFiltro === 'dispositivo' ? 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/20' : 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20' }} shrink-0">
                                                        <i class="fas {{ $tipoFiltro === 'dispositivo' ? 'fa-laptop' : 'fa-chair' }} text-[9px]" aria-hidden="true"></i> {{ ucfirst($tipoFiltro) }}
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-purple-50 text-purple-700 ring-1 ring-inset ring-purple-600/20 shrink-0">
                                                        <i class="fas fa-boxes-stacked text-[9px]" aria-hidden="true"></i> Múltiple ({{ $conteoBienes }})
                                                    </span>
                                                @endif
                                                <button type="button" @click="abierto = !abierto"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-xs font-semibold bg-purple-50 hover:bg-purple-100 text-purple-800 border border-purple-200 transition cursor-pointer">
                                                    <i class="fas fa-tags text-[9px] text-purple-600"></i>
                                                    <span>{{ $conteoBienes }} {{ $conteoBienes === 1 ? 'etiqueta' : 'etiquetas' }}</span>
                                                    <i class="fas fa-chevron-down text-[8px] text-purple-500 transition-transform duration-200"
                                                        :class="abierto ? 'rotate-180' : ''"></i>
                                                </button>
                                                @if ($totalDevueltos > 0 && !$tipoFiltro)
                                                    <span class="text-[10px] text-gray-400 font-medium">({{ $totalDevueltos }} devuelto{{ $totalDevueltos > 1 ? 's' : '' }})</span>
                                                @endif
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
                                                @if ($devueltosDeEsteTipo->isNotEmpty())
                                                    <div class="pt-1.5 border-t border-purple-200/60 mt-1">
                                                        <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Devuelto(s) de esta acta:</p>
                                                        @foreach ($devueltosDeEsteTipo as $detDev)
                                                            <div class="p-1 bg-gray-50 rounded border border-gray-200 text-[10px] text-gray-500 flex items-center justify-between gap-1">
                                                                <span class="font-mono text-[9px] line-through text-gray-400">{{ $detDev->bien?->etiqueta ?? 'Sin placa' }}</span>
                                                                <span class="truncate line-through text-gray-400">{{ $detDev->bien?->nombre }}</span>
                                                                <span class="px-1 py-0.2 bg-amber-50 text-amber-700 text-[8px] font-bold rounded">Devuelto</span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @else
                                        <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-gray-100 text-brand-navy border border-gray-200 shrink-0">
                                            {{ $referencia->etiqueta ?? 'Sin Placa' }}
                                        </span>
                                        @if ($item->tipo === 'dispositivo')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/20 shrink-0">
                                                <i class="fas fa-laptop text-[9px]" aria-hidden="true"></i> Dispositivo
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 shrink-0">
                                                <i class="fas fa-chair text-[9px]" aria-hidden="true"></i> Mobiliario
                                            </span>
                                        @endif
                                    @endif
                                </div>
                                <h3 class="text-sm font-bold text-gray-900 break-words mt-1">
                                    @if ($item->esMultiple())
                                        {{ $conteoBienes }} {{ $tipoFiltro ? ($tipoFiltro === 'dispositivo' ? ($conteoBienes === 1 ? 'dispositivo' : 'dispositivos') : ($conteoBienes === 1 ? 'mobiliario' : 'mobiliarios')) : ($conteoBienes === 1 ? 'bien' : 'bienes') }} en acta
                                    @else
                                        {{ $referencia->nombre ?? 'N/A' }}
                                    @endif
                                </h3>
                                @if (! $item->esMultiple() && $item->tipo === 'dispositivo' && !empty($referencia?->n_serie))
                                    <p class="text-[11px] font-mono text-gray-500 break-all mt-0.5">S/N: {{ $referencia->n_serie }}</p>
                                @endif
                            </div>
                            @if ($item->trashed())
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 shrink-0">
                                    <i class="fas fa-ban text-[9px]" aria-hidden="true"></i> Anulada
                                </span>
                            @elseif ($item->totalEnCustodia() === 0)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-700 ring-1 ring-inset ring-gray-400/20 shrink-0">
                                    <i class="fas fa-check text-[9px]"></i> Concluida
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Activa ({{ $item->totalEnCustodia() }})
                                </span>
                            @endif
                        </div>

                        {{-- Info del Custodio y Ubicación --}}
                        <div class="bg-gray-50/80 rounded-lg p-2.5 text-xs space-y-1.5 border border-gray-100">
                            <div class="flex items-center gap-2">
                                <span class="text-gray-400 text-xs shrink-0"><i class="fas fa-user-circle" aria-hidden="true"></i></span>
                                @if ($item->es_area_comun)
                                    <span class="font-semibold text-amber-900">Área Común (Uso Compartido)</span>
                                @elseif ($item->empleado)
                                    <span class="font-semibold text-brand-navy truncate">{{ $item->empleado->nombre_completo }}</span>
                                    <span class="text-gray-400 font-mono text-[11px] shrink-0">({{ $item->empleado->codigo }})</span>
                                @else
                                    <span class="text-gray-400 italic">Sin custodio</span>
                                @endif
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-gray-500 pt-1 border-t border-gray-200/50">
                                <span class="truncate"><i class="fas fa-map-marker-alt text-gray-400 mr-1" aria-hidden="true"></i>{{ $item->area }}</span>
                                <span class="shrink-0"><i class="far fa-calendar-alt text-gray-400 mr-1" aria-hidden="true"></i>{{ $item->fecha_entrega?->format('d/m/Y') ?? 'S/F' }}</span>
                            </div>
                        </div>

                        {{-- Acciones en móvil con botones táctiles cómodos --}}
                        <div class="flex items-center justify-between gap-2 pt-1 border-t border-gray-50">
                            <div class="flex items-center gap-1.5">
                                <a href="{{ route('asignaciones.show', $item->id) }}"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-gray-100 text-gray-700 text-xs font-semibold hover:bg-gray-200 transition"
                                    title="Ver detalle del acta">
                                    <i class="fas fa-eye text-[11px]" aria-hidden="true"></i> Ver
                                </a>
                                <a href="{{ route('asignaciones.pdf', $item->id) }}" target="_blank"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-purple-50 text-purple-700 text-xs font-semibold hover:bg-purple-100 transition"
                                    title="Descargar PDF">
                                    <i class="fas fa-file-pdf text-[11px]" aria-hidden="true"></i> PDF
                                </a>
                            </div>

                            @can('admin')
                                @if (! $item->trashed())
                                    <div class="flex items-center gap-1.5">
                                        <a href="{{ route('devoluciones.create', ['asignacion_id' => $item->id, 'from' => 'asignaciones']) }}"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 bg-emerald-600 text-white rounded-lg text-xs font-semibold hover:bg-emerald-700 transition shadow-sm"
                                            title="Registrar devolución de este bien">
                                            <i class="fas fa-undo text-[10px]" aria-hidden="true"></i> Devolver
                                        </a>

                                        @if ($item->puedeSerAnuladaPor(auth()->user()))
                                            <button type="button"
                                                class="p-1.5 rounded-lg text-red-600 hover:bg-red-50 transition btn-anular"
                                                title="Anular asignación"
                                                data-id="{{ $item->id }}"
                                                data-nombre="{{ $referencia->nombre ?? 'Bien' }}"
                                                data-etiqueta="{{ $referencia->etiqueta ?? 'Sin etiqueta' }}">
                                                <i class="fas fa-trash-alt text-xs" aria-hidden="true"></i>
                                            </button>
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
                        <p class="text-xs font-semibold text-gray-700">No se encontraron asignaciones activas</p>
                        <p class="text-[11px] text-gray-400 mt-1">
                            {{ request()->anyFilled(['buscar', 'tipo', 'fecha_inicio', 'fecha_fin']) ? 'Pruebe ajustando los filtros.' : 'No hay asignaciones registradas.' }}
                        </p>
                    </div>
                @endforelse
            </div>

            {{-- Paginación --}}
            @if ($asignaciones->hasPages())
                <div class="px-4 py-3 border-t border-gray-200">
                    {{ $asignaciones->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Formulario oculto para anular asignación con contraseña y motivo --}}
    <form id="form-anular-asignacion" method="POST" style="display: none;">
        @csrf
        @method('DELETE')
        <input type="hidden" name="password" id="input-password-anulacion">
        <input type="hidden" name="motivo_anulacion" id="input-motivo-anulacion">
    </form>

    {{-- Script seguro contra XSS utilizando data attributes y escape nativo --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            function escapeHtml(str) {
                const div = document.createElement('div');
                div.textContent = str || '';
                return div.innerHTML;
            }

            document.querySelectorAll('.btn-anular').forEach(button => {
                button.addEventListener('click', () => {
                    const id = button.dataset.id;
                    const nombre = escapeHtml(button.dataset.nombre);
                    const etiqueta = escapeHtml(button.dataset.etiqueta);

                    Swal.fire({
                        title: '¿Anular esta Asignación?',
                        html: `
                            <p class="text-sm text-gray-600 mb-3">
                                Esta acción debe realizarse <strong>únicamente en caso de equivocación</strong> al registrar.
                                El bien <strong>${nombre}</strong> (${etiqueta}) será liberado inmediatamente y quedará disponible para ser asignado.
                            </p>
                            <div class="text-left space-y-3 mt-3">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                                        Motivo de la anulación <span class="text-red-500">*</span>:
                                    </label>
                                    <textarea id="swal-motivo" class="w-full text-xs p-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-brand-gold focus:border-brand-navy" rows="2" placeholder="Ej: Error al seleccionar el custodio o bien"></textarea>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                                        Ingrese su contraseña para autorizar <span class="text-red-500">*</span>:
                                    </label>
                                    <input type="password" id="swal-password" class="w-full text-xs p-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-brand-gold focus:border-brand-navy" placeholder="Su contraseña actual de sesión...">
                                </div>
                            </div>
                        `,
                        showCancelButton: true,
                        confirmButtonText: 'Sí, Anular y Liberar Bien',
                        cancelButtonText: 'Cancelar',
                        confirmButtonColor: '#DC2626',
                        cancelButtonColor: '#6B7280',
                        focusConfirm: false,
                        preConfirm: () => {
                            const motivo = document.getElementById('swal-motivo')?.value.trim();
                            const password = document.getElementById('swal-password')?.value;
                            if (!motivo || motivo.length < 5) {
                                Swal.showValidationMessage('Debe ingresar un motivo de anulación válido (mínimo 5 caracteres).');
                                return false;
                            }
                            if (!password) {
                                Swal.showValidationMessage('Debe ingresar su contraseña para autorizar.');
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
                            const form = document.getElementById('form-anular-asignacion');
                            form.action = `/asignaciones/${id}`;
                            document.getElementById('input-password-anulacion').value = result.value.password;
                            document.getElementById('input-motivo-anulacion').value = result.value.motivo;
                            form.submit();
                        }
                    });
                });
            });
        });
    </script>
</x-app-layout>
