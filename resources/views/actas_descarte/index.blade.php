@once
    <script>
        window.invecActasDescarteIndex = function (cfg) {
            return {
                modalDetalleAbierto: false,
                modalFirmaAbierto: false,
                modalAnularAbierto: false,
                modalFirmantesAbierto: false,
                actaActual: null,
                firmaEsReemplazo: false,
                firmaActionUrl: '',
                firmaActaCodigo: '',
                firmaMotivoCambio: '',
                anularActionUrl: '',
                anularActaCodigo: '',
                anularMotivo: '',
                abrirDetalle(acta) {
                    this.actaActual = acta;
                    this.modalDetalleAbierto = true;
                },
                abrirModalFirma(acta) {
                    this.firmaActaCodigo = acta.codigo;
                    this.firmaActionUrl = acta.subir_firma_url;
                    this.firmaEsReemplazo = Boolean(acta.tiene_pdf_firmado);
                    this.firmaMotivoCambio = '';
                    const input = document.getElementById('acta_pdf_firmado_input');
                    if (input) input.value = '';
                    this.modalFirmaAbierto = true;
                },
                abrirModalAnular(acta) {
                    this.anularActaCodigo = acta.codigo;
                    this.anularActionUrl = acta.anular_url;
                    this.anularMotivo = '';
                    this.modalAnularAbierto = true;
                },
                validarPdf(event) {
                    const input = event.target;
                    const file = input.files && input.files[0] ? input.files[0] : null;
                    if (!file) return;

                    const maxBytes = 25 * 1024 * 1024;
                    const esPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
                    if (!esPdf) {
                        input.value = '';
                        if (typeof window.Swal !== 'undefined') {
                            window.Swal.fire({
                                icon: 'error',
                                title: 'Formato no permitido',
                                text: 'La copia firmada debe ser únicamente un archivo en formato PDF.',
                                confirmButtonText: 'Entendido',
                                confirmButtonColor: '#031940',
                            });
                        } else {
                            window.alert('El archivo debe ser únicamente en formato PDF.');
                        }
                        return;
                    }

                    if (file.size > maxBytes) {
                        const mb = (file.size / (1024 * 1024)).toFixed(1);
                        input.value = '';
                        if (typeof window.Swal !== 'undefined') {
                            window.Swal.fire({
                                icon: 'warning',
                                title: 'Archivo PDF demasiado pesado',
                                text: `El archivo seleccionado pesa ${mb} MB y supera el límite permitido de 25 MB.`,
                                confirmButtonText: 'Entendido',
                                confirmButtonColor: '#031940',
                            });
                        } else {
                            window.alert(`El archivo pesa ${mb} MB y supera el límite máximo de 25 MB.`);
                        }
                    }
                }
            };
        };
    </script>
@endonce

