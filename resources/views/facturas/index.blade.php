@once
    <script>
        window.invecFacturasPage = function (cfg) {
            return {
                proveedores: Array.isArray(cfg.proveedores) ? cfg.proveedores : [],
                proveedoresFiltro: Array.isArray(cfg.proveedoresFiltro) ? cfg.proveedoresFiltro : [],
                filtroProveedor: cfg.filtroProveedor || '',
                filtroProveedorAbierto: false,
                modalFormAbierto: Boolean(cfg.reabrirModal),
                modoForm: cfg.modoInicial || 'crear',
                actionUrl: cfg.actionInicial || cfg.storeUrl,
                formProveedor: cfg.oldProveedor || '',
                formCodigo: cfg.oldCodigo || '',
                formPdfActualNombre: '',
                formPdfActualUrl: '',
                formTotalBienes: 0,
                proveedorAbierto: false,
                modalBienesAbierto: false,
                bienesModalTitulo: '',
                bienesModalSubtitulo: '',
                bienesModalPdfUrl: '',
                bienesModalLista: [],
                normalizar(txt) {
                    return String(txt || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
                },
                get proveedoresFiltroFiltrados() {
                    const q = this.normalizar(this.filtroProveedor);
                    if (!q) return this.proveedoresFiltro;
                    return this.proveedoresFiltro.filter(p => this.normalizar(p).includes(q));
                },
                seleccionarFiltroProveedor(p) {
                    this.filtroProveedor = p;
                    this.filtroProveedorAbierto = false;
                },
                limpiarFiltroProveedor() {
                    this.filtroProveedor = '';
                    this.filtroProveedorAbierto = false;
                },
                get proveedoresFiltrados() {
                    const q = this.normalizar(this.formProveedor);
                    if (!q) return this.proveedores;
                    return this.proveedores.filter(p => this.normalizar(p).includes(q));
                },
                get proveedorCoincidenciaExacta() {
                    const q = this.normalizar(this.formProveedor);
                    if (!q) return null;
                    return this.proveedores.find(p => this.normalizar(p) === q) || null;
                },
                seleccionarProveedor(p) {
                    this.formProveedor = p;
                    this.proveedorAbierto = false;
                },
                onBlurProveedor() {
                    setTimeout(() => {
                        this.proveedorAbierto = false;
                        const exacto = this.proveedorCoincidenciaExacta;
                        if (exacto) {
                            this.formProveedor = exacto;
                        } else if (this.formProveedor) {
                            this.formProveedor = this.formProveedor.trim().replace(/\s+/g, ' ');
                        }
                    }, 180);
                },
                abrirCrear() {
                    this.modoForm = 'crear';
                    this.actionUrl = cfg.storeUrl;
                    this.formProveedor = '';
                    this.formCodigo = '';
                    this.formPdfActualNombre = '';
                    this.formPdfActualUrl = '';
                    this.formTotalBienes = 0;
                    this.proveedorAbierto = false;
                    const fileInput = document.getElementById('factura_modal_pdf');
                    if (fileInput) fileInput.value = '';
                    this.modalFormAbierto = true;
                },
                abrirEditar(item) {
                    this.modoForm = 'editar';
                    this.actionUrl = item.update_url;
                    this.formProveedor = item.proveedor || '';
                    this.formCodigo = item.codigo_factura || '';
                    this.formPdfActualNombre = item.nombre_pdf || '';
                    this.formPdfActualUrl = item.pdf_url || '';
                    this.formTotalBienes = Number(item.total_bienes || 0);
                    this.proveedorAbierto = false;
                    const fileInput = document.getElementById('factura_modal_pdf');
                    if (fileInput) fileInput.value = '';
                    this.modalFormAbierto = true;
                },
                abrirBienes(item) {
                    this.bienesModalTitulo = `Factura ${item.codigo_factura}`;
                    this.bienesModalSubtitulo = `${item.proveedor} · ${item.total_bienes} ${item.total_bienes === 1 ? 'bien vinculado' : 'bienes vinculados'}`;
                    this.bienesModalPdfUrl = item.pdf_url || '';
                    this.bienesModalLista = Array.isArray(item.bienes) ? item.bienes : [];
                    this.modalBienesAbierto = true;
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
                                text: 'El comprobante de factura debe ser únicamente un archivo en formato PDF.',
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
        $facturasConfigJs = [
            'proveedores' => $proveedoresActivos,
            'proveedoresFiltro' => $proveedoresFiltro,
            'filtroProveedor' => (string) request('proveedor', ''),
            'storeUrl' => route('facturas.store'),
            'reabrirModal' => $errors->any() && old('_form_factura') === '1',
            'modoInicial' => old('_modo_factura', 'crear'),
            'actionInicial' => old('_action_factura', route('facturas.store')),
            'oldProveedor' => old('proveedor', ''),
            'oldCodigo' => old('codigo_factura', ''),
        ];
    @endphp

    <div class="py-4 space-y-6"
        x-data="window.invecFacturasPage(@js($facturasConfigJs))"
        @keydown.escape.window="modalFormAbierto = false; modalBienesAbierto = false">

        <!-- Encabezado -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-brand-navy">Facturas</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Repositorio centralizado de facturas PDF, proveedores y bienes vinculados del inventario.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <div class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-gray-100 text-gray-700 text-xs font-semibold">
                    <span>Total: <strong>{{ $totalFacturas }}</strong></span>
                    @if ($sinBienesCount > 0)
                        <span class="text-gray-300">|</span>
                        <span class="text-amber-700">Sin bienes: <strong>{{ $sinBienesCount }}</strong></span>
                    @endif
                </div>

                @can('admin')
                    <button type="button" @click="abrirCrear()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-brand-gold text-brand-navy text-sm font-semibold shadow-sm hover:bg-brand-gold-400 focus:outline-none focus:ring-2 focus:ring-brand-gold focus:ring-offset-2 transition cursor-pointer">
                        <i class="fas fa-plus text-xs" aria-hidden="true"></i>
                        <span>Nueva Factura</span>
                    </button>
                @endcan
            </div>
        </div>

        <!-- Barra de filtros -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
            <form method="GET" action="{{ route('facturas.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <div class="lg:col-span-5">
                    <label for="filtro_buscar" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                        Buscar
                    </label>
                    <input type="text" id="filtro_buscar" name="buscar" value="{{ request('buscar') }}"
                        placeholder="Código de factura, proveedor, placa o nombre de bien..."
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                </div>

                <div class="lg:col-span-3 relative">
                    <label for="filtro_proveedor" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                        Proveedor
                    </label>
                    <div class="relative">
                        <input type="text" id="filtro_proveedor" name="proveedor"
                            x-model="filtroProveedor"
                            @focus="filtroProveedorAbierto = true"
                            @input="filtroProveedorAbierto = true"
                            @keydown.escape.stop="filtroProveedorAbierto = false"
                            autocomplete="off"
                            placeholder="Todos (escribir para buscar...)"
                            class="block w-full rounded-lg border-gray-300 pr-14 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">

                        <div class="absolute inset-y-0 right-0 flex items-center pr-2 gap-1 text-gray-400">
                            <button type="button" x-show="filtroProveedor" x-cloak @click="limpiarFiltroProveedor()"
                                title="Quitar filtro de proveedor"
                                class="p-0.5 hover:text-red-500 focus:outline-none cursor-pointer">
                                <i class="fas fa-times text-xs" aria-hidden="true"></i>
                            </button>
                            <button type="button" @mousedown.prevent @click="filtroProveedorAbierto = !filtroProveedorAbierto" tabindex="-1"
                                class="p-0.5 hover:text-gray-600 focus:outline-none cursor-pointer">
                                <i class="fas fa-chevron-down text-xs transition-transform duration-150" :class="filtroProveedorAbierto ? 'rotate-180' : ''" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Dropdown buscable de proveedores -->
                    <div x-show="filtroProveedorAbierto" x-cloak
                        @mousedown.outside="filtroProveedorAbierto = false"
                        class="absolute z-30 mt-1 w-full bg-white rounded-lg shadow-lg border border-gray-200 max-h-56 overflow-y-auto text-sm divide-y divide-gray-100">
                        <div class="py-1">
                            <button type="button" @click="limpiarFiltroProveedor()"
                                class="w-full text-left px-3 py-1.5 hover:bg-gray-100 flex items-center justify-between text-gray-500 text-xs italic cursor-pointer">
                                <span>-- Todos los proveedores --</span>
                                <span x-show="!filtroProveedor" class="text-brand-navy font-bold">✓</span>
                            </button>
                            <template x-for="prov in proveedoresFiltroFiltrados" :key="prov">
                                <button type="button" @click="seleccionarFiltroProveedor(prov)"
                                    class="w-full text-left px-3 py-1.5 hover:bg-amber-50 hover:text-brand-navy flex items-center justify-between text-gray-700 transition-colors cursor-pointer">
                                    <span x-text="prov"></span>
                                    <span x-show="normalizar(filtroProveedor) === normalizar(prov)" class="text-amber-600 font-bold text-xs">✓</span>
                                </button>
                            </template>
                            <template x-if="proveedoresFiltroFiltrados.length === 0">
                                <div class="px-3 py-2 text-xs text-gray-400 italic">
                                    No hay proveedores que coincidan
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-2">
                    <label for="filtro_vinculacion" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                        Vinculación
                    </label>
                    <select id="filtro_vinculacion" name="vinculacion"
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                        <option value="">Todas</option>
                        <option value="con_bienes" @selected(request('vinculacion') === 'con_bienes')>Con bienes</option>
                        <option value="sin_bienes" @selected(request('vinculacion') === 'sin_bienes')>Sin bienes (0)</option>
                    </select>
                </div>

                <div class="lg:col-span-2 flex items-center gap-2">
                    <button type="submit"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg bg-brand-navy text-white text-sm font-semibold hover:bg-brand-navy-700 transition cursor-pointer">
                        <i class="fas fa-search text-xs" aria-hidden="true"></i>
                        <span>Filtrar</span>
                    </button>
                    @if ($hayFiltros)
                        <a href="{{ route('facturas.index') }}" title="Limpiar filtros"
                            class="inline-flex items-center justify-center px-3 py-2 rounded-lg border border-gray-300 text-gray-600 text-sm hover:bg-gray-50 transition">
                            <i class="fas fa-times text-xs" aria-hidden="true"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Contenedor de resultados -->
        <div class="bg-white shadow-sm rounded-xl border border-gray-100 overflow-hidden">
            @if ($facturas->total() > 0)
                <div class="px-5 py-3 border-b border-gray-100 bg-gray-50/60 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-600">
                    <p>
                        Mostrando <span class="font-semibold text-brand-navy">{{ $facturas->firstItem() }}–{{ $facturas->lastItem() }}</span>
                        de <span class="font-semibold text-brand-navy">{{ $facturas->total() }}</span>
                        {{ $facturas->total() === 1 ? 'factura registrada' : 'facturas registradas' }}
                    </p>
                    @if ($hayFiltros)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-brand-gold-50 text-brand-navy font-medium">
                            <i class="fas fa-filter text-[10px]" aria-hidden="true"></i>
                            Filtros aplicados
                        </span>
                    @endif
                </div>
            @endif

            @if ($facturas->isEmpty())
                <div class="px-6 py-12 text-center">
                    <i class="fas fa-file-invoice text-3xl text-gray-300 mb-2" aria-hidden="true"></i>
                    <h3 class="mt-1 text-sm font-semibold text-brand-navy">
                        {{ $hayFiltros ? 'No se encontraron facturas con esos criterios' : 'No hay facturas registradas todavía' }}
                    </h3>
                    <p class="mt-1 text-xs text-gray-500">
                        {{ $hayFiltros ? 'Probá ajustando o limpiando los filtros.' : 'Podés registrar una factura desde aquí o al crear/editar un dispositivo o mobiliario.' }}
                    </p>
                    <div class="mt-4">
                        @if ($hayFiltros)
                            <a href="{{ route('facturas.index') }}"
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-300 bg-white text-brand-navy text-xs font-semibold hover:bg-gray-50 transition">
                                <i class="fas fa-undo" aria-hidden="true"></i>
                                Limpiar filtros
                            </a>
                        @else
                            @can('admin')
                                <button type="button" @click="abrirCrear()"
                                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-gold text-brand-navy text-xs font-semibold shadow-sm hover:bg-brand-gold-400 transition cursor-pointer">
                                    <i class="fas fa-plus" aria-hidden="true"></i>
                                    Registrar Primera Factura
                                </button>
                            @endcan
                        @endif
                    </div>
                </div>
            @else
                <!-- Tabla Escritorio (md+) -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <caption class="sr-only">Listado de facturas registradas</caption>
                        <thead class="bg-brand-navy text-white">
                            <tr>
                                <th scope="col" class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider">Factura</th>
                                <th scope="col" class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider">Proveedor</th>
                                <th scope="col" class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider">Bienes</th>
                                <th scope="col" class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider">Resumen de Garantías</th>
                                <th scope="col" class="hidden xl:table-cell px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider">Registro</th>
                                <th scope="col" class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100">
                            @foreach ($facturas as $doc)
                                @php
                                    $itemJs = [
                                        'id' => $doc->id,
                                        'proveedor' => $doc->proveedor,
                                        'codigo_factura' => $doc->codigo_factura,
                                        'nombre_pdf' => $doc->nombre_original_pdf,
                                        'pdf_url' => route('garantias.pdf', $doc->id),
                                        'update_url' => route('facturas.update', $doc->id),
                                        'total_bienes' => $doc->total_bienes_resumen,
                                        'bienes' => $doc->bienes_detalle,
                                    ];
                                @endphp
                                <tr class="even:bg-gray-50/50 hover:bg-brand-gold-50/40 transition-colors">
                                    <td class="px-3 py-3 whitespace-nowrap">
                                        <span class="inline-block px-2.5 py-0.5 bg-brand-navy-50 text-brand-navy text-xs font-mono font-bold rounded-md">
                                            {{ $doc->codigo_factura }}
                                        </span>
                                        <div class="mt-0.5 text-[11px] text-gray-400 truncate max-w-[210px]" title="{{ $doc->nombre_original_pdf }}">
                                            <i class="fas fa-file-pdf text-red-500/80 mr-1" aria-hidden="true"></i>{{ $doc->nombre_original_pdf }}
                                        </div>
                                    </td>

                                    <td class="px-3 py-3">
                                        <div class="font-semibold text-gray-800">{{ $doc->proveedor }}</div>
                                        <div class="xl:hidden text-[11px] text-gray-400">
                                            {{ $doc->created_at?->format('d/m/Y') }}
                                        </div>
                                    </td>

                                    <td class="px-3 py-3 whitespace-nowrap">
                                        @if ($doc->total_bienes_resumen > 0)
                                            <button type="button" @click="abrirBienes(@js($itemJs))"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-800 border border-blue-200 hover:bg-blue-100 transition cursor-pointer">
                                                <i class="fas fa-boxes text-[10px]" aria-hidden="true"></i>
                                                <span>{{ $doc->total_bienes_resumen }} {{ $doc->total_bienes_resumen === 1 ? 'bien' : 'bienes' }}</span>
                                            </button>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-500">
                                                0 bienes
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-3 py-3">
                                        @if ($doc->total_bienes_resumen === 0)
                                            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium rounded-full bg-gray-100 text-gray-500">
                                                Sin bienes vinculados
                                            </span>
                                        @else
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                @if ($doc->vigentes_count > 0)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[11px] font-medium rounded-full ring-1 ring-inset bg-emerald-50 text-emerald-700 ring-emerald-600/20">
                                                        {{ $doc->vigentes_count }} {{ $doc->vigentes_count === 1 ? 'vigente' : 'vigentes' }}
                                                    </span>
                                                @endif
                                                @if ($doc->por_vencer_count > 0)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[11px] font-medium rounded-full ring-1 ring-inset bg-amber-50 text-amber-800 ring-amber-600/20">
                                                        {{ $doc->por_vencer_count }} por vencer
                                                    </span>
                                                @endif
                                                @if ($doc->vencidas_count > 0)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[11px] font-medium rounded-full ring-1 ring-inset bg-red-50 text-red-700 ring-red-600/20">
                                                        {{ $doc->vencidas_count }} {{ $doc->vencidas_count === 1 ? 'vencida' : 'vencidas' }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>

                                    <td class="hidden xl:table-cell px-3 py-3 whitespace-nowrap">
                                        <div class="text-xs font-medium text-gray-700">
                                            {{ $doc->creadoPor?->name ?? 'Sistema' }}
                                        </div>
                                        <div class="text-[11px] text-gray-400">
                                            {{ $doc->created_at?->format('d/m/Y h:i A') }}
                                        </div>
                                    </td>

                                    <td class="px-3 py-3 whitespace-nowrap text-right font-medium">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <a href="{{ route('garantias.pdf', $doc->id) }}" target="_blank" rel="noopener noreferrer"
                                                class="p-2 sm:p-1.5 rounded-lg text-red-600 hover:bg-red-50 transition-colors"
                                                title="Ver PDF de factura" aria-label="Ver PDF de {{ $doc->codigo_factura }}">
                                                <i class="fas fa-file-pdf text-sm" aria-hidden="true"></i>
                                            </a>

                                            @if ($doc->total_bienes_resumen > 0)
                                                <button type="button" @click="abrirBienes(@js($itemJs))"
                                                    class="p-2 sm:p-1.5 rounded-lg text-blue-700 hover:bg-blue-50 transition-colors cursor-pointer"
                                                    title="Ver bienes vinculados" aria-label="Ver bienes de {{ $doc->codigo_factura }}">
                                                    <i class="fas fa-list-ul text-xs" aria-hidden="true"></i>
                                                </button>
                                            @endif

                                            @can('admin')
                                                <button type="button" @click="abrirEditar(@js($itemJs))"
                                                    class="p-2 sm:p-1.5 rounded-lg text-brand-navy hover:bg-brand-navy-50 transition-colors cursor-pointer"
                                                    title="Editar factura" aria-label="Editar {{ $doc->codigo_factura }}">
                                                    <i class="fas fa-pen text-xs" aria-hidden="true"></i>
                                                </button>

                                                @if ($doc->total_bienes_resumen === 0)
                                                    <form method="POST" action="{{ route('facturas.destroy', $doc->id) }}" class="inline"
                                                        data-swal-delete
                                                        data-swal-nombre="la factura {{ $doc->codigo_factura }}"
                                                        data-swal-etiqueta="{{ $doc->proveedor }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit"
                                                            class="p-2 sm:p-1.5 rounded-lg text-red-600 hover:bg-red-50 transition-colors cursor-pointer"
                                                            title="Eliminar factura" aria-label="Eliminar {{ $doc->codigo_factura }}">
                                                            <i class="fas fa-trash-alt text-xs" aria-hidden="true"></i>
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="p-2 sm:p-1.5 rounded-lg text-gray-300 cursor-not-allowed"
                                                        title="Protegida: tiene {{ $doc->total_bienes_resumen }} bien(es) vinculado(s)">
                                                        <i class="fas fa-lock text-xs" aria-hidden="true"></i>
                                                    </span>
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
                    @foreach ($facturas as $doc)
                        @php
                            $itemJs = [
                                'id' => $doc->id,
                                'proveedor' => $doc->proveedor,
                                'codigo_factura' => $doc->codigo_factura,
                                'nombre_pdf' => $doc->nombre_original_pdf,
                                'pdf_url' => route('garantias.pdf', $doc->id),
                                'update_url' => route('facturas.update', $doc->id),
                                'total_bienes' => $doc->total_bienes_resumen,
                                'bienes' => $doc->bienes_detalle,
                            ];
                        @endphp
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <span class="inline-block px-2 py-0.5 bg-brand-navy-50 text-brand-navy text-xs font-mono font-bold rounded">
                                        {{ $doc->codigo_factura }}
                                    </span>
                                    <p class="text-sm font-bold text-brand-navy mt-1">{{ $doc->proveedor }}</p>
                                    <p class="text-xs text-gray-500">
                                        {{ $doc->total_bienes_resumen }} {{ $doc->total_bienes_resumen === 1 ? 'bien' : 'bienes' }} · {{ $doc->created_at?->format('d/m/Y') }}
                                    </p>
                                </div>
                                <div class="flex flex-wrap justify-end gap-1 shrink-0">
                                    @if ($doc->total_bienes_resumen === 0)
                                        <span class="px-2 py-0.5 text-[11px] font-medium rounded-full bg-gray-100 text-gray-500">Sin bienes</span>
                                    @else
                                        @if ($doc->vigentes_count > 0)
                                            <span class="px-2 py-0.5 text-[11px] font-medium rounded-full bg-emerald-50 text-emerald-700">{{ $doc->vigentes_count }} vig.</span>
                                        @endif
                                        @if ($doc->por_vencer_count > 0)
                                            <span class="px-2 py-0.5 text-[11px] font-medium rounded-full bg-amber-50 text-amber-800">{{ $doc->por_vencer_count }} p/v</span>
                                        @endif
                                        @if ($doc->vencidas_count > 0)
                                            <span class="px-2 py-0.5 text-[11px] font-medium rounded-full bg-red-50 text-red-700">{{ $doc->vencidas_count }} venc.</span>
                                        @endif
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-gray-50">
                                <a href="{{ route('garantias.pdf', $doc->id) }}" target="_blank" rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-red-50 text-red-700 text-xs font-semibold hover:bg-red-100 transition">
                                    <i class="fas fa-file-pdf text-xs" aria-hidden="true"></i>
                                    Ver PDF
                                </a>

                                @if ($doc->total_bienes_resumen > 0)
                                    <button type="button" @click="abrirBienes(@js($itemJs))"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-50 text-blue-800 text-xs font-semibold hover:bg-blue-100 transition cursor-pointer">
                                        <i class="fas fa-boxes text-[11px]" aria-hidden="true"></i>
                                        Bienes ({{ $doc->total_bienes_resumen }})
                                    </button>
                                @endif

                                @can('admin')
                                    <button type="button" @click="abrirEditar(@js($itemJs))"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-200 text-xs font-medium text-brand-navy hover:bg-brand-navy-50 transition cursor-pointer">
                                        <i class="fas fa-pen text-[11px]" aria-hidden="true"></i>
                                        Editar
                                    </button>
                                @endcan
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($facturas->hasPages())
                    <div class="px-5 py-3 border-t border-gray-100 bg-gray-50/50">
                        {{ $facturas->links() }}
                    </div>
                @endif
            @endif
        </div>

        <!-- Modal Crear / Editar Factura (solo Admin/Superadmin) -->
        @can('admin')
            <template x-teleport="body">
                <div x-show="modalFormAbierto" x-cloak
                    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-brand-navy/50 backdrop-blur-[1px]"
                    role="dialog" aria-modal="true" aria-labelledby="modal-factura-titulo"
                    @click.self="modalFormAbierto = false">
                    <div class="bg-white rounded-2xl shadow-xl border border-gray-100 w-full max-w-lg overflow-hidden" @click.stop>
                        <div class="px-5 py-4 bg-brand-navy text-white flex items-center justify-between">
                            <div class="flex items-center gap-2.5">
                                <i class="fas fa-file-invoice text-brand-gold" aria-hidden="true"></i>
                                <h2 id="modal-factura-titulo" class="text-base font-bold"
                                    x-text="modoForm === 'crear' ? 'Registrar Nueva Factura' : 'Editar Factura'"></h2>
                            </div>
                            <button type="button" @click="modalFormAbierto = false"
                                class="text-white/70 hover:text-white p-1 rounded-lg transition cursor-pointer" aria-label="Cerrar modal">
                                <i class="fas fa-times" aria-hidden="true"></i>
                            </button>
                        </div>

                        <form :action="actionUrl" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
                            @csrf
                            <template x-if="modoForm === 'editar'">
                                <input type="hidden" name="_method" value="PUT">
                            </template>
                            <input type="hidden" name="_form_factura" value="1">
                            <input type="hidden" name="_modo_factura" :value="modoForm">
                            <input type="hidden" name="_action_factura" :value="actionUrl">

                            <!-- Aviso de alcance cuando edita una factura con bienes vinculados -->
                            <div x-show="modoForm === 'editar' && formTotalBienes > 0" x-cloak
                                class="rounded-lg bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-xs text-amber-900 flex items-start gap-2">
                                <i class="fas fa-layer-group text-amber-600 mt-0.5 shrink-0" aria-hidden="true"></i>
                                <span>
                                    Esta factura está vinculada a <strong x-text="formTotalBienes + (formTotalBienes === 1 ? ' bien' : ' bienes')"></strong>.
                                    Los cambios de proveedor, código o PDF se aplicarán automáticamente a todos ellos sin alterar sus fechas individuales de garantía.
                                </span>
                            </div>

                            <!-- Proveedor combobox -->
                            <div class="relative">
                                <label for="factura_modal_proveedor" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                                    Proveedor <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <input type="text" id="factura_modal_proveedor" name="proveedor"
                                        x-model="formProveedor"
                                        @focus="proveedorAbierto = true"
                                        @input="proveedorAbierto = true"
                                        @blur="onBlurProveedor()"
                                        @keydown.escape.stop="proveedorAbierto = false"
                                        autocomplete="off" required
                                        placeholder="Ej. Jetstereo, Sycom, Acosa..."
                                        class="block w-full rounded-lg border-gray-300 pr-10 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                                    <button type="button" @mousedown.prevent @click="proveedorAbierto = !proveedorAbierto" tabindex="-1"
                                        class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-gray-400 hover:text-gray-600 cursor-pointer">
                                        <i class="fas fa-chevron-down text-xs transition-transform" :class="proveedorAbierto ? 'rotate-180' : ''" aria-hidden="true"></i>
                                    </button>
                                </div>

                                <div x-show="proveedorAbierto" x-cloak
                                    @mousedown.outside="proveedorAbierto = false"
                                    class="absolute z-30 mt-1 w-full bg-white rounded-lg shadow-lg border border-gray-200 max-h-48 overflow-y-auto text-sm divide-y divide-gray-100">
                                    <div class="py-1">
                                        <template x-for="prov in proveedoresFiltrados" :key="prov">
                                            <button type="button" @click="seleccionarProveedor(prov)"
                                                class="w-full text-left px-3 py-1.5 hover:bg-amber-50 hover:text-brand-navy flex items-center justify-between text-gray-700 cursor-pointer">
                                                <span x-text="prov"></span>
                                                <span x-show="normalizar(formProveedor) === normalizar(prov)" class="text-amber-600 font-bold text-xs">✓</span>
                                            </button>
                                        </template>
                                        <template x-if="proveedoresFiltrados.length === 0">
                                            <div class="px-3 py-2 text-xs text-gray-500 italic">
                                                Escribí el nombre para crear este proveedor automáticamente.
                                            </div>
                                        </template>
                                    </div>
                                    <template x-if="(formProveedor || '').trim() !== '' && !proveedorCoincidenciaExacta">
                                        <div class="p-1.5 bg-gray-50">
                                            <button type="button" @click="seleccionarProveedor((formProveedor || '').trim().replace(/\s+/g, ' '))"
                                                class="w-full text-left px-2 py-1.5 rounded text-xs font-semibold text-brand-navy hover:bg-amber-100 flex items-center gap-1.5 cursor-pointer">
                                                <i class="fas fa-plus-circle text-amber-600" aria-hidden="true"></i>
                                                <span>Usar "<strong x-text="(formProveedor || '').trim().replace(/\s+/g, ' ')"></strong>" como proveedor nuevo</span>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                                @error('proveedor')
                                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Código de factura -->
                            <div>
                                <label for="factura_modal_codigo" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                                    Código / Referencia de Factura <span class="text-red-500">*</span>
                                </label>
                                <input type="text" id="factura_modal_codigo" name="codigo_factura"
                                    x-model="formCodigo" required
                                    placeholder="Ej. 001-001-01-00012345"
                                    class="block w-full rounded-lg border-gray-300 font-mono text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                                @error('codigo_factura')
                                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Archivo PDF -->
                            <div>
                                <label for="factura_modal_pdf" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                                    Archivo PDF de Factura
                                    <span x-show="modoForm === 'crear'" class="text-red-500">*</span>
                                    <span x-show="modoForm === 'editar'" class="text-[11px] font-normal text-gray-500 normal-case">(opcional para reemplazar)</span>
                                </label>
                                <input type="file" id="factura_modal_pdf" name="pdf"
                                    accept="application/pdf,.pdf"
                                    :required="modoForm === 'crear'"
                                    @change="validarPdf($event)"
                                    class="block w-full text-xs text-gray-700 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-brand-navy-50 file:text-brand-navy hover:file:bg-brand-navy hover:file:text-white file:transition file:cursor-pointer rounded-lg border border-gray-300 bg-white shadow-sm">
                                <p class="mt-1 text-[11px] text-gray-500">Solo formato PDF, máximo 25 MB (almacenamiento privado). La fecha de garantía se define en cada bien al vincularla.</p>
                                <template x-if="modoForm === 'editar' && formPdfActualUrl">
                                    <div class="mt-2 flex items-center justify-between gap-2 rounded-lg bg-gray-50 border border-gray-200 px-3 py-2 text-xs">
                                        <span class="truncate text-gray-600" x-text="'PDF actual: ' + formPdfActualNombre"></span>
                                        <a :href="formPdfActualUrl" target="_blank" rel="noopener noreferrer"
                                            class="text-brand-navy font-semibold hover:underline shrink-0">Ver PDF</a>
                                    </div>
                                </template>
                                @error('pdf')
                                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex justify-end items-center gap-2.5 pt-3 border-t border-gray-100">
                                <button type="button" @click="modalFormAbierto = false"
                                    class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50 transition cursor-pointer">
                                    Cancelar
                                </button>
                                <button type="submit"
                                    class="px-5 py-2 rounded-lg bg-brand-gold text-brand-navy text-sm font-semibold shadow-sm hover:bg-brand-gold-400 transition cursor-pointer"
                                    x-text="modoForm === 'crear' ? 'Guardar Factura' : 'Guardar Cambios'"></button>
                            </div>
                        </form>
                    </div>
                </div>
            </template>
        @endcan

        <!-- Modal Bienes Vinculados -->
        <template x-teleport="body">
            <div x-show="modalBienesAbierto" x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-brand-navy/50 backdrop-blur-[1px]"
                role="dialog" aria-modal="true" aria-labelledby="modal-bienes-titulo"
                @click.self="modalBienesAbierto = false">
                <div class="bg-white rounded-2xl shadow-xl border border-gray-100 w-full max-w-2xl overflow-hidden" @click.stop>
                    <div class="px-5 py-4 bg-brand-navy text-white flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 id="modal-bienes-titulo" class="text-base font-bold truncate" x-text="bienesModalTitulo"></h2>
                            <p class="text-xs text-white/75 truncate" x-text="bienesModalSubtitulo"></p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a :href="bienesModalPdfUrl" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-brand-gold text-brand-navy text-xs font-semibold hover:bg-brand-gold-400 transition">
                                <i class="fas fa-file-pdf text-xs" aria-hidden="true"></i>
                                <span>Ver PDF</span>
                            </a>
                            <button type="button" @click="modalBienesAbierto = false"
                                class="text-white/70 hover:text-white p-1 rounded-lg transition cursor-pointer" aria-label="Cerrar modal">
                                <i class="fas fa-times" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="p-5 max-h-[65vh] overflow-y-auto divide-y divide-gray-100">
                        <template x-if="bienesModalLista.length === 0">
                            <p class="text-center text-sm text-gray-500 py-6">No hay bienes vinculados a esta factura.</p>
                        </template>
                        <template x-for="(b, idx) in bienesModalLista" :key="idx">
                            <a :href="b.url"
                                class="py-3 flex flex-wrap items-center justify-between gap-2 hover:bg-brand-gold-50/40 px-2 rounded-lg transition">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-mono text-xs font-bold text-brand-navy" x-text="b.etiqueta"></span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold"
                                            :class="b.tipo === 'Dispositivo' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800'"
                                            x-text="b.tipo"></span>
                                        <span x-show="b.baja" class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-red-100 text-red-700">Dado de baja</span>
                                    </div>
                                    <p class="text-sm font-medium text-gray-800 truncate mt-0.5" x-text="b.nombre"></p>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold"
                                        :class="b.estado === 'vigente'
                                            ? 'bg-emerald-50 text-emerald-700'
                                            : (b.estado === 'por_vencer' ? 'bg-amber-50 text-amber-800' : 'bg-red-50 text-red-700')"
                                        x-text="b.etiqueta_estado"></span>
                                    <p class="text-[11px] text-gray-500 mt-0.5">Vence: <strong x-text="b.vence"></strong></p>
                                </div>
                            </a>
                        </template>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-app-layout>
