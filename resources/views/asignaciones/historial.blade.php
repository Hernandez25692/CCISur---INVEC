<x-app-layout>
    <div class="py-4 space-y-6">
        <!-- Encabezado y navegación de retorno -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                @php
                    $volverHistorialUrl = \App\Support\SmartBack::url($empleado->trashed() ? route('empleados.bajas') : route('empleados.index'));
                    $volverHistorialLabel = \App\Support\SmartBack::label(
                        $volverHistorialUrl,
                        $empleado->trashed() ? 'Volver a Colaboradores Dados de Baja' : 'Volver a Colaboradores'
                    );
                @endphp
                <a href="{{ $volverHistorialUrl }}"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-navy hover:text-brand-gold-700 transition mb-2">
                    <i class="fas fa-arrow-left text-[10px]" aria-hidden="true"></i>
                    {{ $volverHistorialLabel }}
                </a>
                <h1 class="text-2xl sm:text-3xl font-bold text-brand-navy">Expediente de Asignaciones y Devoluciones</h1>
                <p class="mt-1 text-sm text-gray-500">Historial documental de actas de entrega y devolución por colaborador</p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if (($totalActivos ?? 0) > 0)
                    <a href="{{ route('empleados.custodia.pdf', $empleado->id) }}" target="_blank" rel="noopener noreferrer"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-brand-navy text-white text-xs font-semibold shadow-sm hover:bg-brand-navy-700 focus:outline-none focus:ring-2 focus:ring-brand-gold transition"
                        title="Generar PDF en tiempo real con los bienes actualmente en custodia de este colaborador">
                        <i class="fas fa-file-pdf text-xs text-brand-gold" aria-hidden="true"></i>
                        Bienes en Custodia (PDF)
                    </a>
                @else
                    <span class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-gray-100 text-gray-400 border border-gray-200 text-xs font-semibold cursor-not-allowed select-none"
                        title="Este colaborador no tiene bienes activos en custodia"
                        aria-disabled="true">
                        <i class="fas fa-file-pdf text-xs text-gray-400" aria-hidden="true"></i>
                        Bienes en Custodia (PDF)
                    </span>
                @endif

                @can('admin')
                    @if ($empleado->trashed())
                        <form action="{{ route('empleados.reactivar', $empleado->id) }}" method="POST" class="inline"
                            data-swal-confirm-reactivar
                            data-swal-nombre="{{ $empleado->nombre_completo }}">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-semibold shadow-sm hover:bg-emerald-600 hover:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 transition">
                                <i class="fas fa-user-check text-xs" aria-hidden="true"></i>
                                Reactivar Colaborador
                            </button>
                        </form>
                    @else
                        <a href="{{ route('empleados.edit', ['empleado' => $empleado->id, 'from' => 'expediente']) }}"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg border border-gray-200 bg-white text-brand-navy text-xs font-semibold shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-gold transition">
                            <i class="fas fa-user-edit text-xs text-brand-gold-600" aria-hidden="true"></i>
                            Editar Colaborador
                        </a>
                    @endif
                @endcan
            </div>
        </div>

        <!-- Ficha resumen del Colaborador -->
        <div x-data="{ openActivos: false }" class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="flex items-start sm:items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-brand-navy text-brand-gold flex items-center justify-center font-bold text-lg shrink-0">
                        {{ strtoupper(substr($empleado->nombre_completo, 0, 1)) }}
                    </div>
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 bg-brand-navy-50 text-brand-navy text-xs font-mono font-semibold rounded-md">
                                {{ $empleado->codigo }}
                            </span>
                            <h2 class="text-lg font-bold text-brand-navy">{{ $empleado->nombre_completo }}</h2>
                            @if ($empleado->trashed())
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/20">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    Inactivo / Dado de baja ({{ $empleado->deleted_at?->format('d/m/Y') }})
                                </span>
                            @elseif ($empleado->reactivadoPor)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-800 ring-1 ring-inset ring-emerald-600/20" title="Reactivado anteriormente por {{ $empleado->reactivadoPor->name }}">
                                    <i class="fas fa-undo text-[10px] text-emerald-600" aria-hidden="true"></i>
                                    Reactivado por {{ $empleado->reactivadoPor->name }}
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-gray-500">
                            <span class="font-mono">DNI: {{ $empleado->identidad_formateada }}</span>
                            <span> · {{ $empleado->gerencia }}</span>
                            <span> · Sede {{ $empleado->ubicacion }}</span>
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-3 lg:pt-0 border-t lg:border-t-0 border-gray-100">
                    @if (($totalActivos ?? 0) > 0)
                        <button type="button"
                            @click="openActivos = !openActivos"
                            :aria-expanded="openActivos.toString()"
                            class="px-3.5 py-2 rounded-lg bg-emerald-50/80 border border-emerald-200/80 hover:bg-emerald-100/80 hover:border-emerald-300 flex items-center gap-2.5 transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-emerald-400/50"
                            title="Clic para ver el listado de bienes actualmente en su poder">
                            <span class="w-2 h-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                            <div class="text-xs">
                                <span class="text-emerald-800 font-medium">Bienes en su poder:</span>
                                <span class="font-bold text-emerald-900 ml-1">{{ $totalActivos }}</span>
                            </div>
                            <i class="fas fa-chevron-down text-[10px] text-emerald-700 transition-transform duration-200"
                                :class="openActivos ? 'rotate-180' : ''" aria-hidden="true"></i>
                        </button>
                    @else
                        <div class="px-3.5 py-2 rounded-lg bg-emerald-50/70 border border-emerald-200/70 flex items-center gap-2.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                            <div class="text-xs">
                                <span class="text-emerald-800 font-medium">Bienes en su poder:</span>
                                <span class="font-bold text-emerald-900 ml-1">0</span>
                            </div>
                        </div>
                    @endif

                    <div class="px-3.5 py-2 rounded-lg bg-gray-50 border border-gray-200 flex items-center gap-2.5">
                        <span class="w-2 h-2 rounded-full bg-gray-400" aria-hidden="true"></span>
                        <div class="text-xs">
                            <span class="text-gray-600 font-medium">Bienes devueltos:</span>
                            <span class="font-bold text-brand-navy ml-1">{{ $totalDevueltos ?? 0 }}</span>
                        </div>
                    </div>

                    <div class="px-3.5 py-2 rounded-lg bg-brand-navy-50/60 border border-brand-navy/15 flex items-center gap-2.5">
                        <i class="fas fa-file-contract text-[11px] text-brand-navy/70" aria-hidden="true"></i>
                        <div class="text-xs">
                            <span class="text-brand-navy/80 font-medium">Actas:</span>
                            <span class="font-bold text-brand-navy ml-1">{{ $empleado->asignaciones_count ?? 0 }}</span>
                        </div>
                    </div>
                </div>
            </div>

            @if (($totalActivos ?? 0) > 0)
                <div x-show="openActivos" x-cloak x-transition
                    class="border-t border-emerald-100 bg-emerald-50/20 px-5 py-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-brand-navy">
                                Bienes actualmente en custodia vigente
                            </h3>
                            @if (count($dispositivosVigentes ?? []) > 0)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-brand-navy-50 text-brand-navy ring-1 ring-inset ring-brand-navy/15">
                                    <i class="fas fa-laptop text-[10px]" aria-hidden="true"></i>
                                    {{ count($dispositivosVigentes) }} {{ count($dispositivosVigentes) === 1 ? 'dispositivo' : 'dispositivos' }}
                                </span>
                            @endif
                            @if (count($mobiliarioVigente ?? []) > 0)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-brand-gold-50 text-brand-gold-800 ring-1 ring-inset ring-brand-gold/30">
                                    <i class="fas fa-chair text-[10px]" aria-hidden="true"></i>
                                    {{ count($mobiliarioVigente) }} {{ count($mobiliarioVigente) === 1 ? 'mueble' : 'muebles' }}
                                </span>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            <a href="{{ route('empleados.custodia.pdf', $empleado->id) }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-white border border-gray-200 text-[11px] font-semibold text-red-700 hover:bg-red-50 hover:border-red-200 transition">
                                <i class="fas fa-file-pdf text-[10px]" aria-hidden="true"></i>
                                Imprimir PDF
                            </a>
                            <button type="button" @click="openActivos = false"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold text-gray-500 hover:text-gray-700 hover:bg-gray-100 transition">
                                <i class="fas fa-times text-[10px]" aria-hidden="true"></i>
                                Ocultar
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto bg-white rounded-lg border border-gray-200/80">
                        <table class="min-w-full divide-y divide-gray-100 text-xs">
                            <thead class="bg-gray-50 text-[11px] uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-3 py-2 text-left font-semibold">Categoría</th>
                                    <th class="px-3 py-2 text-left font-semibold">Etiqueta</th>
                                    <th class="px-3 py-2 text-left font-semibold">Bien / Detalle</th>
                                    <th class="px-3 py-2 text-left font-semibold">Serie / Área</th>
                                    <th class="px-3 py-2 text-left font-semibold">Acta / Entrega</th>
                                    <th class="px-3 py-2 text-right font-semibold">Hoja de Vida</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach (($dispositivosVigentes ?? []) as $d)
                                    <tr class="hover:bg-gray-50/70 transition-colors">
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-brand-navy-50 text-brand-navy">
                                                <i class="fas fa-laptop text-[10px]" aria-hidden="true"></i>
                                                Dispositivo
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap font-mono font-semibold text-brand-navy">
                                            {{ $d['etiqueta'] }}
                                        </td>
                                        <td class="px-3 py-2">
                                            <div class="font-semibold text-gray-900">{{ $d['nombre'] }}</div>
                                            <div class="text-[11px] text-gray-500">
                                                {{ $d['tipo'] }}@if ($d['marca_modelo'] !== '') · {{ $d['marca_modelo'] }}@endif
                                            </div>
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap font-mono text-[11px] text-gray-600">
                                            {{ $d['n_serie'] }}
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            <div class="font-mono font-semibold text-gray-800">{{ $d['acta_codigo'] }}</div>
                                            <div class="text-[11px] text-gray-500">{{ $d['fecha_entrega'] }}</div>
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap text-right">
                                            <a href="{{ route('dispositivos.historial', ['dispositivo' => $d['id'], 'return_to' => request()->fullUrl()]) }}"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-brand-navy-50 text-brand-navy hover:bg-brand-navy hover:text-white text-[11px] font-semibold transition">
                                                <i class="fas fa-external-link-alt text-[9px]" aria-hidden="true"></i>
                                                Ver
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach

                                @foreach (($mobiliarioVigente ?? []) as $m)
                                    <tr class="hover:bg-gray-50/70 transition-colors">
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-brand-gold-50 text-brand-gold-800">
                                                <i class="fas fa-chair text-[10px]" aria-hidden="true"></i>
                                                Mobiliario
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap font-mono font-semibold text-brand-navy">
                                            {{ $m['etiqueta'] }}
                                        </td>
                                        <td class="px-3 py-2">
                                            <div class="font-semibold text-gray-900">{{ $m['nombre'] }}</div>
                                            <div class="text-[11px] text-gray-500">{{ $m['tipo'] }}</div>
                                        </td>
                                        <td class="px-3 py-2 text-[11px] text-gray-600">
                                            {{ $m['area'] }}
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            <div class="font-mono font-semibold text-gray-800">{{ $m['acta_codigo'] }}</div>
                                            <div class="text-[11px] text-gray-500">{{ $m['fecha_entrega'] }}</div>
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap text-right">
                                            <a href="{{ route('mobiliario.historial', ['mobiliario' => $m['id'], 'return_to' => request()->fullUrl()]) }}"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-brand-navy-50 text-brand-navy hover:bg-brand-navy hover:text-white text-[11px] font-semibold transition">
                                                <i class="fas fa-external-link-alt text-[9px]" aria-hidden="true"></i>
                                                Ver
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        @if ($empleado->trashed())
            <div class="bg-amber-50 border border-amber-200/80 rounded-xl p-4 flex items-start gap-3 text-xs text-amber-900 shadow-sm">
                <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                    <i class="fas fa-user-slash text-sm" aria-hidden="true"></i>
                </div>
                <div class="space-y-1">
                    <h3 class="font-semibold text-amber-950 text-sm">Colaborador inactivo / dado de baja</h3>
                    <p class="text-amber-800">
                        Dado de baja el <strong>{{ $empleado->deleted_at?->format('d/m/Y h:i A') }}</strong>
                        @if ($empleado->dadoDeBajaPor)
                            por el usuario <strong>{{ $empleado->dadoDeBajaPor->name }}</strong>.
                        @else
                            .
                        @endif
                    </p>
                </div>
            </div>
        @endif

        <!-- Filtros del Historial (colapsables en móvil) -->
        <div x-data="{ mostrarFiltros: @js((bool) ($hayFiltros ?? false)) }"
            class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <button type="button" @click="mostrarFiltros = !mostrarFiltros"
                :aria-expanded="mostrarFiltros.toString()"
                class="sm:hidden w-full flex items-center justify-between px-4 py-3 text-sm font-semibold text-brand-navy bg-gray-50/70 hover:bg-gray-100/70 transition">
                <span class="inline-flex items-center gap-2">
                    <i class="fas fa-sliders-h text-brand-gold text-xs" aria-hidden="true"></i>
                    Filtrar historial
                    @if ($hayFiltros ?? false)
                        <span class="px-2 py-0.5 text-[11px] rounded-full bg-brand-gold text-brand-navy font-bold">Activos</span>
                    @endif
                </span>
                <i class="fas fa-chevron-down text-xs text-gray-500 transition-transform duration-200"
                    :class="{ 'rotate-180': mostrarFiltros }" aria-hidden="true"></i>
            </button>

            <form method="GET" action="{{ route('asignaciones.historial', $empleado->id) }}"
                :class="{ 'block': mostrarFiltros, 'hidden': !mostrarFiltros }"
                class="{{ ($hayFiltros ?? false) ? 'block' : 'hidden' }} sm:block p-5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="filtro_buscar" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                            Bien, etiqueta o área
                        </label>
                        <input type="text" id="filtro_buscar" name="buscar" value="{{ request('buscar') }}"
                            class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold"
                            placeholder="Ej. Laptop, INV-DIS o Contabilidad">
                    </div>

                    <div>
                        <label for="filtro_tipo" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                            Categoría del bien
                        </label>
                        <select id="filtro_tipo" name="tipo"
                            class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                            <option value="">Todas</option>
                            <option value="mobiliario" @selected(request('tipo') === 'mobiliario')>Mobiliario</option>
                            <option value="dispositivo" @selected(request('tipo') === 'dispositivo')>Dispositivo</option>
                        </select>
                    </div>

                    <div>
                        <label for="filtro_estado" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                            Estado de custodia
                        </label>
                        <select id="filtro_estado" name="estado"
                            class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                            <option value="">Todos los estados</option>
                            <option value="en_poder" @selected(request('estado') === 'en_poder')>En su poder (activos)</option>
                            <option value="parcial" @selected(request('estado') === 'parcial')>Devolución parcial</option>
                            <option value="devuelto" @selected(request('estado') === 'devuelto')>Devuelto completo</option>
                        </select>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2.5 mt-4 pt-4 border-t border-gray-100">
                    <a href="{{ route('asignaciones.historial', $empleado->id) }}"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-gray-300 bg-white text-gray-700 text-sm font-medium hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-gold transition">
                        Limpiar
                    </a>
                    <button type="submit"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-navy text-white text-sm font-semibold shadow-sm hover:bg-brand-navy-700 focus:outline-none focus:ring-2 focus:ring-brand-gold focus:ring-offset-2 transition">
                        <i class="fas fa-search text-xs" aria-hidden="true"></i>
                        Filtrar
                    </button>
                </div>
            </form>
        </div>

        <!-- Tabla de Historial y Actas PDF -->
        <div class="bg-white shadow-sm rounded-xl border border-gray-100 overflow-hidden">
            @if ($asignaciones->total() > 0)
                <div class="px-5 py-3 border-b border-gray-100 bg-gray-50/60 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-600">
                    <p>
                        Mostrando <span class="font-semibold text-brand-navy">{{ $asignaciones->firstItem() }}–{{ $asignaciones->lastItem() }}</span>
                        de <span class="font-semibold text-brand-navy">{{ $asignaciones->total() }}</span>
                        {{ $asignaciones->total() === 1 ? 'registro en el historial' : 'registros en el historial' }}
                    </p>
                    @if ($hayFiltros ?? false)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-brand-gold-50 text-brand-navy font-medium">
                            <i class="fas fa-filter text-[10px]" aria-hidden="true"></i>
                            Filtros aplicados
                        </span>
                    @endif
                </div>
            @endif

            @if ($asignaciones->isEmpty())
                <div class="px-6 py-12 text-center">
                    @if ($hayFiltros ?? false)
                        <i class="fas fa-search text-3xl text-gray-300 mb-2" aria-hidden="true"></i>
                        <h3 class="mt-1 text-sm font-semibold text-brand-navy">No se encontraron registros con esos filtros</h3>
                        <p class="mt-1 text-xs text-gray-500">Probá cambiando el término de búsqueda o la categoría para ver todas las actas del colaborador.</p>
                        <div class="mt-4">
                            <a href="{{ route('asignaciones.historial', $empleado->id) }}"
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-300 bg-white text-brand-navy text-xs font-semibold shadow-sm hover:bg-gray-50 transition">
                                <i class="fas fa-undo" aria-hidden="true"></i>
                                Ver todo el historial
                            </a>
                        </div>
                    @else
                        <i class="fas fa-folder-open text-3xl text-gray-300 mb-2" aria-hidden="true"></i>
                        <h3 class="mt-1 text-sm font-semibold text-brand-navy">Este colaborador aún no tiene asignaciones registradas</h3>
                        <p class="mt-1 text-xs text-gray-500">Cuando se le asigne mobiliario o dispositivos, sus actas de entrega y devolución aparecerán aquí.</p>
                    @endif
                </div>
            @else
                <!-- Vista de Tabla para Escritorio y Tablet (md+) -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-xs">
                        <caption class="sr-only">Historial de asignaciones y devoluciones de {{ $empleado->nombre_completo }}</caption>
                        <thead class="bg-brand-navy text-white">
                            <tr>
                                <th scope="col" class="px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wider whitespace-nowrap"># Acta / Tipo</th>
                                <th scope="col" class="px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wider min-w-[220px]">Bien(es) Asignado(s)</th>
                                <th scope="col" class="hidden xl:table-cell px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Área</th>
                                <th scope="col" class="px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wider whitespace-nowrap">Entrega</th>
                                <th scope="col" class="px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wider whitespace-nowrap">Estado / Devolución</th>
                                <th scope="col" class="px-3.5 py-3 text-center text-xs font-semibold uppercase tracking-wider whitespace-nowrap">Actas y PDFs</th>
                            </tr>
                        </thead>
                        @foreach ($asignaciones as $item)
                            @php
                                $tipoFiltro = request('tipo');
                                $esMultiple = $item->esMultiple();
                                $correlativo = 'ASIG-' . ($item->fecha_entrega ? $item->fecha_entrega->format('Y') : date('Y')) . '-' . str_pad((string) $item->id, 4, '0', STR_PAD_LEFT);
                                $detallesVisibles = ($esMultiple && in_array($tipoFiltro, ['dispositivo', 'mobiliario'], true))
                                    ? $item->detalles->where('tipo', $tipoFiltro)->values()
                                    : $item->detalles;
                                $totalDetalles = $item->detalles->count();
                                $enCustodia = $esMultiple ? $item->totalEnCustodia() : ($item->devolucion ? 0 : 1);
                                $devueltos = $esMultiple ? $item->totalDevueltos() : ($item->devolucion ? 1 : 0);
                                $devolucionesOrdenadas = $item->devoluciones->sortByDesc('id')->values();
                                $ultimaDevolucion = $devolucionesOrdenadas->first() ?? $item->devolucion;

                                // Mapear qué devolución corresponde a cada detalle (para actas múltiples/parciales)
                                $devolucionPorDetalleId = [];
                                foreach ($devolucionesOrdenadas as $devActa) {
                                    foreach ($devActa->detalles as $devDet) {
                                        if ($devDet->asignacion_detalle_id) {
                                            $devolucionPorDetalleId[$devDet->asignacion_detalle_id] = $devActa;
                                        }
                                    }
                                }

                                $conteoDisp = $detallesVisibles->where('tipo', 'dispositivo')->count();
                                $conteoMob = $detallesVisibles->where('tipo', 'mobiliario')->count();
                            @endphp
                            <tbody x-data="{ abierto: false, menuDevs: false }" class="bg-white divide-y divide-gray-100 border-b border-gray-100">
                                <tr class="hover:bg-brand-gold-50/35 transition-colors">
                                    {{-- # Acta / Tipo --}}
                                    <td class="px-3.5 py-3 whitespace-nowrap">
                                        <a href="{{ route('asignaciones.show', ['asignacion' => $item->id, 'return_to' => request()->fullUrl()]) }}"
                                            class="font-mono font-bold text-brand-navy hover:text-brand-gold-700 hover:underline transition">
                                            {{ $correlativo }}
                                        </a>
                                        <div class="mt-1">
                                            @if ($esMultiple)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-purple-50 text-purple-700 ring-1 ring-inset ring-purple-600/20">
                                                    <i class="fas fa-boxes-stacked text-[9px]" aria-hidden="true"></i>
                                                    Múltiple ({{ $detallesVisibles->count() }})
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $item->tipo === 'dispositivo' ? 'bg-blue-50 text-blue-700 ring-blue-600/20' : 'bg-amber-50 text-amber-700 ring-amber-600/20' }} ring-1 ring-inset">
                                                    <i class="fas {{ $item->tipo === 'dispositivo' ? 'fa-laptop' : 'fa-chair' }} text-[9px]" aria-hidden="true"></i>
                                                    {{ ucfirst($item->tipo) }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    {{-- Bien(es) Asignado(s) --}}
                                    <td class="px-3.5 py-3">
                                        @if ($esMultiple)
                                            <div class="flex flex-wrap items-center gap-2">
                                                <button type="button" @click="abierto = !abierto"
                                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-purple-50 hover:bg-purple-100 text-purple-800 border border-purple-200 transition cursor-pointer select-none">
                                                    <i class="fas fa-list-ul text-[10px] text-purple-600" aria-hidden="true"></i>
                                                    <span x-text="abierto ? 'Ocultar detalle' : 'Ver {{ $detallesVisibles->count() }} {{ $detallesVisibles->count() === 1 ? 'bien' : 'bienes' }}'"></span>
                                                    <i class="fas fa-chevron-down text-[9px] text-purple-500 transition-transform duration-200"
                                                        :class="abierto ? 'rotate-180' : ''" aria-hidden="true"></i>
                                                </button>
                                                <span class="text-[11px] text-gray-500">
                                                    @if ($conteoDisp > 0 && $conteoMob > 0)
                                                        {{ $conteoDisp }} disp. &bull; {{ $conteoMob }} mob.
                                                    @elseif ($conteoDisp > 0)
                                                        {{ $conteoDisp }} {{ $conteoDisp === 1 ? 'dispositivo' : 'dispositivos' }}
                                                    @elseif ($conteoMob > 0)
                                                        {{ $conteoMob }} mobiliario
                                                    @endif
                                                </span>
                                            </div>
                                            <div class="xl:hidden text-[11px] text-gray-500 mt-1">Área: {{ $item->area }}</div>
                                        @else
                                            <div class="font-semibold text-gray-900">{{ $item->nombre_bien }}</div>
                                            <div class="mt-0.5 flex items-center gap-1.5 flex-wrap">
                                                <span class="px-1.5 py-0.5 bg-brand-navy-50 text-brand-navy text-[10px] font-mono font-semibold rounded border border-brand-navy/10 whitespace-nowrap">
                                                    {{ $item->etiqueta_bien }}
                                                </span>
                                                <span class="xl:hidden text-[11px] text-gray-500">&bull; {{ $item->area }}</span>
                                            </div>
                                        @endif
                                    </td>

                                    {{-- Área --}}
                                    <td class="hidden xl:table-cell px-3.5 py-3 text-gray-600">
                                        {{ $item->area }}
                                    </td>

                                    {{-- Entrega --}}
                                    <td class="px-3.5 py-3 whitespace-nowrap">
                                        <div class="text-gray-900 font-semibold">{{ $item->fecha_entrega?->format('d/m/Y') ?? 'N/A' }}</div>
                                        <div class="text-[11px] text-gray-500">Entregó: {{ $item->entregado_por }}</div>
                                    </td>

                                    {{-- Estado / Devolución --}}
                                    <td class="px-3.5 py-3 whitespace-nowrap">
                                        @if ($esMultiple && $enCustodia > 0 && $devueltos > 0)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-[11px] font-semibold rounded-full ring-1 ring-inset bg-amber-50 text-amber-800 ring-amber-600/25">
                                                <i class="fas fa-adjust text-[9px]" aria-hidden="true"></i>
                                                Parcial ({{ $devueltos }}/{{ $totalDetalles }} dev.)
                                            </span>
                                            @if ($ultimaDevolucion)
                                                <div class="mt-0.5 text-[11px] text-gray-500">
                                                    Últ. dev: {{ $ultimaDevolucion->fecha_devolucion?->format('d/m/Y') }}
                                                </div>
                                            @endif
                                        @elseif ($enCustodia === 0 && $ultimaDevolucion)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-[11px] font-semibold rounded-full ring-1 ring-inset bg-gray-100 text-gray-700 ring-gray-500/25">
                                                <i class="fas fa-check-circle text-[9px] text-gray-500" aria-hidden="true"></i>
                                                Devuelto completo
                                            </span>
                                            <div class="mt-0.5 text-[11px] text-gray-500">
                                                {{ $ultimaDevolucion->fecha_devolucion?->format('d/m/Y') }} &bull; {{ $ultimaDevolucion->recibido_por }}
                                            </div>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-[11px] font-semibold rounded-full ring-1 ring-inset bg-emerald-50 text-emerald-700 ring-emerald-600/20">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                                                En su poder{{ $esMultiple ? " ({$enCustodia}/{$totalDetalles})" : '' }}
                                            </span>
                                        @endif
                                    </td>

                                    {{-- Actas y PDFs --}}
                                    <td class="px-3.5 py-3 whitespace-nowrap text-center">
                                        <div class="inline-flex items-center justify-center gap-1.5">
                                            <a href="{{ route('asignaciones.show', ['asignacion' => $item->id, 'return_to' => request()->fullUrl()]) }}"
                                                class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-gray-100 text-brand-navy text-xs font-semibold hover:bg-gray-200 transition"
                                                title="Ver detalle del acta de asignación">
                                                <i class="fas fa-eye text-[11px]" aria-hidden="true"></i>
                                                <span>Ver</span>
                                            </a>

                                            <a href="{{ route('asignaciones.pdf', $item->id) }}" target="_blank" rel="noopener"
                                                class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-brand-navy-50 text-brand-navy text-xs font-semibold hover:bg-brand-navy hover:text-white transition"
                                                title="Descargar Acta de Entrega en PDF">
                                                <i class="fas fa-file-pdf text-[11px]" aria-hidden="true"></i>
                                                <span>Entrega</span>
                                            </a>

                                            @if ($devolucionesOrdenadas->count() > 1)
                                                <div class="relative inline-block text-left">
                                                    <button type="button" @click="menuDevs = !menuDevs" @click.outside="menuDevs = false"
                                                        class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-brand-gold-50 text-brand-navy text-xs font-semibold hover:bg-brand-gold transition cursor-pointer">
                                                        <i class="fas fa-file-pdf text-[11px] text-brand-gold-700" aria-hidden="true"></i>
                                                        <span>Devol. ({{ $devolucionesOrdenadas->count() }})</span>
                                                        <i class="fas fa-chevron-down text-[9px]" aria-hidden="true"></i>
                                                    </button>
                                                    <div x-show="menuDevs" x-cloak
                                                        class="absolute right-0 mt-1 w-60 bg-white rounded-lg shadow-lg border border-gray-200 py-1 z-30 text-left">
                                                        @foreach ($devolucionesOrdenadas as $devActa)
                                                            @php
                                                                $corrDev = 'DEV-INV-' . ($devActa->fecha_devolucion ? $devActa->fecha_devolucion->format('Y') : date('Y')) . '-' . str_pad((string) $devActa->id, 4, '0', STR_PAD_LEFT);
                                                                $cantBienesDev = $devActa->detalles->count();
                                                            @endphp
                                                            <div class="px-3 py-1.5 hover:bg-gray-50 flex items-center justify-between gap-2 text-[11px]">
                                                                <div>
                                                                    <div class="font-mono font-bold text-brand-navy">{{ $corrDev }}</div>
                                                                    <div class="text-[10px] text-gray-500">
                                                                        {{ $devActa->fecha_devolucion?->format('d/m/Y') }}
                                                                        @if ($cantBienesDev > 0)
                                                                            &bull; {{ $cantBienesDev }} {{ $cantBienesDev === 1 ? 'bien' : 'bienes' }}
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                                <div class="flex items-center gap-1">
                                                                    <a href="{{ route('devoluciones.show', ['devolucion' => $devActa->id, 'return_to' => request()->fullUrl()]) }}"
                                                                        class="p-1 rounded text-brand-navy hover:bg-gray-200" title="Ver acta">
                                                                        <i class="fas fa-eye text-[10px]"></i>
                                                                    </a>
                                                                    <a href="{{ route('devoluciones.pdf', $devActa->id) }}" target="_blank" rel="noopener"
                                                                        class="p-1 rounded text-brand-gold-700 hover:bg-brand-gold-50" title="Descargar PDF">
                                                                        <i class="fas fa-file-pdf text-[10px]"></i>
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @elseif ($ultimaDevolucion)
                                                <a href="{{ route('devoluciones.pdf', $ultimaDevolucion->id) }}" target="_blank" rel="noopener"
                                                    class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-brand-gold-50 text-brand-navy text-xs font-semibold hover:bg-brand-gold transition"
                                                    title="Descargar Acta de Devolución en PDF">
                                                    <i class="fas fa-file-pdf text-[11px] text-brand-gold-700" aria-hidden="true"></i>
                                                    <span>Devolución</span>
                                                </a>
                                            @else
                                                <button type="button"
                                                    data-swal-locked
                                                    data-swal-title="Sin acta de devolución"
                                                    data-swal-text="Este bien aún continúa en poder del colaborador, por lo que no se ha emitido un acta de devolución."
                                                    class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-gray-100 text-gray-400 text-xs font-semibold cursor-not-allowed"
                                                    title="Aún no cuenta con acta de devolución">
                                                    <i class="fas fa-file-pdf text-[11px]" aria-hidden="true"></i>
                                                    <span>Devolución</span>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>

                                {{-- Fila expandible interactiva para desglose de bienes en actas múltiples --}}
                                @if ($esMultiple)
                                    <tr x-show="abierto" x-cloak class="bg-purple-50/35">
                                        <td colspan="6" class="px-5 py-3.5 border-t border-purple-100">
                                            <div class="flex items-center justify-between gap-2 mb-2.5">
                                                <p class="text-[11px] font-bold uppercase tracking-wider text-purple-900">
                                                    <i class="fas fa-boxes-stacked mr-1 text-purple-600" aria-hidden="true"></i>
                                                    Desglose de bienes del acta {{ $correlativo }}
                                                </p>
                                                <span class="text-[11px] text-gray-500">
                                                    <strong class="text-emerald-700">{{ $enCustodia }}</strong> en custodia &bull;
                                                    <strong class="text-gray-700">{{ $devueltos }}</strong> devueltos
                                                </span>
                                            </div>
                                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-2">
                                                @foreach ($detallesVisibles as $det)
                                                    @php
                                                        $bienDet = $det->bien;
                                                        $estaDevueltoDet = $det->estado_custodia === \App\Models\AsignacionDetalle::CUSTODIA_DEVUELTO;
                                                        $devActaDet = $devolucionPorDetalleId[$det->id] ?? null;
                                                    @endphp
                                                    <div class="p-2.5 bg-white rounded-lg border {{ $estaDevueltoDet ? 'border-gray-200' : 'border-emerald-200/80' }} flex items-center justify-between gap-3 shadow-2xs">
                                                        <div class="min-w-0">
                                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                                <span class="font-mono text-[10px] font-bold text-brand-navy bg-gray-100 px-1.5 py-0.5 rounded border border-gray-200 whitespace-nowrap">
                                                                    {{ $bienDet?->etiqueta ?? 'Sin placa' }}
                                                                </span>
                                                                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded {{ $det->tipo === 'dispositivo' ? 'bg-blue-50 text-blue-700' : 'bg-amber-50 text-amber-700' }}">
                                                                    {{ ucfirst($det->tipo) }}
                                                                </span>
                                                            </div>
                                                            <p class="text-xs font-semibold text-gray-900 truncate mt-1" title="{{ $bienDet?->nombre ?? 'Bien' }}">
                                                                {{ $bienDet?->nombre ?? 'Bien no disponible' }}
                                                            </p>
                                                        </div>

                                                        <div class="shrink-0 text-right">
                                                            @if ($estaDevueltoDet)
                                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-700">
                                                                    <i class="fas fa-check text-[8px]"></i> Devuelto
                                                                </span>
                                                                @if ($devActaDet)
                                                                    <div class="mt-1 flex items-center justify-end gap-1.5">
                                                                        <a href="{{ route('devoluciones.show', ['devolucion' => $devActaDet->id, 'return_to' => request()->fullUrl()]) }}"
                                                                            class="text-[10px] font-semibold text-brand-navy hover:underline">
                                                                            Acta #{{ $devActaDet->id }}
                                                                        </a>
                                                                        <a href="{{ route('devoluciones.pdf', $devActaDet->id) }}" target="_blank" rel="noopener"
                                                                            class="text-[10px] text-brand-gold-700 hover:underline" title="Descargar PDF de devolución">
                                                                            <i class="fas fa-file-pdf"></i>
                                                                        </a>
                                                                    </div>
                                                                @endif
                                                            @else
                                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> En custodia
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>

                                            @if ($devolucionesOrdenadas->count() > 1)
                                                <div class="mt-3 pt-2.5 border-t border-purple-200/70 flex flex-wrap items-center gap-2">
                                                    <span class="text-[10px] font-bold uppercase tracking-wider text-brand-navy/80">
                                                        <i class="fas fa-file-signature mr-1 text-brand-gold-700" aria-hidden="true"></i>
                                                        Actas de devolución emitidas ({{ $devolucionesOrdenadas->count() }}):
                                                    </span>
                                                    @foreach ($devolucionesOrdenadas as $devActa)
                                                        @php
                                                            $corrDev = 'DEV-INV-' . ($devActa->fecha_devolucion ? $devActa->fecha_devolucion->format('Y') : date('Y')) . '-' . str_pad((string) $devActa->id, 4, '0', STR_PAD_LEFT);
                                                            $cantBienesDev = $devActa->detalles->count();
                                                        @endphp
                                                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-brand-gold/40 shadow-2xs text-[11px]">
                                                            <a href="{{ route('devoluciones.show', ['devolucion' => $devActa->id, 'return_to' => request()->fullUrl()]) }}"
                                                                class="font-mono font-bold text-brand-navy hover:underline"
                                                                title="Ver detalle del acta {{ $corrDev }}">
                                                                {{ $corrDev }}
                                                            </a>
                                                            <span class="text-[10px] text-gray-500">
                                                                ({{ $devActa->fecha_devolucion?->format('d/m/Y') }} &bull; {{ $cantBienesDev }} {{ $cantBienesDev === 1 ? 'bien' : 'bienes' }})
                                                            </span>
                                                            <a href="{{ route('devoluciones.pdf', $devActa->id) }}" target="_blank" rel="noopener"
                                                                class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-brand-gold-50 text-brand-navy font-semibold hover:bg-brand-gold transition text-[10px]"
                                                                title="Descargar PDF de {{ $corrDev }}">
                                                                <i class="fas fa-file-pdf text-brand-gold-700"></i> PDF
                                                            </a>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        @endforeach
                    </table>
                </div>

                <!-- Vista de Tarjetas para Móvil (< md) -->
                <div class="md:hidden divide-y divide-gray-100">
                    @foreach ($asignaciones as $item)
                        @php
                            $tipoFiltro = request('tipo');
                            $esMultiple = $item->esMultiple();
                            $correlativo = 'ASIG-' . ($item->fecha_entrega ? $item->fecha_entrega->format('Y') : date('Y')) . '-' . str_pad((string) $item->id, 4, '0', STR_PAD_LEFT);
                            $detallesVisibles = ($esMultiple && in_array($tipoFiltro, ['dispositivo', 'mobiliario'], true))
                                ? $item->detalles->where('tipo', $tipoFiltro)->values()
                                : $item->detalles;
                            $totalDetalles = $item->detalles->count();
                            $enCustodia = $esMultiple ? $item->totalEnCustodia() : ($item->devolucion ? 0 : 1);
                            $devueltos = $esMultiple ? $item->totalDevueltos() : ($item->devolucion ? 1 : 0);
                            $ultimaDevolucion = $item->devoluciones->sortByDesc('id')->first() ?? $item->devolucion;
                        @endphp
                        <div x-data="{ abierto: false }" class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <a href="{{ route('asignaciones.show', ['asignacion' => $item->id, 'return_to' => request()->fullUrl()]) }}"
                                        class="inline-block px-2 py-0.5 bg-brand-navy-50 text-brand-navy text-xs font-mono font-bold rounded mb-1">
                                        {{ $correlativo }}
                                    </a>
                                    @if ($esMultiple)
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-purple-50 text-purple-700 ring-1 ring-inset ring-purple-600/20">
                                                <i class="fas fa-boxes-stacked text-[9px]"></i> Múltiple ({{ $detallesVisibles->count() }})
                                            </span>
                                            <button type="button" @click="abierto = !abierto"
                                                class="text-[11px] font-semibold text-purple-700 underline">
                                                <span x-text="abierto ? 'Ocultar' : 'Ver bienes'"></span>
                                            </button>
                                        </div>
                                    @else
                                        <h3 class="text-sm font-bold text-gray-900">{{ $item->nombre_bien }}</h3>
                                        <p class="text-xs text-gray-500 font-mono">{{ $item->etiqueta_bien }}</p>
                                    @endif
                                    <p class="text-xs text-gray-500 mt-0.5">{{ $item->area }}</p>
                                </div>
                                @if ($esMultiple && $enCustodia > 0 && $devueltos > 0)
                                    <span class="inline-flex items-center px-2 py-0.5 text-[11px] font-semibold rounded-full ring-1 ring-inset shrink-0 bg-amber-50 text-amber-800 ring-amber-600/25">
                                        Parcial ({{ $devueltos }}/{{ $totalDetalles }})
                                    </span>
                                @elseif ($enCustodia === 0 && $ultimaDevolucion)
                                    <span class="inline-flex items-center px-2 py-0.5 text-[11px] font-semibold rounded-full ring-1 ring-inset shrink-0 bg-gray-100 text-gray-700 ring-gray-500/20">
                                        Devuelto
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 text-[11px] font-semibold rounded-full ring-1 ring-inset shrink-0 bg-emerald-50 text-emerald-700 ring-emerald-600/20">
                                        En su poder{{ $esMultiple ? " ({$enCustodia})" : '' }}
                                    </span>
                                @endif
                            </div>

                            @if ($esMultiple)
                                <div x-show="abierto" x-cloak class="space-y-1.5 bg-purple-50/50 p-2.5 rounded-lg border border-purple-100">
                                    @foreach ($detallesVisibles as $det)
                                        @php
                                            $bienDet = $det->bien;
                                            $estaDevueltoDet = $det->estado_custodia === \App\Models\AsignacionDetalle::CUSTODIA_DEVUELTO;
                                        @endphp
                                        <div class="bg-white p-2 rounded border border-purple-100 flex items-center justify-between gap-2 text-xs">
                                            <div class="min-w-0">
                                                <span class="font-mono text-[10px] font-bold text-brand-navy">{{ $bienDet?->etiqueta ?? 'Sin placa' }}</span>
                                                <p class="font-medium text-gray-800 truncate">{{ $bienDet?->nombre ?? 'Bien' }}</p>
                                            </div>
                                            <span class="shrink-0 text-[10px] font-semibold px-1.5 py-0.5 rounded {{ $estaDevueltoDet ? 'bg-gray-100 text-gray-600' : 'bg-emerald-50 text-emerald-700' }}">
                                                {{ $estaDevueltoDet ? 'Devuelto' : 'En custodia' }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <div class="pt-2 border-t border-gray-50 text-xs text-gray-600 space-y-0.5">
                                <p>
                                    <span class="font-semibold text-brand-navy">Entrega:</span>
                                    {{ $item->fecha_entrega?->format('d/m/Y') ?? 'N/A' }} ({{ $item->entregado_por }})
                                </p>
                                @if ($ultimaDevolucion)
                                    <p>
                                        <span class="font-semibold text-brand-navy">Última devolución:</span>
                                        {{ $ultimaDevolucion->fecha_devolucion?->format('d/m/Y') }} ({{ $ultimaDevolucion->recibido_por }})
                                    </p>
                                @endif
                            </div>

                            @php
                                $devolucionesMovil = $item->devoluciones->sortByDesc('id')->values();
                            @endphp
                            <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                                <a href="{{ route('asignaciones.show', ['asignacion' => $item->id, 'return_to' => request()->fullUrl()]) }}"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-gray-100 text-brand-navy text-xs font-semibold hover:bg-gray-200 transition">
                                    <i class="fas fa-eye text-xs" aria-hidden="true"></i>
                                    Ver
                                </a>
                                <a href="{{ route('asignaciones.pdf', $item->id) }}" target="_blank" rel="noopener"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-brand-navy-50 text-brand-navy text-xs font-semibold hover:bg-brand-navy hover:text-white transition">
                                    <i class="fas fa-file-pdf text-xs" aria-hidden="true"></i>
                                    Acta Entrega
                                </a>

                                @if ($devolucionesMovil->count() > 1)
                                    @foreach ($devolucionesMovil as $devActa)
                                        @php
                                            $cantBienesDev = $devActa->detalles->count();
                                        @endphp
                                        <a href="{{ route('devoluciones.pdf', $devActa->id) }}" target="_blank" rel="noopener"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-brand-gold-50 text-brand-navy text-xs font-semibold hover:bg-brand-gold transition"
                                            title="Descargar PDF del Acta #{{ $devActa->id }}">
                                            <i class="fas fa-file-pdf text-xs text-brand-gold-700" aria-hidden="true"></i>
                                            Dev. #{{ $devActa->id }} ({{ $cantBienesDev }})
                                        </a>
                                    @endforeach
                                @elseif ($ultimaDevolucion)
                                    <a href="{{ route('devoluciones.pdf', $ultimaDevolucion->id) }}" target="_blank" rel="noopener"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-brand-gold-50 text-brand-navy text-xs font-semibold hover:bg-brand-gold transition">
                                        <i class="fas fa-file-pdf text-xs text-brand-gold-700" aria-hidden="true"></i>
                                        Acta Devolución
                                    </a>
                                @else
                                    <button type="button"
                                        data-swal-locked
                                        data-swal-title="Sin acta de devolución"
                                        data-swal-text="Este bien aún continúa en poder del colaborador, por lo que no se ha emitido un acta de devolución."
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-gray-100 text-gray-400 text-xs font-semibold cursor-not-allowed"
                                        title="Aún no cuenta con acta de devolución">
                                        <i class="fas fa-file-pdf text-xs" aria-hidden="true"></i>
                                        Acta Devolución
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($asignaciones->hasPages())
                <div class="px-5 py-4 border-t border-gray-100 bg-gray-50/50">
                    {{ $asignaciones->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
