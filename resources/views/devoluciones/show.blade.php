<x-app-layout>
    <div class="py-6 space-y-6 max-w-4xl mx-auto">
        {{-- Navegación superior y acción principal --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs text-gray-500 mb-1" aria-label="Breadcrumb">
                    <a href="{{ route('dashboard') }}" class="hover:text-brand-navy">Inicio</a>
                    <span>/</span>
                    <a href="{{ route('devoluciones.index') }}" class="hover:text-brand-navy">Devoluciones</a>
                    <span>/</span>
                    <span class="text-brand-navy font-semibold">{{ $correlativo }}</span>
                </nav>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-brand-navy tracking-tight">Acta de Devolución de Bien</h1>
                    @if ($devolucion->trashed())
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20">
                            <i class="fas fa-ban text-xs text-rose-500" aria-hidden="true"></i>
                            Devolución Anulada
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            Devolución Registrada (Finiquito)
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                {{-- Único botón de descarga/impresión oficial --}}
                <a href="{{ route('devoluciones.pdf', $devolucion) }}"
                    target="_blank"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-brand-navy hover:bg-brand-navy-700 text-white rounded-lg text-xs font-semibold shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-gold transition">
                    <svg class="w-4 h-4 text-brand-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Descargar Acta PDF
                </a>
                
                @php
                    $volverUrl = \App\Support\SmartBack::url($devolucion->trashed() ? route('devoluciones.bajas') : route('devoluciones.index'));
                    $volverLabel = \App\Support\SmartBack::label($volverUrl, 'Volver');
                @endphp
                <a href="{{ $volverUrl }}"
                    class="inline-flex items-center justify-center gap-1.5 px-3 py-2 border border-slate-300 rounded-lg text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 transition">
                    <i class="fas fa-arrow-left text-[10px]" aria-hidden="true"></i>
                    <span>{{ $volverLabel }}</span>
                </a>
            </div>
        </div>

        @if ($devolucion->trashed())
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 sm:p-5 text-rose-900 shadow-sm">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <div class="p-2 rounded-lg bg-rose-100 text-rose-600 shrink-0">
                            <i class="fas fa-ban text-base"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-rose-950">Acta de Devolución Anulada (Dada de Baja)</h3>
                            <p class="text-xs text-rose-800 mt-0.5">
                                Anulada el <strong>{{ $devolucion->deleted_at->format('d/m/Y h:i A') }}</strong> por <strong>{{ $devolucion->anuladoPor?->name ?? 'Administración' }}</strong>.
                            </p>
                            @if ($devolucion->motivo_anulacion)
                                <p class="text-xs text-rose-900 mt-1.5 bg-rose-100/70 p-2 rounded-md font-medium">
                                    <strong>Motivo:</strong> {{ $devolucion->motivo_anulacion }}
                                </p>
                            @endif
                        </div>
                    </div>
                    @can('admin')
                        @php
                            $motivoNoReactivable = $devolucion->motivoNoReactivable(auth()->user());
                        @endphp
                        @if ($motivoNoReactivable)
                            <span class="shrink-0 inline-flex items-center gap-1.5 px-3 py-2 bg-rose-100/90 text-rose-800 text-xs font-semibold rounded-lg border border-rose-300 cursor-not-allowed select-none max-w-sm text-center"
                                title="{{ $motivoNoReactivable }}">
                                <i class="fas fa-lock text-xs"></i>
                                <span>{{ $motivoNoReactivable }}</span>
                            </span>
                        @else
                            <button type="button" id="btn-reactivar-devolucion"
                                data-es-superadmin="{{ auth()->user()?->esSuperAdmin() ? '1' : '0' }}"
                                data-plazo-admin-vencido="{{ $devolucion->plazoReactivacionAdminExpirado() ? '1' : '0' }}"
                                class="shrink-0 px-3 py-2 bg-rose-700 hover:bg-rose-800 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                                <i class="fas fa-redo-alt mr-1"></i> Reactivar Devolución
                            </button>
                        @endif
                    @endcan
                </div>
            </div>
        @endif

        {{-- Tarjeta Principal del Acta --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
            {{-- Encabezado Institucional SÓLIDO (Sin degradados blancos que dificulten lectura) --}}
            <div class="bg-brand-navy text-white p-6 sm:p-7 border-b-4 border-brand-gold">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-brand-gold">Cámara de Comercio e Industrias del Sur</p>
                        <h2 class="text-xl sm:text-2xl font-bold mt-1 text-white">Acta Formal de Devolución y Recepción</h2>
                        <p class="text-xs text-gray-300 mt-0.5">Sistema Integrado de Control de Inventario (INVEC)</p>
                    </div>
                    <div class="bg-brand-navy-900/80 px-4 py-2.5 rounded-xl border border-brand-gold/30 text-left sm:text-right shrink-0">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-brand-gold">Correlativo Oficial de Acta</p>
                        <p class="font-mono text-base sm:text-lg font-extrabold text-white tracking-wide mt-0.5">
                            {{ $correlativo }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="p-6 sm:p-8 space-y-6">
                {{-- Ficha del Colaborador / Custodio que devuelve --}}
                <div class="p-4 rounded-xl border border-gray-200 bg-gray-50/50">
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">Colaborador / Custodio Saliente</p>
                    @if ($asignacion->es_area_comun)
                        <div class="flex items-center gap-3.5">
                            <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center text-xl shrink-0 font-bold">
                                AC
                            </div>
                            <div>
                                <span class="px-2.5 py-0.5 rounded text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                    Recepción desde Espacio / Área Común
                                </span>
                                <h3 class="text-base font-bold text-brand-navy mt-1">{{ $asignacion->area }}</h3>
                                <p class="text-xs text-gray-500">Bien retirado del uso común institucional de CCISur.</p>
                            </div>
                        </div>
                    @elseif ($asignacion->empleado)
                        <div class="flex items-center gap-3.5">
                            <div class="w-12 h-12 rounded-xl bg-brand-navy text-brand-gold flex items-center justify-center font-bold text-lg shrink-0">
                                {{ strtoupper(substr($asignacion->empleado->nombre_completo, 0, 1)) }}
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-brand-navy text-white">
                                        {{ $asignacion->empleado->codigo }}
                                    </span>
                                    <h3 class="text-base font-bold text-brand-navy">{{ $asignacion->empleado->nombre_completo }}</h3>
                                </div>
                                <p class="text-xs text-gray-600 mt-1">
                                    <strong>Identidad:</strong> {{ $asignacion->empleado->identidad_formateada ?? $asignacion->empleado->identidad ?? 'No registrada' }} &bull;
                                    <strong>Área / Gerencia:</strong> {{ $asignacion->area }}
                                </p>
                            </div>
                        </div>
                    @else
                        <p class="text-sm text-gray-500 italic">Información de custodia no disponible.</p>
                    @endif
                </div>

                {{-- Aviso de Devolución Parcial si la asignación aún mantiene bienes en custodia --}}
                @if ($asignacion && $asignacion->totalEnCustodia() > 0)
                    <div class="p-4 rounded-xl border border-amber-200 bg-amber-50/80 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs text-amber-900 shadow-2xs">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center font-bold text-sm shrink-0">
                                <i class="fas fa-boxes-stacked"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-amber-950">Devolución Parcial de Inventario</h4>
                                <p class="text-amber-800 mt-0.5">
                                    Esta acta ampara la devolución de <strong>{{ $devolucion->detalles->count() > 0 ? $devolucion->detalles->count() : 1 }} bien(es)</strong>. La asignación mantiene <strong>{{ $asignacion->totalEnCustodia() }} bien(es) en custodia activa</strong>.
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('asignaciones.show', $asignacion->id) }}"
                            class="px-3 py-1.5 bg-amber-700 hover:bg-amber-800 text-white rounded-lg font-semibold shrink-0 transition">
                            Ver Asignación &rarr;
                        </a>
                    </div>
                @endif

                {{-- Detalle de los Bienes Devueltos en esta Acta --}}
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500">
                            Bienes Devueltos en esta Acta ({{ $devolucion->detalles->count() > 0 ? $devolucion->detalles->count() : 1 }})
                        </h3>
                    </div>

                    @if ($devolucion->detalles->isNotEmpty())
                        @php
                            $totalBodega = $devolucion->detalles->where('destino', 'bodega')->count();
                            $totalTaller = $devolucion->detalles->where('destino', 'taller')->count();
                            $totalBaja = $devolucion->detalles->where('destino', 'baja')->count();
                        @endphp
                        {{-- Resumen de Destinos Asignados a los Bienes --}}
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
                            <div class="p-3 rounded-xl border border-emerald-200 bg-emerald-50/60 flex items-center gap-3">
                                <div class="w-9 h-9 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center text-sm shrink-0">
                                    <i class="fas fa-warehouse" aria-hidden="true"></i>
                                </div>
                                <div>
                                    <div class="text-xs font-bold text-emerald-950">Bodega Central ({{ $totalBodega }})</div>
                                    <p class="text-[11px] text-emerald-800">Disponible para futuras asignaciones</p>
                                </div>
                            </div>
                            <div class="p-3 rounded-xl border border-purple-200 bg-purple-50/60 flex items-center gap-3">
                                <div class="w-9 h-9 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center text-sm shrink-0">
                                    <i class="fas fa-tools" aria-hidden="true"></i>
                                </div>
                                <div>
                                    <div class="text-xs font-bold text-purple-950">Taller Técnico ({{ $totalTaller }})</div>
                                    <p class="text-[11px] text-purple-800">Remitido a revisión o reparación</p>
                                </div>
                            </div>
                            <div class="p-3 rounded-xl border border-rose-200 bg-rose-50/60 flex items-center gap-3">
                                <div class="w-9 h-9 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center text-sm shrink-0">
                                    <i class="fas fa-arrow-circle-down" aria-hidden="true"></i>
                                </div>
                                <div>
                                    <div class="text-xs font-bold text-rose-950">Archivo de Bajas ({{ $totalBaja }})</div>
                                    <p class="text-[11px] text-rose-800">Dado de baja por daño o avería</p>
                                </div>
                            </div>
                        </div>

                        <div class="border border-gray-200 rounded-xl overflow-hidden bg-white shadow-2xs">
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                                    <thead class="bg-gray-50 text-gray-600 font-bold uppercase tracking-wider text-[11px]">
                                        <tr>
                                            <th class="px-3.5 py-2.5 w-10 text-center">#</th>
                                            <th class="px-3.5 py-2.5">Código / Placa</th>
                                            <th class="px-3.5 py-2.5">Bien / Descripción</th>
                                            <th class="px-3.5 py-2.5">Tipo</th>
                                            <th class="px-3.5 py-2.5 text-center">Estado al Devolver</th>
                                            <th class="px-3.5 py-2.5 text-center">Destino Tras Devolución</th>
                                            <th class="px-3.5 py-2.5">Observaciones</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        @foreach ($devolucion->detalles as $idx => $det)
                                            @php
                                                $b = $det->bien;
                                            @endphp
                                            <tr class="hover:bg-gray-50/80 transition">
                                                <td class="px-3.5 py-2.5 text-center font-mono font-medium text-gray-500">
                                                    {{ $idx + 1 }}
                                                </td>
                                                <td class="px-3.5 py-2.5 font-mono font-bold text-brand-navy">
                                                    {{ $b?->etiqueta ?? 'Sin etiqueta' }}
                                                </td>
                                                <td class="px-3.5 py-2.5">
                                                    <div class="font-bold text-gray-900">{{ $b?->nombre ?? 'N/A' }}</div>
                                                    @if ($det->tipo === 'dispositivo' && $b && !empty($b->n_serie))
                                                        <div class="text-[11px] text-gray-500 font-mono">S/N: {{ $b->n_serie }}</div>
                                                    @endif
                                                    @if ($det->tipo === 'dispositivo' && $b && !empty($b->especificaciones_texto))
                                                        <div class="text-[11px] text-slate-600 mt-1 flex items-start gap-1 font-sans">
                                                            <i class="fas fa-microchip text-[10px] text-slate-400 mt-0.5 shrink-0" aria-hidden="true"></i>
                                                            <span>{{ $b->especificaciones_texto }}</span>
                                                        </div>
                                                    @endif
                                                </td>
                                                <td class="px-3.5 py-2.5 whitespace-nowrap">
                                                    @if ($det->tipo === 'dispositivo')
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                                            <i class="fas fa-laptop text-[9px]"></i> Dispositivo
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                                            <i class="fas fa-chair text-[9px]"></i> Mobiliario
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="px-3.5 py-2.5 text-center whitespace-nowrap">
                                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-800">
                                                        {{ $det->estado_devuelto }}
                                                    </span>
                                                    @if (! empty($det->estado_anterior))
                                                        <div class="text-[10px] text-gray-400 mt-0.5">
                                                            Previo: {{ $det->estado_anterior }}
                                                        </div>
                                                    @endif
                                                </td>
                                                <td class="px-3.5 py-2.5 text-center">
                                                    @if ($det->destino === 'baja')
                                                        <div>
                                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                                <i class="fas fa-arrow-circle-down text-[9px]"></i> Archivo de Bajas
                                                            </span>
                                                            <div class="text-[10px] text-rose-800 font-medium mt-0.5">Desincorporado por daño</div>
                                                        </div>
                                                    @elseif ($det->destino === 'taller')
                                                        <div>
                                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                                                <i class="fas fa-tools text-[9px]"></i> Taller / Mantenimiento
                                                            </span>
                                                            <div class="text-[10px] text-purple-800 font-medium mt-0.5">Remitido a revisión técnica</div>
                                                        </div>
                                                    @else
                                                        <div>
                                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                                <i class="fas fa-warehouse text-[9px]"></i> Bodega Central
                                                            </span>
                                                            <div class="text-[10px] text-emerald-800 font-medium mt-0.5">Disponible para reasignar</div>
                                                        </div>
                                                    @endif
                                                </td>
                                                <td class="px-3.5 py-2.5 text-gray-600 max-w-xs text-[11px]">
                                                    {{ $det->observaciones ?: 'Sin observaciones particulares' }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @elseif ($item)
                        {{-- Fallback unitario histórico --}}
                        <div class="border border-gray-200 rounded-xl overflow-hidden">
                            <div class="bg-gray-50 px-4 py-3 border-b border-gray-200 flex flex-wrap justify-between items-center gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-sm font-bold text-brand-navy">{{ $item->etiqueta ?? 'Sin Placa' }}</span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider {{ $asignacion->tipo === 'dispositivo' ? 'bg-sky-100 text-sky-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ ucfirst($asignacion->tipo) }}
                                    </span>
                                </div>
                                <span class="text-xs text-gray-500">{{ $item->tipo ?? 'General' }}</span>
                            </div>
                            <div class="p-4 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 text-xs">
                                <div>
                                    <span class="text-gray-500 block">Nombre / Descripción:</span>
                                    <span class="font-semibold text-gray-900">{{ $item->nombre }}</span>
                                </div>
                                @if ($asignacion->tipo === 'dispositivo')
                                    <div>
                                        <span class="text-gray-500 block">Marca / Modelo:</span>
                                        <span class="font-semibold text-gray-900">{{ $item->marca ?? '---' }} {{ $item->modelo ?? '' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-500 block">Número de Serie:</span>
                                        <span class="font-mono font-semibold text-gray-900">{{ $item->n_serie ?? 'Sin serie registrada' }}</span>
                                    </div>
                                @else
                                    <div>
                                        <span class="text-gray-500 block">Material:</span>
                                        <span class="font-semibold text-gray-900">{{ $item->material ?? '---' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-500 block">Color:</span>
                                        <span class="font-semibold text-gray-900">{{ $item->color ?? '---' }}</span>
                                    </div>
                                @endif
                                <div>
                                    <span class="text-gray-500 block">Estado Físico en Devolución:</span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold mt-0.5 ring-1 ring-inset {{ \App\Models\Dispositivo::ESTADOS_CLASES[$devolucion->estado_devuelto] ?? 'bg-gray-100 text-gray-700' }}">
                                        {{ $devolucion->estado_devuelto ?? $item->estado }}
                                    </span>
                                </div>
                                <div>
                                    <span class="text-gray-500 block">Destino Tras Devolución:</span>
                                    @if ($devolucion->tieneBaja() || $devolucion->estado_devuelto === 'Dañado / Defectuoso')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 mt-0.5">
                                            <i class="fas fa-arrow-circle-down text-[9px]"></i> Archivo de Bajas
                                        </span>
                                    @elseif ($devolucion->tieneIngresoTaller() || $devolucion->estado_devuelto === 'En reparación / En revisión')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200 mt-0.5">
                                            <i class="fas fa-tools text-[9px]"></i> Taller Técnico
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 mt-0.5">
                                            <i class="fas fa-warehouse text-[9px]"></i> Bodega Central
                                        </span>
                                    @endif
                                </div>
                                <div>
                                    <span class="text-gray-500 block">Ubicación de Resguardo:</span>
                                    <span class="font-semibold text-gray-900">{{ $item->ubicacion ?? 'Bodega / Inventario Central' }}</span>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="p-4 bg-amber-50 rounded-xl border border-amber-200 text-amber-800 text-xs">
                            El bien asociado a esta devolución ya no se encuentra en el catálogo activo (ha sido eliminado o reclasificado).
                        </div>
                    @endif

                    {{-- 1. Intervenciones Técnicas Registradas DURANTE LA CUSTODIA (solo previas a la devolución) --}}
                    @if ((($asignacion->cambiosHardwareVigentes && $asignacion->cambiosHardwareVigentes->isNotEmpty()) || $mantenimientosCustodia->isNotEmpty()))
                        <div class="mt-4 p-4 rounded-xl border border-amber-200 bg-amber-50/60 space-y-3">
                            <div class="flex items-center gap-2 text-xs font-bold text-amber-900 uppercase tracking-wider">
                                <i class="fas fa-history text-amber-700" aria-hidden="true"></i>
                                <span>Intervenciones Técnicas Registradas Durante la Custodia</span>
                            </div>
                            <p class="text-xs text-amber-800">
                                Durante el período en que el custodio mantuvo este equipo asignado, se registraron las siguientes intervenciones técnicas autorizadas:
                            </p>
                            <ul class="divide-y divide-amber-200/60 bg-white rounded-lg border border-amber-200/60 overflow-hidden text-xs">
                                @foreach ($asignacion->cambiosHardwareVigentes ?? [] as $cambio)
                                    <li class="p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                        <div>
                                            @php
                                                $esCorreccion = $cambio->esCorreccion();
                                            @endphp
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono {{ $esCorreccion ? 'bg-blue-50 text-blue-800 border border-blue-200' : 'bg-purple-50 text-purple-800 border border-purple-200' }}">
                                                {{ $esCorreccion ? '📝 Corrección' : '⚡ Cambio de Hardware' }} #{{ $cambio->numero_secuencial ?? $cambio->id }}
                                            </span>
                                            <span class="text-gray-500 text-xs ml-1">({{ $cambio->created_at->format('d/m/Y') }}):</span>
                                            @php
                                                $cambiosStr = collect($cambio->cambios ?? [])
                                                    ->map(fn($c) => ($c['etiqueta'] ?? $c['campo']) . ': ' . ($c['antes'] ?? 'N/A') . ' → ' . ($c['despues'] ?? 'N/A'))
                                                    ->implode(' · ');
                                            @endphp
                                            <span class="text-gray-800 font-medium ml-1">{{ $cambiosStr }}</span>
                                            @if ($cambio->motivo)
                                                <span class="block text-gray-500 italic text-[11px] mt-0.5">Motivo: {{ $cambio->motivo }}</span>
                                            @endif
                                        </div>
                                        @if (! $esCorreccion)
                                            <a href="{{ route('dispositivos.cambios-hardware.pdf', $cambio->id) }}" target="_blank"
                                                class="inline-flex items-center gap-1 text-[11px] font-semibold text-brand-navy hover:text-brand-gold transition shrink-0">
                                                <i class="fas fa-file-pdf text-brand-gold-600"></i> Ver Constancia
                                            </a>
                                        @endif
                                    </li>
                                @endforeach
                                @foreach ($mantenimientosCustodia as $mCustodia)
                                    <li class="p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                        <div>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200 font-mono">🛠️ Mantenimiento #{{ $mCustodia->numero_secuencial }}</span>
                                            @if ($mCustodia->estado === 'cancelado')
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-gray-100 text-gray-600 border border-gray-300 ml-1">Cancelado</span>
                                            @endif
                                            <span class="text-gray-500 text-xs ml-1">({{ $mCustodia->fecha_inicio?->format('d/m/Y') }}):</span>
                                            <span class="text-gray-800 font-medium ml-1">{{ $mCustodia->tipo }} - Falla: {{ $mCustodia->motivo_falla }}</span>
                                            @if ($mCustodia->solucion_aplicada)
                                                <span class="block text-gray-600 text-[11px] mt-0.5"><strong>Solución:</strong> {{ $mCustodia->solucion_aplicada }}</span>
                                            @endif
                                            @if ($mCustodia->taller_proveedor)
                                                <span class="block text-gray-400 text-[10px] mt-0.5">Taller: {{ $mCustodia->taller_proveedor }}</span>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- 2. Trámite Técnico DERIVADO DE LA DEVOLUCIÓN (Ingreso a Taller tras recepción) --}}
                    @if (isset($mantenimientosDevolucion) && $mantenimientosDevolucion->isNotEmpty())
                        <div class="mt-4 p-4 rounded-xl border border-purple-200 bg-purple-50/60 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div class="flex items-center gap-2 text-xs font-bold text-purple-900 uppercase tracking-wider">
                                    <i class="fas fa-tools text-purple-600" aria-hidden="true"></i>
                                    <span>Trámite Técnico Derivado de la Devolución (Ingreso a Taller)</span>
                                </div>
                                @if ($devolucion->trashed())
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-700 border border-gray-300">
                                        <i class="fas fa-ban text-gray-500 text-[9px]"></i> Cancelado por anulación de acta
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-purple-800">
                                Este trámite técnico <strong>no ocurrió durante la custodia previa</strong> del colaborador; fue generado directamente por el destino a taller asignado al recepcionar la devolución:
                            </p>
                            <ul class="divide-y divide-purple-200/60 bg-white rounded-lg border border-purple-200/60 overflow-hidden text-xs">
                                @foreach ($mantenimientosDevolucion as $mDev)
                                    @php
                                        $bienM = $mDev->dispositivo ?? $mDev->mobiliario;
                                    @endphp
                                    <li class="p-3.5 space-y-2">
                                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-300 font-mono">
                                                    🛠️ Ingreso a Taller #{{ $mDev->numero_secuencial ?? $mDev->id }}
                                                </span>
                                                @if ($bienM)
                                                    <span class="font-mono text-[10px] font-bold text-brand-navy bg-gray-100 px-1.5 py-0.5 rounded border border-gray-200">
                                                        {{ $bienM->etiqueta }}
                                                    </span>
                                                    <span class="font-semibold text-gray-900 text-xs">
                                                        {{ $bienM->nombre }}
                                                    </span>
                                                @endif
                                            </div>
                                            <div>
                                                @if ($mDev->estado === 'cancelado')
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                                        Cancelado por anulación
                                                    </span>
                                                @elseif ($mDev->estado === 'completado')
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                        Finalizado / Reparado
                                                    </span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                                        En Proceso en Taller
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="text-xs text-gray-700">
                                            <strong>Motivo de ingreso a taller:</strong> {{ $mDev->motivo_falla }}
                                        </div>
                                        @if ($mDev->solucion_aplicada)
                                            <div class="text-[11px] text-gray-600 bg-gray-50/80 p-2 rounded border border-gray-200">
                                                <strong>Resolución técnica:</strong> {{ $mDev->solucion_aplicada }}
                                            </div>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                {{-- Datos del Acta y Recepción --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 rounded-xl border border-gray-200 bg-white">
                        <p class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Datos de Recepción</p>
                        <div class="space-y-1.5 text-xs text-gray-700">
                            <div><strong>Fecha de Devolución:</strong> {{ $devolucion->fecha_devolucion ? $devolucion->fecha_devolucion->format('d/m/Y') : 'N/A' }}</div>
                            <div><strong>Recibido por:</strong> {{ $devolucion->recibido_por }}</div>
                            <div><strong>Acta de Asignación Origen:</strong> #{{ $asignacion->id }} ({{ $asignacion->fecha_entrega ? $asignacion->fecha_entrega->format('d/m/Y') : 'S/F' }})</div>
                        </div>
                    </div>

                    <div class="p-4 rounded-xl border border-gray-200 bg-white">
                        <p class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Observaciones Registradas</p>
                        <p class="text-xs text-gray-600 italic">
                            @if (!empty($devolucion->observaciones_pdf))
                                {{ $devolucion->observaciones_pdf }}
                            @elseif ($devolucion->estado_devuelto === 'Dañado / Defectuoso')
                                El bien se recibe formalmente con averías físicas o fallas no reparables, procediendo a su desincorporación y pase al archivo de bajas.
                            @elseif ($devolucion->estado_devuelto === 'En reparación / En revisión')
                                El bien se recibe formalmente para su respectiva inspección y revisión técnica en taller.
                            @else
                                Sin observaciones adicionales registradas al momento de la entrega.
                            @endif
                        </p>
                    </div>

                    @if (!empty($devolucion->notas_reactivacion))
                        <div class="p-4 rounded-xl border border-blue-200 bg-blue-50/70 text-xs text-blue-900 shadow-xs">
                            <p class="font-bold flex items-center gap-1.5 mb-1.5 text-blue-950">
                                <i class="fas fa-history text-blue-600"></i> Historial de Reactivación del Acta
                            </p>
                            <div class="space-y-1.5 mt-2">
                                @foreach ($devolucion->notas_reactivacion as $nota)
                                    <div class="font-mono text-xs text-blue-800 bg-white/80 p-2.5 rounded-lg border border-blue-200/60 shadow-xs flex items-center gap-2">
                                        <i class="fas fa-info-circle text-blue-500 text-xs shrink-0"></i>
                                        <span>{{ $nota }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Cláusula de Finiquito --}}
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 leading-relaxed text-left sm:text-justify">
                    <p class="font-bold text-brand-navy mb-1">Constancia de Recepción y Finiquito:</p>
                    Por medio de la presente acta se hace constar que el custodio ha entregado formalmente a la <strong>Cámara de Comercio e Industrias del Sur (CCISUR)</strong> el bien antes descrito, quedando plenamente liberado de la custodia material y responsabilidad directa sobre el mismo a partir de la fecha suscrita.
                </div>
            </div>
        </div>
    </div>

    @if ($devolucion->trashed())
        <form id="form-reactivar-devolucion" action="{{ route('devoluciones.restore', $devolucion->id) }}" method="POST" style="display: none;">
            @csrf
            <input type="hidden" name="password" id="input-password-reactivar-dev">
        </form>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const btn = document.getElementById('btn-reactivar-devolucion');
                if (btn) {
                    btn.addEventListener('click', () => {
                        const esSuperAdmin = btn.getAttribute('data-es-superadmin') === '1';
                        const plazoAdminVencido = btn.getAttribute('data-plazo-admin-vencido') === '1';

                        let avisoEspecial = '';
                        if (esSuperAdmin && plazoAdminVencido) {
                            avisoEspecial = `
                                <div class="bg-amber-50 border border-amber-200 text-amber-800 text-xs rounded-lg p-2.5 mb-3 text-left flex items-start gap-2">
                                    <i class="fas fa-shield-alt text-amber-600 mt-0.5"></i>
                                    <span><strong>Autorización de Superadministrador:</strong> Esta devolución superó el plazo regular de 1 día hábil para Administradores. Como Superadministrador, usted cuenta con hasta 3 días hábiles para autorizar la reactivación con su contraseña.</span>
                                </div>
                            `;
                        }

                        Swal.fire({
                            title: '¿Reactivar esta Devolución?',
                            html: `
                                ${avisoEspecial}
                                <p class="text-sm text-gray-600 mb-3">
                                    Al reactivar el acta, la devolución volverá a ser válida y el bien actualizará su estado en el inventario.
                                </p>
                                <div class="text-left mt-3">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                                        Ingrese su contraseña de usuario para autorizar <span class="text-red-500">*</span>:
                                    </label>
                                    <input type="password" id="swal-password-reactivar-dev" class="w-full text-xs p-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-brand-gold focus:border-brand-navy" placeholder="Su contraseña actual de sesión...">
                                </div>
                            `,
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonText: 'Sí, Reactivar Devolución',
                            cancelButtonText: 'Cancelar',
                            confirmButtonColor: '#002855',
                            cancelButtonColor: '#6B7280',
                            focusConfirm: false,
                            preConfirm: () => {
                                const password = document.getElementById('swal-password-reactivar-dev')?.value;
                                if (!password) {
                                    Swal.showValidationMessage('Debe ingresar su contraseña para autorizar la reactivación.');
                                    return false;
                                }
                                return password;
                            },
                            customClass: {
                                popup: 'rounded-xl text-left',
                                confirmButton: 'rounded-lg text-xs font-semibold px-4 py-2',
                                cancelButton: 'rounded-lg text-xs font-semibold px-4 py-2'
                            }
                        }).then((result) => {
                            if (result.isConfirmed && result.value) {
                                document.getElementById('input-password-reactivar-dev').value = result.value;
                                document.getElementById('form-reactivar-devolucion').submit();
                            }
                        });
                    });
                }
            });
        </script>
    @endif
</x-app-layout>
