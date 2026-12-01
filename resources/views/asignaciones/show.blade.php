<x-app-layout>
    <div class="py-6 space-y-6 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        @php
            $correlativoOficial = 'ACT-INV-' . ($asignacion->fecha_entrega?->format('Y') ?? date('Y')) . '-' . str_pad((string) $asignacion->id, 4, '0', STR_PAD_LEFT);
        @endphp

        {{-- Navegación superior y acción principal --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs text-gray-500 mb-1" aria-label="Breadcrumb">
                    <a href="{{ route('dashboard') }}" class="hover:text-brand-navy">Inicio</a>
                    <span>/</span>
                    <a href="{{ route('asignaciones.index') }}" class="hover:text-brand-navy">Asignaciones</a>
                    <span>/</span>
                    <span class="text-brand-navy font-semibold">{{ $correlativoOficial }}</span>
                </nav>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-brand-navy tracking-tight">Acta de Entrega de Bienes</h1>
                    @if ($asignacion->trashed())
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20">
                            <i class="fas fa-ban text-xs text-rose-500" aria-hidden="true"></i>
                            Asignación Anulada
                        </span>
                    @elseif ($asignacion->totalEnCustodia() === 0)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                            <i class="fas fa-check text-xs text-gray-500" aria-hidden="true"></i>
                            Devuelto (Concluido)
                        </span>
                    @elseif ($asignacion->totalDevueltos() > 0)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/20">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            Parcialmente Devuelto ({{ $asignacion->totalEnCustodia() }} en custodia / {{ $asignacion->totalDevueltos() }} devuelto{{ $asignacion->totalDevueltos() > 1 ? 's' : '' }})
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            Asignación Activa ({{ $asignacion->totalEnCustodia() }} {{ $asignacion->totalEnCustodia() === 1 ? 'bien' : 'bienes' }})
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2">
                {{-- Único botón de descarga/impresión oficial --}}
                <a href="{{ route('asignaciones.pdf', $asignacion->id) }}"
                    target="_blank"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-brand-navy hover:bg-brand-navy-800 text-white rounded-lg text-xs font-semibold shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-gold transition">
                    <i class="fas fa-file-pdf text-brand-gold text-xs" aria-hidden="true"></i>
                    Descargar Acta PDF
                </a>
                @if (! $asignacion->trashed() && $asignacion->totalEnCustodia() > 0)
                    @can('admin')
                        <a href="{{ route('devoluciones.create', ['asignacion_id' => $asignacion->id, 'from' => 'asignaciones_show']) }}"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold shadow-sm transition">
                            <i class="fas fa-undo text-xs" aria-hidden="true"></i>
                            Devolver Bienes ({{ $asignacion->totalEnCustodia() }})
                        </a>
                    @endcan
                @endif

                @php
                    $volverUrl = \App\Support\SmartBack::url($asignacion->trashed() ? route('asignaciones.bajas') : route('asignaciones.index'));
                    $volverLabel = \App\Support\SmartBack::label($volverUrl, 'Volver');
                @endphp
                <a href="{{ $volverUrl }}"
                    class="inline-flex items-center justify-center gap-1.5 px-3 py-2 border border-slate-300 rounded-lg text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 transition">
                    <i class="fas fa-arrow-left text-[10px]" aria-hidden="true"></i>
                    <span>{{ $volverLabel }}</span>
                </a>
            </div>
        </div>

        @if ($asignacion->trashed())
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 sm:p-5 text-rose-900 shadow-sm">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <div class="p-2 rounded-lg bg-rose-100 text-rose-600 shrink-0">
                            <i class="fas fa-ban text-base"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-rose-950">Acta de Asignación Anulada (Dada de Baja)</h3>
                            <p class="text-xs text-rose-800 mt-0.5">
                                Anulada el <strong>{{ $asignacion->deleted_at->format('d/m/Y h:i A') }}</strong> por <strong>{{ $asignacion->anuladoPor?->name ?? 'Administración' }}</strong>.
                            </p>
                            @if ($asignacion->motivo_anulacion)
                                <p class="text-xs text-rose-900 mt-1.5 bg-rose-100/70 p-2 rounded-md font-medium">
                                    <strong>Motivo:</strong> {{ $asignacion->motivo_anulacion }}
                                </p>
                            @endif
                        </div>
                    </div>
                    @can('admin')
                        @php
                            $motivoNoReactivable = $asignacion->motivoNoReactivable(auth()->user());
                        @endphp
                        @if ($motivoNoReactivable)
                            <span class="shrink-0 inline-flex items-center gap-1.5 px-3 py-2 bg-rose-100/90 text-rose-800 text-xs font-semibold rounded-lg border border-rose-300 cursor-not-allowed select-none max-w-sm text-center"
                                title="{{ $motivoNoReactivable }}">
                                <i class="fas fa-lock text-xs"></i>
                                <span>{{ $motivoNoReactivable }}</span>
                            </span>
                        @else
                            <button type="button" id="btn-reactivar-asignacion"
                                data-es-superadmin="{{ auth()->user()?->esSuperAdmin() ? '1' : '0' }}"
                                data-plazo-admin-vencido="{{ $asignacion->plazoReactivacionAdminExpirado() ? '1' : '0' }}"
                                class="shrink-0 px-3 py-2 bg-rose-700 hover:bg-rose-800 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                                <i class="fas fa-redo-alt mr-1"></i> Reactivar Asignación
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
                        <h2 class="text-xl sm:text-2xl font-bold mt-1 text-white">Acta Formal de Asignación y Entrega</h2>
                        <p class="text-xs text-gray-300 mt-0.5">Sistema Integrado de Control de Inventario (INVEC)</p>
                    </div>
                    <div class="bg-brand-navy-800/80 px-4 py-2.5 rounded-xl border border-brand-gold/30 text-left sm:text-right shrink-0">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-brand-gold">Correlativo Oficial de Acta</p>
                        <p class="font-mono text-base sm:text-lg font-extrabold text-white tracking-wide mt-0.5">
                            {{ $correlativoOficial }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="p-6 sm:p-8 space-y-6">
                {{-- Ficha del Destinatario --}}
                <div class="p-4 rounded-xl border border-gray-200 bg-gray-50/50">
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">Custodia / Responsable</p>
                    @if ($asignacion->es_area_comun)
                        <div class="flex items-center gap-3.5">
                            <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center text-xl shrink-0">
                                <i class="fas fa-building" aria-hidden="true"></i>
                            </div>
                            <div>
                                <span class="px-2.5 py-0.5 rounded text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                    Asignación a Espacio / Área Común
                                </span>
                                <h3 class="text-base font-bold text-brand-navy mt-1">{{ $asignacion->area }}</h3>
                                <p class="text-xs text-gray-500">Uso común institucional de CCISur (sin empleado exclusivo).</p>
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
                                    <strong>Identidad / DNI:</strong> {{ $asignacion->empleado->identidad_formateada ?? $asignacion->empleado->identidad ?? 'No registrada' }} &bull;
                                    <strong>Área / Gerencia:</strong> {{ $asignacion->area }}
                                </p>
                            </div>
                        </div>
                    @else
                        <p class="text-sm text-gray-400 italic">Sin colaborador asociado</p>
                    @endif
                </div>

                {{-- Ficha de los Bienes Asignados (Soporte Múltiple y Unitario) --}}
                <div class="p-4 rounded-xl border border-gray-200 bg-gray-50/50 space-y-3">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-bold uppercase tracking-wider text-gray-500">
                            Bienes Entregados en esta Acta ({{ $asignacion->detalles->count() > 0 ? $asignacion->detalles->count() : 1 }})
                        </p>
                        <span class="text-xs text-gray-500 font-medium">
                            <span class="font-bold text-emerald-700">{{ $asignacion->totalEnCustodia() }}</span> en custodia &bull;
                            <span class="font-bold text-gray-600">{{ $asignacion->totalDevueltos() }}</span> devuelto(s)
                        </span>
                    </div>

                    @if ($asignacion->detalles->isNotEmpty())
                        <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
                            <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                                <thead class="bg-gray-50 text-gray-600 font-bold uppercase tracking-wider text-[11px]">
                                    <tr>
                                        <th class="px-3.5 py-2.5 w-10 text-center">#</th>
                                        <th class="px-3.5 py-2.5">Código / Etiqueta</th>
                                        <th class="px-3.5 py-2.5">Bien / Descripción</th>
                                        <th class="px-3.5 py-2.5">Tipo</th>
                                        <th class="px-3.5 py-2.5">Serie / Modelo</th>
                                        <th class="px-3.5 py-2.5 text-center">Estado Entregado</th>
                                        <th class="px-3.5 py-2.5 text-center">Custodia Actual</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @foreach ($asignacion->detalles as $idx => $det)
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
                                                <div class="text-[11px] text-gray-400">Sede {{ $b?->ubicacion ?? 'Choluteca' }}</div>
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
                                            <td class="px-3.5 py-2.5">
                                                @if ($det->tipo === 'dispositivo' && $b)
                                                    <div class="font-mono text-[11px] text-gray-700">{{ $b->n_serie ? 'S/N: '.$b->n_serie : 'Sin S/N' }}</div>
                                                    <div class="text-[11px] text-gray-500">{{ $b->marca ?? '' }} {{ $b->modelo ? '/ '.$b->modelo : '' }}</div>
                                                @else
                                                    <span class="text-gray-400">---</span>
                                                @endif
                                            </td>
                                            <td class="px-3.5 py-2.5 text-center">
                                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-700">
                                                    {{ $det->estado_entregado }}
                                                </span>
                                            </td>
                                            <td class="px-3.5 py-2.5 text-center whitespace-nowrap">
                                                @if ($det->estado_custodia === 'en_custodia')
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                                        En Custodia Activa
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-700 border border-gray-300">
                                                        <i class="fas fa-check text-[9px]"></i>
                                                        Devuelto
                                                    </span>
                                                    @if ($det->devolucionDetalle?->devolucion_id)
                                                        <a href="{{ route('devoluciones.show', $det->devolucionDetalle->devolucion_id) }}"
                                                            class="block text-[10px] font-semibold text-brand-navy hover:underline mt-0.5">
                                                            Acta #{{ $det->devolucionDetalle->devolucion_id }}
                                                        </a>
                                                    @endif
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        {{-- Fallback unitario histórico --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <p class="text-xs text-gray-500">Descripción / Nombre del Bien</p>
                                <p class="text-sm font-bold text-gray-900 mt-0.5">{{ $item->nombre ?? 'N/A' }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Etiqueta de Inventario CCISur</p>
                                <p class="font-mono text-sm font-bold text-brand-navy mt-0.5">{{ $item->etiqueta ?? 'Sin etiqueta' }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Tipo de Bien</p>
                                <p class="text-xs font-semibold text-gray-800 capitalize mt-0.5">
                                    <i class="{{ $asignacion->tipo === 'dispositivo' ? 'fas fa-laptop text-blue-600' : 'fas fa-chair text-amber-600' }} mr-1" aria-hidden="true"></i>
                                    {{ $asignacion->tipo }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Estado Físico Registrado</p>
                                <p class="text-xs font-semibold text-gray-800 mt-0.5">{{ $item->estado ?? 'No disponible' }}</p>
                            </div>
                            @if ($asignacion->tipo === 'dispositivo' && $item && !empty($item->especificaciones_texto))
                                <div class="sm:col-span-2 pt-2 border-t border-gray-100">
                                    <p class="text-xs text-gray-500">Especificaciones Técnicas</p>
                                    <p class="text-xs font-semibold text-slate-700 mt-0.5 flex items-start gap-1">
                                        <i class="fas fa-microchip text-[10px] text-slate-400 mt-0.5 shrink-0" aria-hidden="true"></i>
                                        <span>{{ $item->especificaciones_texto }}</span>
                                    </p>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Devoluciones Formales Asociadas a esta Asignación --}}
                @if ($asignacion->devoluciones->isNotEmpty())
                    <div class="p-4 rounded-xl border border-gray-200 bg-gray-50/50 space-y-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-gray-500">
                            Actas de Devolución Asociadas ({{ $asignacion->devoluciones->count() }})
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            @foreach ($asignacion->devoluciones as $dev)
                                <div class="p-3 bg-white rounded-lg border border-gray-200 shadow-2xs flex items-center justify-between">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="font-mono text-xs font-bold text-brand-navy">DEV-INV-{{ $dev->fecha_devolucion?->format('Y') }}-{{ str_pad($dev->id, 4, '0', STR_PAD_LEFT) }}</span>
                                            <span class="text-[10px] px-2 py-0.5 rounded-full font-semibold bg-gray-100 text-gray-700">
                                                {{ $dev->totalBienesDevueltos() }} bien(es)
                                            </span>
                                        </div>
                                        <p class="text-[11px] text-gray-500 mt-0.5">
                                            Fecha: <strong>{{ $dev->fecha_devolucion?->format('d/m/Y') }}</strong> &bull; Recibió: {{ $dev->recibido_por }}
                                        </p>
                                    </div>
                                    <a href="{{ route('devoluciones.show', $dev->id) }}"
                                        class="px-2.5 py-1 text-xs font-semibold text-brand-navy bg-brand-navy-50 hover:bg-brand-navy hover:text-white rounded-lg border border-brand-navy/20 transition">
                                        Ver Acta &rarr;
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Datos de Entrega y Trazabilidad --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 border-t border-gray-100 pt-4">
                    <div>
                        <p class="text-xs text-gray-500">Fecha de Entrega</p>
                        <p class="text-xs font-bold text-gray-900 mt-0.5">
                            <i class="far fa-calendar-alt text-brand-gold-700 mr-1" aria-hidden="true"></i>
                            {{ $asignacion->fecha_entrega?->format('d/m/Y') ?? '---' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Entregado por</p>
                        <p class="text-xs font-bold text-gray-900 mt-0.5">
                            <i class="far fa-user text-brand-gold-700 mr-1" aria-hidden="true"></i>
                            {{ $asignacion->entregado_por }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Identificador UUID</p>
                        <p class="font-mono text-[10px] text-gray-400 mt-0.5 truncate" title="{{ $asignacion->uuid }}">
                            {{ $asignacion->uuid }}
                        </p>
                    </div>
                </div>

                {{-- Observaciones --}}
                <div class="border-t border-gray-100 pt-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-1">Observaciones</p>
                    <p class="text-xs text-gray-700 leading-relaxed bg-gray-50 p-3 rounded-lg border border-gray-200">
                        {{ $asignacion->observaciones_pdf ?: 'Sin observaciones particulares asentadas al momento de la entrega.' }}
                    </p>
                </div>

                @if (!empty($asignacion->notas_reactivacion))
                    <div class="border-t border-gray-100 pt-4">
                        <div class="rounded-xl border border-blue-200 bg-blue-50/70 p-4 text-xs text-blue-900 shadow-xs">
                            <p class="font-bold flex items-center gap-1.5 mb-1.5 text-blue-950">
                                <i class="fas fa-history text-blue-600"></i> Historial de Reactivación del Acta
                            </p>
                            <div class="space-y-1.5 mt-2">
                                @foreach ($asignacion->notas_reactivacion as $nota)
                                    <div class="font-mono text-xs text-blue-800 bg-white/80 p-2.5 rounded-lg border border-blue-200/60 shadow-xs flex items-center gap-2">
                                        <i class="fas fa-info-circle text-blue-500 text-xs shrink-0"></i>
                                        <span>{{ $nota }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Pie de página con retorno limpio --}}
            <div class="bg-gray-50 px-6 py-4 border-t border-gray-200 flex justify-between items-center">
                <a href="{{ route('asignaciones.index') }}" class="text-xs font-semibold text-gray-600 hover:text-brand-navy transition inline-flex items-center gap-1.5">
                    <i class="fas fa-arrow-left text-xs" aria-hidden="true"></i> Volver a Asignaciones
                </a>
            </div>
        </div>
    </div>

    @if ($asignacion->trashed())
        <form id="form-reactivar-asignacion" action="{{ route('asignaciones.restore', $asignacion->id) }}" method="POST" style="display: none;">
            @csrf
            <input type="hidden" name="password" id="input-password-reactivar">
        </form>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const btn = document.getElementById('btn-reactivar-asignacion');
                if (btn) {
                    btn.addEventListener('click', () => {
                        const esSuperAdmin = btn.getAttribute('data-es-superadmin') === '1';
                        const plazoAdminVencido = btn.getAttribute('data-plazo-admin-vencido') === '1';

                        let avisoEspecial = '';
                        if (esSuperAdmin && plazoAdminVencido) {
                            avisoEspecial = `
                                <div class="bg-amber-50 border border-amber-200 text-amber-800 text-xs rounded-lg p-2.5 mb-3 text-left flex items-start gap-2">
                                    <i class="fas fa-shield-alt text-amber-600 mt-0.5"></i>
                                    <span><strong>Autorización de Superadministrador:</strong> Esta asignación superó el plazo regular de 1 día hábil para Administradores. Como Superadministrador, usted cuenta con hasta 3 días hábiles para autorizar la reactivación con su contraseña.</span>
                                </div>
                            `;
                        }

                        Swal.fire({
                            title: '¿Reactivar esta Asignación?',
                            html: `
                                ${avisoEspecial}
                                <p class="text-sm text-gray-600 mb-3">
                                    Al reactivar el acta, el bien volverá a quedar asignado a su custodio anterior en el inventario activo.
                                </p>
                                <div class="text-left mt-3">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                                        Ingrese su contraseña de usuario para autorizar <span class="text-red-500">*</span>:
                                    </label>
                                    <input type="password" id="swal-password-reactivar-asig" class="w-full text-xs p-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-brand-gold focus:border-brand-navy" placeholder="Su contraseña actual de sesión...">
                                </div>
                            `,
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonText: 'Sí, Reactivar Asignación',
                            cancelButtonText: 'Cancelar',
                            confirmButtonColor: '#002855',
                            cancelButtonColor: '#6B7280',
                            focusConfirm: false,
                            preConfirm: () => {
                                const password = document.getElementById('swal-password-reactivar-asig')?.value;
                                if (!password) {
                                    Swal.showValidationMessage('Debe ingresar su contraseña para autorizar la reactivación.');
                                    return false;
                                }
                                return password;
                            }
                        }).then((result) => {
                            if (result.isConfirmed && result.value) {
                                document.getElementById('input-password-reactivar').value = result.value;
                                document.getElementById('form-reactivar-asignacion').submit();
                            }
                        });
                    });
                }
            });
        </script>
    @endif
</x-app-layout>