<x-app-layout>
    @php
        $usuarioActual = Auth::user();
        $totalPendientes = $pendientesDispositivos + $pendientesMobiliario;
    @endphp

    <div class="py-4 space-y-6"
        x-data="window.invecActasDescarteIndex({})"
        @keydown.escape.window="modalDetalleAbierto = false; modalFirmaAbierto = false; modalAnularAbierto = false; modalFirmantesAbierto = false">

        <!-- Encabezado -->
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-brand-navy">Actas de Descarte</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Emisión, respaldo escaneado firmado e historial de descargas definitivas de bienes dados de baja.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                @if ($totalPendientes > 0)
                    <div class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-amber-50 text-amber-900 border border-amber-200 text-xs font-semibold">
                        <i class="fas fa-clock text-amber-600" aria-hidden="true"></i>
                        <span>Pendientes de acta: <strong>{{ $totalPendientes }}</strong> ({{ $pendientesDispositivos }} eq. · {{ $pendientesMobiliario }} mob.)</span>
                    </div>
                @endif

                @can('admin')
                    <button type="button" @click="modalFirmantesAbierto = true"
                        class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-lg border border-gray-300 bg-white text-brand-navy text-xs sm:text-sm font-semibold shadow-sm hover:bg-gray-50 transition cursor-pointer">
                        <i class="fas fa-pen-nib text-brand-gold-600 text-xs" aria-hidden="true"></i>
                        <span>Configurar Firmantes</span>
                    </button>

                    <a href="{{ route('actas-descarte.create') }}"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-brand-gold text-brand-navy text-xs sm:text-sm font-semibold shadow-sm hover:bg-brand-gold-400 focus:outline-none focus:ring-2 focus:ring-brand-gold focus:ring-offset-2 transition">
                        <i class="fas fa-plus text-xs" aria-hidden="true"></i>
                        <span>Nueva Acta de Descarte</span>
                    </a>
                @endcan
            </div>
        </div>

        @if (session('acta_recien_creada_id'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-sm text-emerald-900">
                <div class="flex items-center gap-2">
                    <i class="fas fa-check-circle text-emerald-600" aria-hidden="true"></i>
                    <span>Tu Acta de Descarte ya está guardada y lista para imprimir.</span>
                </div>
                <a href="{{ route('actas-descarte.pdf', session('acta_recien_creada_id')) }}" target="_blank" rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-brand-navy text-white text-xs font-semibold hover:bg-brand-navy-700 transition">
                    <i class="fas fa-file-pdf text-xs" aria-hidden="true"></i>
                    <span>Abrir PDF generado</span>
                </a>
            </div>
        @endif

        <!-- Barra de filtros -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
            <form method="GET" action="{{ route('actas-descarte.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <div class="lg:col-span-4">
                    <label for="filtro_buscar" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                        Buscar
                    </label>
                    <input type="text" id="filtro_buscar" name="buscar" value="{{ request('buscar') }}"
                        placeholder="Código de acta, placa, serie, nombre o firmante..."
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                </div>

                <div class="lg:col-span-2">
                    <label for="filtro_tipo" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                        Contenido
                    </label>
                    <select id="filtro_tipo" name="tipo"
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                        <option value="">Todos</option>
                        <option value="dispositivos" @selected(request('tipo') === 'dispositivos')>Solo Equipos</option>
                        <option value="mobiliario" @selected(request('tipo') === 'mobiliario')>Solo Mobiliario</option>
                        <option value="mixto" @selected(request('tipo') === 'mixto')>Mixto</option>
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="filtro_firma" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                        Copia firmada
                    </label>
                    <select id="filtro_firma" name="firma"
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                        <option value="">Todas</option>
                        <option value="firmada" @selected(request('firma') === 'firmada')>✓ Firmada (PDF)</option>
                        <option value="pendiente" @selected(request('firma') === 'pendiente')>Pendiente de firma</option>
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="filtro_estado" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                        Estado
                    </label>
                    <select id="filtro_estado" name="estado"
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                        <option value="">Todos</option>
                        <option value="activa" @selected(request('estado') === 'activa')>Activas</option>
                        <option value="anulada" @selected(request('estado') === 'anulada')>Anuladas</option>
                    </select>
                </div>

                <div class="lg:col-span-2 flex items-center gap-2">
                    <button type="submit"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg bg-brand-navy text-white text-sm font-semibold hover:bg-brand-navy-700 transition cursor-pointer">
                        <i class="fas fa-search text-xs" aria-hidden="true"></i>
                        <span>Filtrar</span>
                    </button>
                    @if ($hayFiltros)
                        <a href="{{ route('actas-descarte.index') }}" title="Limpiar filtros"
                            class="inline-flex items-center justify-center px-3 py-2 rounded-lg border border-gray-300 text-gray-600 text-sm hover:bg-gray-50 transition">
                            <i class="fas fa-times text-xs" aria-hidden="true"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Resultados -->
        <div class="bg-white shadow-sm rounded-xl border border-gray-100 overflow-hidden">
            @if ($actas->total() > 0)
                <div class="px-5 py-3 border-b border-gray-100 bg-gray-50/60 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-600">
                    <p>
                        Mostrando <span class="font-semibold text-brand-navy">{{ $actas->firstItem() }}–{{ $actas->lastItem() }}</span>
                        de <span class="font-semibold text-brand-navy">{{ $actas->total() }}</span>
                        {{ $actas->total() === 1 ? 'acta registrada' : 'actas registradas' }}
                    </p>
                    @if ($hayFiltros)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-brand-gold-50 text-brand-navy font-medium">
                            <i class="fas fa-filter text-[10px]" aria-hidden="true"></i>
                            Filtros aplicados
                        </span>
                    @endif
                </div>
            @endif

            @if ($actas->isEmpty())
                <div class="px-6 py-12 text-center">
                    <i class="fas fa-file-signature text-3xl text-gray-300 mb-2" aria-hidden="true"></i>
                    <h3 class="mt-1 text-sm font-semibold text-brand-navy">
                        {{ $hayFiltros ? 'No se encontraron actas con esos criterios' : 'No hay actas de descarte registradas todavía' }}
                    </h3>
                    <p class="mt-1 text-xs text-gray-500">
                        {{ $hayFiltros ? 'Probá ajustando o limpiando los filtros.' : 'Podés generar un acta seleccionando bienes que estén en el Archivo de Bajas.' }}
                    </p>
                    <div class="mt-4">
                        @if ($hayFiltros)
                            <a href="{{ route('actas-descarte.index') }}"
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-300 bg-white text-brand-navy text-xs font-semibold hover:bg-gray-50 transition">
                                <i class="fas fa-undo" aria-hidden="true"></i>
                                Limpiar filtros
                            </a>
                        @else
                            @can('admin')
                                <a href="{{ route('actas-descarte.create') }}"
                                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-gold text-brand-navy text-xs font-semibold shadow-sm hover:bg-brand-gold-400 transition">
                                    <i class="fas fa-plus" aria-hidden="true"></i>
                                    Levantar Primera Acta
                                </a>
                            @endcan
                        @endif
                    </div>
                </div>
            @else
                <!-- Tabla Escritorio (md+) -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <caption class="sr-only">Listado de actas de descarte</caption>
                        <thead class="bg-brand-navy text-white">
                            <tr>
                                <th scope="col" class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider">Acta / Fecha</th>
                                <th scope="col" class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider">Bienes</th>
                                <th scope="col" class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider">Estado / Firma</th>
                                <th scope="col" class="hidden xl:table-cell px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider">Emitida por</th>
                                <th scope="col" class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100">
                            @foreach ($actas as $acta)
                                @php
                                    $bienesLista = [];
                                    foreach ($acta->detalles as $det) {
                                        if ($det->dispositivo) {
                                            $bienesLista[] = [
                                                'tipo' => 'Dispositivo',
                                                'etiqueta' => (string) ($det->dispositivo->etiqueta ?? 'S/E'),
                                                'nombre' => (string) $det->dispositivo->nombre,
                                                'detalle' => trim(($det->dispositivo->marca ?? '').' '.($det->dispositivo->modelo ?? '')),
                                                'serie' => (string) ($det->dispositivo->n_serie ?? 'Sin serie'),
                                                'observacion' => (string) ($det->observacion ?? ''),
                                                'url' => route('dispositivos.historial', ['dispositivo' => $det->dispositivo->id, 'return_to' => request()->fullUrl()]),
                                            ];
                                        } elseif ($det->mobiliario) {
                                            $bienesLista[] = [
                                                'tipo' => 'Mobiliario',
                                                'etiqueta' => (string) ($det->mobiliario->etiqueta ?? 'S/E'),
                                                'nombre' => (string) $det->mobiliario->nombre,
                                                'detalle' => (string) ($det->mobiliario->tipo ?? ''),
                                                'serie' => '',
                                                'observacion' => (string) ($det->observacion ?? ''),
                                                'url' => route('mobiliario.historial', ['mobiliario' => $det->mobiliario->id, 'return_to' => request()->fullUrl()]),
                                            ];
                                        }
                                    }

                                    $puedeAnular = $acta->puedeAnularsePor($usuarioActual);
                                    $actaJs = [
                                        'id' => $acta->id,
                                        'codigo' => $acta->codigo,
                                        'ciudad' => $acta->ciudad,
                                        'fecha_texto' => $acta->fecha_acta?->format('d/m/Y') ?? 'N/A',
                                        'estado' => $acta->estado,
                                        'motivo' => $acta->motivo,
                                        'tiene_pdf_firmado' => $acta->tienePdfFirmado(),
                                        'pdf_url' => route('actas-descarte.pdf', $acta->id),
                                        'pdf_generado_url' => route('actas-descarte.pdf', ['acta' => $acta->id, 'generado' => 1]),
                                        'subir_firma_url' => route('actas-descarte.pdf-firmado', $acta->id),
                                        'anular_url' => route('actas-descarte.anular', $acta->id),
                                        'firmantes' => [
                                            ['nombre' => $acta->firmante_1_nombre, 'cargo' => $acta->firmante_1_cargo],
                                            ['nombre' => $acta->firmante_2_nombre, 'cargo' => $acta->firmante_2_cargo],
                                            ['nombre' => $acta->firmante_3_nombre, 'cargo' => $acta->firmante_3_cargo],
                                        ],
                                        'subido_por' => $acta->pdfFirmadoSubidoPor?->name,
                                        'subido_at' => $acta->pdf_firmado_subido_at?->format('d/m/Y h:i A'),
                                        'reemplazado_por' => $acta->pdfFirmadoActualizadoPor?->name,
                                        'reemplazado_at' => $acta->pdf_firmado_actualizado_at?->format('d/m/Y h:i A'),
                                        'motivo_cambio_pdf' => $acta->pdf_firmado_motivo_cambio,
                                        'anulada_por' => $acta->anuladaPor?->name,
                                        'anulada_at' => $acta->anulada_at?->format('d/m/Y h:i A'),
                                        'motivo_anulacion' => $acta->motivo_anulacion,
                                        'bienes' => $bienesLista,
                                    ];
                                @endphp
                                <tr class="even:bg-gray-50/50 hover:bg-brand-gold-50/40 transition-colors {{ $acta->estaAnulada() ? 'opacity-75' : '' }}">
                                    <td class="px-3 py-3 whitespace-nowrap">
                                        <span class="inline-block px-2.5 py-0.5 bg-brand-navy-50 text-brand-navy text-xs font-mono font-bold rounded-md">
                                            {{ $acta->codigo }}
                                        </span>
                                        <div class="mt-0.5 text-[11px] text-gray-500">
                                            {{ $acta->ciudad }} · {{ $acta->fecha_acta?->format('d/m/Y') }}
                                        </div>
                                    </td>

                                    <td class="px-3 py-3 whitespace-nowrap">
                                        <button type="button" @click="abrirDetalle(@js($actaJs))"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-800 border border-blue-200 hover:bg-blue-100 transition cursor-pointer">
                                            <i class="fas fa-boxes text-[10px]" aria-hidden="true"></i>
                                            <span>{{ count($bienesLista) }} {{ count($bienesLista) === 1 ? 'bien' : 'bienes' }}</span>
                                        </button>
                                        <span class="ml-1.5 text-[11px] text-gray-500 capitalize">
                                            {{ $acta->tipo_contenido === 'dispositivos' ? 'Equipos' : ($acta->tipo_contenido === 'mobiliario' ? 'Mobiliario' : 'Mixto') }}
                                        </span>
                                    </td>

                                    <td class="px-3 py-3 whitespace-nowrap">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if ($acta->estaAnulada())
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/20">
                                                    <i class="fas fa-ban text-[10px]" aria-hidden="true"></i>
                                                    Anulada
                                                </span>
                                            @elseif ($acta->tienePdfFirmado())
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                                    <i class="fas fa-check-circle text-[10px]" aria-hidden="true"></i>
                                                    Firmada
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/20">
                                                    <i class="fas fa-hourglass-half text-[10px]" aria-hidden="true"></i>
                                                    Pendiente de firma
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="hidden xl:table-cell px-3 py-3 whitespace-nowrap">
                                        <div class="text-xs font-medium text-gray-700">{{ $acta->creadoPor?->name ?? 'Sistema' }}</div>
                                        <div class="text-[11px] text-gray-400">{{ $acta->created_at?->format('d/m/Y h:i A') }}</div>
                                    </td>

                                    <td class="px-3 py-3 whitespace-nowrap text-right font-medium">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <!-- Botón principal de PDF (prioriza copia firmada si existe) -->
                                            <a href="{{ route('actas-descarte.pdf', $acta->id) }}" target="_blank" rel="noopener noreferrer"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition {{ $acta->tienePdfFirmado() ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200' : 'bg-red-50 text-red-700 hover:bg-red-100 border border-red-200' }}"
                                                title="{{ $acta->tienePdfFirmado() ? 'Abrir copia escaneada firmada (PDF)' : 'Abrir PDF generado para imprimir' }}">
                                                <i class="fas fa-file-pdf text-xs" aria-hidden="true"></i>
                                                <span>{{ $acta->tienePdfFirmado() ? 'Acta Firmada' : 'Ver PDF' }}</span>
                                            </a>

                                            <button type="button" @click="abrirDetalle(@js($actaJs))"
                                                class="p-2 sm:p-1.5 rounded-lg text-blue-700 hover:bg-blue-50 transition-colors cursor-pointer"
                                                title="Ver detalle, bienes y trazabilidad">
                                                <i class="fas fa-eye text-xs" aria-hidden="true"></i>
                                            </button>

                                            @can('admin')
                                                @if ($acta->estaActiva())
                                                    <button type="button" @click="abrirModalFirma(@js($actaJs))"
                                                        class="p-2 sm:p-1.5 rounded-lg text-brand-navy hover:bg-brand-navy-50 transition-colors cursor-pointer"
                                                        title="{{ $acta->tienePdfFirmado() ? 'Reemplazar copia firmada (PDF)' : 'Subir copia escaneada firmada (PDF)' }}">
                                                        <i class="fas {{ $acta->tienePdfFirmado() ? 'fa-sync-alt' : 'fa-upload' }} text-xs" aria-hidden="true"></i>
                                                    </button>

                                                    @if ($puedeAnular)
                                                        <button type="button" @click="abrirModalAnular(@js($actaJs))"
                                                            class="p-2 sm:p-1.5 rounded-lg text-red-600 hover:bg-red-50 transition-colors cursor-pointer"
                                                            title="Anular acta de descarte">
                                                            <i class="fas fa-ban text-xs" aria-hidden="true"></i>
                                                        </button>
                                                    @else
                                                        <span class="p-2 sm:p-1.5 rounded-lg text-gray-300 cursor-not-allowed"
                                                            title="{{ $acta->motivoBloqueoAnulacion($usuarioActual) }}">
                                                            <i class="fas fa-lock text-xs" aria-hidden="true"></i>
                                                        </span>
                                                    @endif
                                                @endif
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Tarjetas Móvil (< md) -->
                <div class="md:hidden divide-y divide-gray-100">
                    @foreach ($actas as $acta)
                        <div class="p-4 space-y-2.5 {{ $acta->estaAnulada() ? 'opacity-75' : '' }}">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="inline-block px-2 py-0.5 bg-brand-navy-50 text-brand-navy text-xs font-mono font-bold rounded">
                                        {{ $acta->codigo }}
                                    </span>
                                    <p class="text-xs text-gray-500 mt-1">
                                        {{ $acta->ciudad }} · {{ $acta->fecha_acta?->format('d/m/Y') }} · {{ $acta->detalles->count() }} bienes
                                    </p>
                                </div>
                                @if ($acta->estaAnulada())
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-red-50 text-red-700">Anulada</span>
                                @elseif ($acta->tienePdfFirmado())
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-700">Firmada</span>
                                @else
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-amber-50 text-amber-800">Pendiente</span>
                                @endif
                            </div>
                            <div class="flex flex-wrap justify-end gap-2 pt-2 border-t border-gray-50">
                                <a href="{{ route('actas-descarte.pdf', $acta->id) }}" target="_blank" rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-brand-navy text-white text-xs font-semibold">
                                    <i class="fas fa-file-pdf text-xs" aria-hidden="true"></i>
                                    {{ $acta->tienePdfFirmado() ? 'Ver Acta Firmada' : 'Ver PDF' }}
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($actas->hasPages())
                    <div class="px-5 py-3 border-t border-gray-100 bg-gray-50/50">
                        {{ $actas->links() }}
                    </div>
                @endif
            @endif
        </div>

        <!-- Modal Detalle, Bienes y Trazabilidad -->
        <template x-teleport="body">
            <div x-show="modalDetalleAbierto" x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-brand-navy/50 backdrop-blur-[1px]"
                role="dialog" aria-modal="true" aria-labelledby="modal-detalle-acta-titulo"
                @click.self="modalDetalleAbierto = false">
                <div class="bg-white rounded-2xl shadow-xl border border-gray-100 w-full max-w-2xl overflow-hidden" @click.stop>
                    <div class="px-5 py-4 bg-brand-navy text-white flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 id="modal-detalle-acta-titulo" class="text-base font-bold truncate" x-text="actaActual ? ('Acta ' + actaActual.codigo) : ''"></h2>
                            <p class="text-xs text-white/75" x-text="actaActual ? (actaActual.ciudad + ' · ' + actaActual.fecha_texto) : ''"></p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a :href="actaActual ? actaActual.pdf_url : '#'" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-brand-gold text-brand-navy text-xs font-semibold hover:bg-brand-gold-400 transition">
                                <i class="fas fa-file-pdf text-xs" aria-hidden="true"></i>
                                <span x-text="actaActual && actaActual.tiene_pdf_firmado ? 'Ver Firmada' : 'Ver PDF'"></span>
                            </a>
                            <button type="button" @click="modalDetalleAbierto = false"
                                class="text-white/70 hover:text-white p-1 rounded-lg transition cursor-pointer" aria-label="Cerrar">
                                <i class="fas fa-times" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <template x-if="actaActual">
                        <div class="p-5 max-h-[72vh] overflow-y-auto space-y-4 text-xs">
                            <!-- Trazabilidad de copia firmada o anulación -->
                            <template x-if="actaActual.estado === 'anulada'">
                                <div class="rounded-lg bg-red-50 border border-red-200 p-3 text-red-900 space-y-1">
                                    <p class="font-bold">Acta Anulada</p>
                                    <p>Por <strong x-text="actaActual.anulada_por || 'Administrador'"></strong> el <span x-text="actaActual.anulada_at"></span></p>
                                    <p>Motivo: <span x-text="actaActual.motivo_anulacion"></span></p>
                                </div>
                            </template>

                            <template x-if="actaActual.tiene_pdf_firmado">
                                <div class="rounded-lg bg-emerald-50 border border-emerald-200 p-3 text-emerald-900 space-y-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-bold"><i class="fas fa-check-circle mr-1" aria-hidden="true"></i>Copia escaneada firmada registrada</span>
                                        <a :href="actaActual.pdf_generado_url" target="_blank" rel="noopener noreferrer"
                                            class="text-[11px] font-semibold text-brand-navy hover:underline">
                                            Ver formato original sin firma
                                        </a>
                                    </div>
                                    <p x-show="actaActual.subido_por">
                                        Subida por <strong x-text="actaActual.subido_por"></strong> (<span x-text="actaActual.subido_at"></span>)
                                    </p>
                                    <template x-if="actaActual.reemplazado_por">
                                        <p class="text-amber-900 bg-amber-50 border border-amber-200 rounded px-2 py-1 mt-1">
                                            Reemplazada por <strong x-text="actaActual.reemplazado_por"></strong> (<span x-text="actaActual.reemplazado_at"></span>) — Motivo: <span x-text="actaActual.motivo_cambio_pdf"></span>
                                        </p>
                                    </template>
                                </div>
                            </template>

                            <!-- Firmantes (snapshot histórico) -->
                            <div>
                                <p class="font-bold text-brand-navy uppercase text-[11px] mb-1.5">Firmantes registrados en esta acta</p>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <template x-for="(f, idx) in actaActual.firmantes" :key="idx">
                                        <div class="rounded-lg bg-gray-50 border border-gray-200 px-3 py-2">
                                            <p class="font-semibold text-brand-navy" x-text="f.nombre"></p>
                                            <p class="text-[11px] text-gray-500" x-text="f.cargo"></p>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- Lista de bienes -->
                            <div>
                                <p class="font-bold text-brand-navy uppercase text-[11px] mb-1.5">
                                    Bienes incluidos (<span x-text="actaActual.bienes.length"></span>)
                                </p>
                                <div class="divide-y divide-gray-100 border border-gray-200 rounded-xl overflow-hidden">
                                    <template x-for="(b, idx) in actaActual.bienes" :key="idx">
                                        <a :href="b.url" class="flex items-center justify-between gap-2 px-3 py-2 hover:bg-brand-gold-50/40 transition">
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="font-mono font-bold text-brand-navy" x-text="b.etiqueta"></span>
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold"
                                                        :class="b.tipo === 'Dispositivo' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800'"
                                                        x-text="b.tipo"></span>
                                                    <span class="font-medium text-gray-800" x-text="b.nombre"></span>
                                                </div>
                                                <p class="text-[11px] text-gray-500 mt-0.5" x-show="b.observacion" x-text="'Obs: ' + b.observacion"></p>
                                            </div>
                                            <span class="text-[11px] text-brand-navy font-semibold shrink-0">Ver →</span>
                                        </a>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>

        @can('admin')
            <!-- Modal Subir / Reemplazar Copia Firmada -->
            <template x-teleport="body">
                <div x-show="modalFirmaAbierto" x-cloak
                    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-brand-navy/50 backdrop-blur-[1px]"
                    role="dialog" aria-modal="true" aria-labelledby="modal-firma-titulo"
                    @click.self="modalFirmaAbierto = false">
                    <div class="bg-white rounded-2xl shadow-xl border border-gray-100 w-full max-w-lg overflow-hidden" @click.stop>
                        <div class="px-5 py-4 bg-brand-navy text-white flex items-center justify-between">
                            <h2 id="modal-firma-titulo" class="text-base font-bold"
                                x-text="(firmaEsReemplazo ? 'Reemplazar Copia Firmada — ' : 'Subir Copia Firmada — ') + firmaActaCodigo"></h2>
                            <button type="button" @click="modalFirmaAbierto = false" class="text-white/70 hover:text-white p-1 cursor-pointer">
                                <i class="fas fa-times" aria-hidden="true"></i>
                            </button>
                        </div>

                        <form :action="firmaActionUrl" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
                            @csrf
                            <div x-show="firmaEsReemplazo" class="rounded-lg bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-xs text-amber-900">
                                Esta acta ya tiene una copia firmada registrada. Al reemplazarla se guardará auditoría del cambio y del motivo.
                            </div>

                            <div>
                                <label for="acta_pdf_firmado_input" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                                    Archivo PDF Escaneado Firmado <span class="text-red-500">*</span>
                                </label>
                                <input type="file" id="acta_pdf_firmado_input" name="pdf_firmado" required
                                    accept="application/pdf,.pdf" @change="validarPdf($event)"
                                    class="block w-full text-xs text-gray-700 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-brand-navy-50 file:text-brand-navy hover:file:bg-brand-navy hover:file:text-white file:transition file:cursor-pointer rounded-lg border border-gray-300 bg-white">
                                <p class="mt-1 text-[11px] text-gray-500">Solo formato PDF, máximo 25 MB (almacenamiento privado).</p>
                            </div>

                            <div x-show="firmaEsReemplazo">
                                <label for="acta_motivo_cambio" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                                    Motivo del reemplazo <span class="text-red-500">*</span>
                                </label>
                                <textarea id="acta_motivo_cambio" name="motivo_cambio" rows="3"
                                    x-model="firmaMotivoCambio" :required="firmaEsReemplazo"
                                    placeholder="Ej. Se subió un escaneo incompleto / faltaba la firma de Contabilidad..."
                                    class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold"></textarea>
                            </div>

                            <div class="flex justify-end gap-2.5 pt-3 border-t border-gray-100">
                                <button type="button" @click="modalFirmaAbierto = false"
                                    class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50 cursor-pointer">
                                    Cancelar
                                </button>
                                <button type="submit"
                                    class="px-5 py-2 rounded-lg bg-brand-gold text-brand-navy text-sm font-semibold shadow-sm hover:bg-brand-gold-400 cursor-pointer"
                                    x-text="firmaEsReemplazo ? 'Reemplazar Copia' : 'Subir Copia Firmada'"></button>
                            </div>
                        </form>
                    </div>
                </div>
            </template>

            <!-- Modal Anular Acta -->
            <template x-teleport="body">
                <div x-show="modalAnularAbierto" x-cloak
                    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-brand-navy/50 backdrop-blur-[1px]"
                    role="dialog" aria-modal="true" aria-labelledby="modal-anular-titulo"
                    @click.self="modalAnularAbierto = false">
                    <div class="bg-white rounded-2xl shadow-xl border border-gray-100 w-full max-w-md overflow-hidden" @click.stop>
                        <div class="px-5 py-4 bg-red-700 text-white flex items-center justify-between">
                            <h2 id="modal-anular-titulo" class="text-base font-bold" x-text="'Anular Acta ' + anularActaCodigo"></h2>
                            <button type="button" @click="modalAnularAbierto = false" class="text-white/75 hover:text-white p-1 cursor-pointer">
                                <i class="fas fa-times" aria-hidden="true"></i>
                            </button>
                        </div>

                        <form :action="anularActionUrl" method="POST" class="p-5 space-y-4">
                            @csrf
                            <p class="text-xs text-gray-600">
                                Esta acción es <strong>definitiva</strong> (las actas anuladas no se reactivan). Todos los bienes incluidos volverán a quedar disponibles en <strong>Pendientes de acta</strong> para generar una nueva acta corregida.
                            </p>

                            <div>
                                <label for="motivo_anulacion_input" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                                    Motivo de anulación <span class="text-red-500">*</span>
                                </label>
                                <textarea id="motivo_anulacion_input" name="motivo_anulacion" rows="3" required
                                    x-model="anularMotivo"
                                    placeholder="Ej. Se incluyó un equipo por error / datos incorrectos de firmante..."
                                    class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-red-500 focus:ring-red-500"></textarea>
                            </div>

                            <div class="flex justify-end gap-2.5 pt-3 border-t border-gray-100">
                                <button type="button" @click="modalAnularAbierto = false"
                                    class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50 cursor-pointer">
                                    Cancelar
                                </button>
                                <button type="submit"
                                    class="px-5 py-2 rounded-lg bg-red-600 text-white text-sm font-semibold shadow-sm hover:bg-red-700 cursor-pointer">
                                    Confirmar Anulación
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </template>

            <!-- Modal Configurar Firmantes Predeterminados -->
            <template x-teleport="body">
                <div x-show="modalFirmantesAbierto" x-cloak
                    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-brand-navy/50 backdrop-blur-[1px]"
                    role="dialog" aria-modal="true" aria-labelledby="modal-firmantes-titulo"
                    @click.self="modalFirmantesAbierto = false">
                    <div class="bg-white rounded-2xl shadow-xl border border-gray-100 w-full max-w-xl overflow-hidden" @click.stop>
                        <div class="px-5 py-4 bg-brand-navy text-white flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <i class="fas fa-pen-nib text-brand-gold" aria-hidden="true"></i>
                                <h2 id="modal-firmantes-titulo" class="text-base font-bold">Firmantes Predeterminados</h2>
                            </div>
                            <button type="button" @click="modalFirmantesAbierto = false" class="text-white/70 hover:text-white p-1 cursor-pointer">
                                <i class="fas fa-times" aria-hidden="true"></i>
                            </button>
                        </div>

                        <form action="{{ route('actas-descarte.firmantes') }}" method="POST" class="p-5 space-y-4">
                            @csrf
                            @method('PUT')
                            <p class="text-xs text-gray-500">
                                Estos 3 firmantes se prellenan automáticamente en cada nueva Acta de Descarte. Cambiarlos aquí <strong>no modifica</strong> las actas ya emitidas anteriormente.
                            </p>

                            @foreach ([1, 2, 3] as $ord)
                                <div class="rounded-xl bg-gray-50 border border-gray-200 p-3.5 space-y-2.5">
                                    <p class="text-[11px] font-bold text-brand-navy uppercase tracking-wider">Firmante {{ $ord }}</p>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label for="firmante_{{ $ord }}_nombre" class="block text-[11px] font-semibold text-gray-600 mb-1">Nombre completo *</label>
                                            <input type="text" id="firmante_{{ $ord }}_nombre" name="firmantes[{{ $ord }}][nombre]"
                                                value="{{ $firmantes[$ord]['nombre'] ?? '' }}" required
                                                class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold bg-white">
                                        </div>
                                        <div>
                                            <label for="firmante_{{ $ord }}_cargo" class="block text-[11px] font-semibold text-gray-600 mb-1">Cargo / Gerencia *</label>
                                            <input type="text" id="firmante_{{ $ord }}_cargo" name="firmantes[{{ $ord }}][cargo]"
                                                value="{{ $firmantes[$ord]['cargo'] ?? '' }}" required
                                                class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold bg-white">
                                        </div>
                                    </div>
                                </div>
                            @endforeach

                            <div class="flex justify-end gap-2.5 pt-3 border-t border-gray-100">
                                <button type="button" @click="modalFirmantesAbierto = false"
                                    class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50 cursor-pointer">
                                    Cancelar
                                </button>
                                <button type="submit"
                                    class="px-5 py-2 rounded-lg bg-brand-gold text-brand-navy text-sm font-semibold shadow-sm hover:bg-brand-gold-400 cursor-pointer">
                                    Guardar Firmantes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </template>
        @endcan
    </div>
</x-app-layout>
