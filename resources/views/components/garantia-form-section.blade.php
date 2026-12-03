@props([
    'documentosGarantia' => [],
    'bien' => null,
])

@php
    $esEdicion = $bien !== null;
    $docActual = $esEdicion ? $bien->documentoGarantia : null;
    $totalBienesActual = $docActual ? $docActual->totalBienesVinculados() : 0;
    $proveedoresDisponibles = \App\Models\DocumentoGarantia::proveedoresDisponibles();

    $tieneGarantiaInicial = old('_token') !== null
        ? (bool) old('tiene_garantia')
        : ($docActual !== null);

    $modoInicial = old('garantia_modo', 'nueva');
    $docSeleccionadoInicial = old('documento_garantia_id', $docActual?->id ?? '');

    $proveedorInicial = old('garantia_proveedor', $docActual?->proveedor ?? '');
    $codigoInicial = old('garantia_codigo_factura', $docActual?->codigo_factura ?? '');
    $fechaInicial = old('garantia_fecha_vencimiento', $bien?->garantia_fecha_vencimiento_efectiva?->format('Y-m-d') ?? '');
@endphp

@once
    <script>
        window.invecGarantiaFormSection = function (cfg) {
            return {
                esEdicion: Boolean(cfg.esEdicion),
                tieneGarantia: Boolean(cfg.tieneGarantia),
                modo: cfg.modo || 'nueva',
                documentos: Array.isArray(cfg.documentos) ? cfg.documentos : [],
                proveedores: Array.isArray(cfg.proveedores) ? cfg.proveedores : [],
                proveedorAbierto: false,
                busquedaFactura: '',
                docSeleccionadoId: cfg.docSeleccionadoId ? Number(cfg.docSeleccionadoId) : null,
                tienePdfActual: Boolean(cfg.tienePdfActual),
                totalBienesActual: Number(cfg.totalBienesActual || 0),
                origProveedor: cfg.origProveedor || '',
                origCodigo: cfg.origCodigo || '',
                origFecha: cfg.origFecha || '',
                proveedor: cfg.proveedor || '',
                codigoFactura: cfg.codigoFactura || '',
                fechaVencimiento: cfg.fechaVencimiento || '',
                archivoSeleccionado: false,
                alcanceEdicion: cfg.alcanceEdicion || 'lote',
                alcanceConfirmado: false,
                validarArchivoPdf(event) {
                    const input = event.target;
                    const file = input.files && input.files[0] ? input.files[0] : null;
                    if (!file) {
                        this.archivoSeleccionado = false;
                        return;
                    }

                    const maxBytes = 25 * 1024 * 1024;
                    const esPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');

                    if (!esPdf) {
                        input.value = '';
                        this.archivoSeleccionado = false;
                        if (typeof window.Swal !== 'undefined') {
                            window.Swal.fire({
                                icon: 'error',
                                title: 'Formato no permitido',
                                text: 'El comprobante de garantía debe ser únicamente un archivo en formato PDF.',
                                confirmButtonText: 'Entendido',
                                confirmButtonColor: '#031940',
                            });
                        } else {
                            window.alert('El comprobante de garantía debe ser un archivo en formato PDF.');
                        }
                        return;
                    }

                    if (file.size > maxBytes) {
                        const mb = (file.size / (1024 * 1024)).toFixed(1);
                        input.value = '';
                        this.archivoSeleccionado = false;
                        if (typeof window.Swal !== 'undefined') {
                            window.Swal.fire({
                                icon: 'warning',
                                title: 'Archivo PDF demasiado pesado',
                                text: `El archivo seleccionado pesa ${mb} MB y supera el límite permitido de 25 MB. Comprimí el PDF o reducí la resolución del escaneo e intentá de nuevo.`,
                                confirmButtonText: 'Entendido',
                                confirmButtonColor: '#031940',
                            });
                        } else {
                            window.alert(`El archivo pesa ${mb} MB y supera el límite máximo de 25 MB.`);
                        }
                        return;
                    }

                    this.archivoSeleccionado = true;
                },
                normalizar(txt) {
                    return String(txt || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
                },
                get proveedoresFiltrados() {
                    const q = this.normalizar(this.proveedor);
                    if (!q) return this.proveedores;
                    return this.proveedores.filter(p => this.normalizar(p).includes(q));
                },
                get proveedorCoincidenciaExacta() {
                    const q = this.normalizar(this.proveedor);
                    if (!q) return null;
                    return this.proveedores.find(p => this.normalizar(p) === q) || null;
                },
                seleccionarProveedor(p) {
                    this.proveedor = p;
                    this.proveedorAbierto = false;
                },
                onBlurProveedor() {
                    setTimeout(() => {
                        this.proveedorAbierto = false;
                        const exacto = this.proveedorCoincidenciaExacta;
                        if (exacto) {
                            this.proveedor = exacto;
                        } else if (this.proveedor) {
                            this.proveedor = this.proveedor.trim().replace(/\s+/g, ' ');
                        }
                    }, 180);
                },
                get documentosFiltrados() {
                    const q = this.normalizar(this.busquedaFactura);
                    if (!q) return this.documentos;
                    return this.documentos.filter(d => {
                        if (this.normalizar(d.codigo_factura).includes(q)) return true;
                        if (this.normalizar(d.proveedor).includes(q)) return true;
                        if (Array.isArray(d.bienes)) {
                            return d.bienes.some(b =>
                                this.normalizar(b.etiqueta).includes(q) || this.normalizar(b.nombre).includes(q)
                            );
                        }
                        return false;
                    });
                },
                normalizarCodigo(txt) {
                    return String(txt || '').trim().replace(/\s+/g, ' ').toLowerCase();
                },
                seleccionarFacturaExistente(doc) {
                    const cambioDoc = Number(this.docSeleccionadoId) !== Number(doc.id);
                    this.docSeleccionadoId = doc.id;
                    if (cambioDoc || !this.fechaVencimiento) {
                        this.fechaVencimiento = doc.fecha_vencimiento || '';
                    }
                },
                get docSeleccionado() {
                    if (!this.docSeleccionadoId) return null;
                    return this.documentos.find(d => d.id === Number(this.docSeleccionadoId)) || null;
                },
                get huboCambioEnLote() {
                    if (!this.esEdicion || !this.tieneGarantia || this.modo !== 'nueva' || this.totalBienesActual <= 1) {
                        return false;
                    }
                    // Solo dispara modal de lote si cambian datos propios de la factura (Proveedor, Código o PDF).
                    // Cambiar únicamente la fecha de vencimiento aplica directo solo a este bien.
                    return this.proveedor.trim() !== this.origProveedor.trim()
                        || this.normalizarCodigo(this.codigoFactura) !== this.normalizarCodigo(this.origCodigo)
                        || this.archivoSeleccionado;
                },
                validarSeparacionIndividual() {
                    if (this.normalizarCodigo(this.codigoFactura) === this.normalizarCodigo(this.origCodigo)) {
                        const msg = 'El código de factura actual ya pertenece a la factura compartida del grupo. Para separar este bien a una factura individual, debés ingresar un código de factura diferente.';
                        if (typeof window.Swal !== 'undefined') {
                            window.Swal.fire({
                                icon: 'warning',
                                title: 'Debés cambiar el código de factura',
                                text: msg,
                                confirmButtonText: 'Ir al código de factura',
                                confirmButtonColor: '#031940',
                            }).then(() => {
                                const el = document.getElementById('garantia_codigo_factura');
                                if (el) { el.focus(); el.select(); }
                            });
                        } else {
                            window.alert(msg);
                        }
                        return false;
                    }

                    if (!this.archivoSeleccionado) {
                        const msg = 'Para separar este bien a una factura individual nueva, debés adjuntar el archivo PDF correspondiente a esa nueva factura.';
                        if (typeof window.Swal !== 'undefined') {
                            window.Swal.fire({
                                icon: 'warning',
                                title: 'Adjuntá el PDF de la nueva factura',
                                text: msg,
                                confirmButtonText: 'Seleccionar PDF',
                                confirmButtonColor: '#031940',
                            }).then(() => {
                                const el = document.getElementById('garantia_pdf');
                                if (el) el.focus();
                            });
                        } else {
                            window.alert(msg);
                        }
                        return false;
                    }

                    return true;
                },
                init() {
                    const form = this.$el.closest('form');
                    if (!form) return;

                    form.addEventListener('submit', (event) => {
                        if (!this.huboCambioEnLote || this.alcanceConfirmado) {
                            return;
                        }

                        event.preventDefault();

                        if (typeof window.Swal === 'undefined') {
                            const aplicarTodos = window.confirm(
                                `Esta factura está vinculada a ${this.totalBienesActual} bienes en total.\n\nAceptar: aplicar el cambio a todo el lote.\nCancelar: crear una factura individual solo para este bien.`
                            );
                            if (!aplicarTodos && !this.validarSeparacionIndividual()) {
                                return;
                            }
                            this.alcanceEdicion = aplicarTodos ? 'lote' : 'individual';
                            this.alcanceConfirmado = true;
                            this.$nextTick(() => form.submit());
                            return;
                        }

                        window.Swal.fire({
                            icon: 'question',
                            title: 'Factura compartida por varios bienes',
                            html: `
                                <div class="text-left text-xs text-gray-600 space-y-2.5 mt-1">
                                    <p>Esta factura está vinculada actualmente a <strong class="text-brand-navy">${this.totalBienesActual} bienes</strong> en total.</p>
                                    <p>¿Cómo deseás aplicar los cambios realizados en la factura?</p>
                                    <ul class="list-disc list-inside space-y-1 text-[11px] text-gray-500">
                                        <li><strong>Aplicar a todo el lote:</strong> actualiza proveedor, código y/o PDF para los ${this.totalBienesActual} bienes vinculados (respetando la fecha de vencimiento de cada bien).</li>
                                        <li><strong>Solo para este bien:</strong> saca este bien del grupo para crearle su propia factura (requiere código de factura distinto y PDF nuevo).</li>
                                    </ul>
                                </div>
                            `,
                            showDenyButton: true,
                            showCancelButton: true,
                            confirmButtonText: `Aplicar a todo el lote (${this.totalBienesActual})`,
                            denyButtonText: 'Solo para este bien (individual)',
                            cancelButtonText: 'Cancelar',
                            confirmButtonColor: '#031940',
                            denyButtonColor: '#b45309',
                            cancelButtonColor: '#6b7280',
                        }).then((result) => {
                            if (result.isConfirmed) {
                                this.alcanceEdicion = 'lote';
                                this.alcanceConfirmado = true;
                                this.$nextTick(() => form.submit());
                            } else if (result.isDenied) {
                                if (!this.validarSeparacionIndividual()) {
                                    return;
                                }
                                this.alcanceEdicion = 'individual';
                                this.alcanceConfirmado = true;
                                this.$nextTick(() => form.submit());
                            }
                        });
                    });
                }
            };
        };
    </script>
@endonce

@php
    $garantiaConfigJs = [
        'esEdicion' => $esEdicion,
        'tieneGarantia' => $tieneGarantiaInicial,
        'modo' => $modoInicial,
        'documentos' => $documentosGarantia,
        'proveedores' => $proveedoresDisponibles,
        'docSeleccionadoId' => $docSeleccionadoInicial ? (int) $docSeleccionadoInicial : null,
        'tienePdfActual' => $docActual !== null,
        'totalBienesActual' => $totalBienesActual,
        'origProveedor' => $docActual?->proveedor ?? '',
        'origCodigo' => $docActual?->codigo_factura ?? '',
        'origFecha' => $docActual?->fecha_vencimiento?->format('Y-m-d') ?? '',
        'proveedor' => $proveedorInicial,
        'codigoFactura' => $codigoInicial,
        'fechaVencimiento' => $fechaInicial,
        'alcanceEdicion' => old('alcance_edicion_garantia', 'lote'),
    ];
@endphp

<div
    x-data="window.invecGarantiaFormSection(@js($garantiaConfigJs))"
    class="rounded-xl border border-gray-200 bg-gray-50/70 p-4 sm:p-5 space-y-4"
>
    <input type="hidden" name="alcance_edicion_garantia" :value="alcanceEdicion">

    <!-- Checkbox principal -->
    <label for="tiene_garantia" class="flex items-start gap-3 cursor-pointer">
        <input type="checkbox" name="tiene_garantia" id="tiene_garantia" value="1"
            x-model="tieneGarantia"
            class="mt-0.5 rounded border-gray-300 text-brand-navy focus:ring-brand-gold cursor-pointer">
        <span class="text-sm">
            <span class="font-semibold text-brand-navy flex items-center gap-1.5">
                <i class="fas fa-shield-alt text-emerald-600 text-xs" aria-hidden="true"></i>
                <span>¿Este bien cuenta con garantía?</span>
            </span>
            <span class="text-xs text-gray-500 block mt-0.5">
                Marcá esta opción para registrar la fecha de vencimiento, proveedor, código de factura y respaldo PDF (o vincular una factura ya registrada).
            </span>
        </span>
    </label>

    <!-- Panel desplegable de Garantía -->
    <div x-show="tieneGarantia" x-cloak x-transition class="space-y-4 pt-3 border-t border-gray-200">
        <!-- Selector de modo: Nueva vs Reutilizar existente -->
        <div class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="garantia_modo" :value="modo">
            <button type="button" @click="modo = 'nueva'"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border transition cursor-pointer"
                :class="modo === 'nueva'
                    ? 'bg-brand-navy text-white border-brand-navy shadow-sm'
                    : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'">
                <i class="fas fa-file-upload text-[11px]" aria-hidden="true"></i>
                <span x-text="tienePdfActual ? 'Editar garantía / factura actual' : 'Registrar nueva factura'"></span>
            </button>

            <button type="button" @click="modo = 'existente'" x-show="documentos.length > 0"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border transition cursor-pointer"
                :class="modo === 'existente'
                    ? 'bg-brand-navy text-white border-brand-navy shadow-sm'
                    : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'">
                <i class="fas fa-link text-[11px]" aria-hidden="true"></i>
                <span>Reutilizar factura ya registrada (<span x-text="documentos.length"></span>)</span>
            </button>
        </div>

        <!-- MODO 1: Nueva factura / Editar actual -->
        <div x-show="modo === 'nueva'" class="space-y-4">
            @if ($totalBienesActual > 1)
                <div class="rounded-lg bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-xs text-amber-900 flex items-start gap-2">
                    <i class="fas fa-layer-group text-amber-600 mt-0.5 shrink-0" aria-hidden="true"></i>
                    <span>
                        Esta factura está compartida con <strong>{{ $totalBienesActual }} bienes</strong> en total. Si solo cambiás la <strong>fecha de vencimiento</strong>, se guardará únicamente para este bien; si modificás proveedor, código o PDF, podrás elegir si aplicar a todo el lote o crear una factura individual.
                    </span>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Proveedor (buscador + crear nuevo al vuelo, igual que Marcas) -->
                <div class="relative">
                    <label for="garantia_proveedor" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                        Proveedor <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="text" name="garantia_proveedor" id="garantia_proveedor"
                            x-model="proveedor"
                            @focus="proveedorAbierto = true"
                            @input="proveedorAbierto = true"
                            @blur="onBlurProveedor()"
                            @keydown.escape="proveedorAbierto = false"
                            autocomplete="off"
                            :required="tieneGarantia && modo === 'nueva'"
                            placeholder="Ej. Jetstereo, Sycom, Acosa..."
                            class="block w-full rounded-lg border-gray-300 pr-10 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold bg-white @error('garantia_proveedor') border-red-500 @enderror">

                        <button type="button" @mousedown.prevent @click="proveedorAbierto = !proveedorAbierto" tabindex="-1"
                            class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-gray-400 hover:text-gray-600 focus:outline-none cursor-pointer">
                            <i class="fas fa-chevron-down text-xs transition-transform duration-150" :class="proveedorAbierto ? 'rotate-180' : ''" aria-hidden="true"></i>
                        </button>
                    </div>

                    <!-- Dropdown de proveedores -->
                    <div x-show="proveedorAbierto" x-cloak
                        @mousedown.outside="proveedorAbierto = false"
                        class="absolute z-30 mt-1 w-full bg-white rounded-lg shadow-lg border border-gray-200 max-h-56 overflow-y-auto text-sm divide-y divide-gray-100">
                        <div class="py-1">
                            <template x-for="prov in proveedoresFiltrados" :key="prov">
                                <button type="button"
                                    @click="seleccionarProveedor(prov)"
                                    class="w-full text-left px-3 py-1.5 hover:bg-amber-50 hover:text-brand-navy flex items-center justify-between text-gray-700 transition-colors cursor-pointer">
                                    <span x-text="prov"></span>
                                    <span x-show="normalizar(proveedor) === normalizar(prov)" class="text-amber-600 font-bold text-xs">✓</span>
                                </button>
                            </template>
                            <template x-if="proveedoresFiltrados.length === 0">
                                <div class="px-3 py-2 text-xs text-gray-500 italic">
                                    <span x-show="proveedores.length === 0">Aún no hay proveedores registrados. Escribí el nombre para crearlo.</span>
                                    <span x-show="proveedores.length > 0">No se encontraron proveedores con "<span x-text="proveedor"></span>".</span>
                                </div>
                            </template>
                        </div>

                        <template x-if="(proveedor || '').trim() !== '' && !proveedorCoincidenciaExacta">
                            <div class="p-1.5 bg-gray-50">
                                <button type="button"
                                    @click="seleccionarProveedor((proveedor || '').trim().replace(/\s+/g, ' '))"
                                    class="w-full text-left px-2 py-1.5 rounded text-xs font-semibold text-brand-navy hover:bg-amber-100 flex items-center gap-1.5 cursor-pointer">
                                    <i class="fas fa-plus-circle text-amber-600" aria-hidden="true"></i>
                                    <span>Usar "<strong x-text="(proveedor || '').trim().replace(/\s+/g, ' ')"></strong>" como proveedor nuevo</span>
                                </button>
                            </div>
                        </template>
                    </div>

                    @error('garantia_proveedor')
                        <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Código / Referencia de factura -->
                <div>
                    <label for="garantia_codigo_factura" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                        Código / Referencia de Factura <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="garantia_codigo_factura" id="garantia_codigo_factura"
                        x-model="codigoFactura"
                        :required="tieneGarantia && modo === 'nueva'"
                        placeholder="Ej. 001-001-01-00012345"
                        class="block w-full rounded-lg border-gray-300 font-mono text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold @error('garantia_codigo_factura') border-red-500 @enderror">
                    @error('garantia_codigo_factura')
                        <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Fecha de vencimiento (individual para este bien) -->
                <div>
                    <label for="garantia_fecha_vencimiento" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                        Vencimiento de Garantía (este bien) <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="garantia_fecha_vencimiento" id="garantia_fecha_vencimiento"
                        x-model="fechaVencimiento"
                        :disabled="!(tieneGarantia && modo === 'nueva')"
                        :required="tieneGarantia && modo === 'nueva'"
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold @error('garantia_fecha_vencimiento') border-red-500 @enderror">
                    @error('garantia_fecha_vencimiento')
                        <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Archivo PDF -->
                <div>
                    <label for="garantia_pdf" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                        Comprobante / Factura (PDF)
                        <span x-show="!tienePdfActual" class="text-red-500">*</span>
                        <span x-show="tienePdfActual" class="text-[11px] font-normal text-gray-500 normal-case">(opcional para reemplazar)</span>
                    </label>
                    <input type="file" name="garantia_pdf" id="garantia_pdf"
                        accept="application/pdf,.pdf"
                        :required="tieneGarantia && modo === 'nueva' && !tienePdfActual"
                        @change="validarArchivoPdf($event)"
                        class="block w-full text-xs text-gray-700 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-brand-navy-50 file:text-brand-navy hover:file:bg-brand-navy hover:file:text-white file:transition file:cursor-pointer rounded-lg border border-gray-300 bg-white shadow-sm">
                    <p class="mt-1 text-[11px] text-gray-500">Solo formato PDF, máximo 25 MB (almacenamiento privado).</p>
                    @error('garantia_pdf')
                        <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if ($docActual)
                <div class="rounded-lg bg-white border border-gray-200 px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2 min-w-0">
                        <i class="fas fa-file-pdf text-red-600 text-sm shrink-0" aria-hidden="true"></i>
                        <span class="truncate font-medium text-gray-700" title="{{ $docActual->nombre_original_pdf }}">
                            PDF actual: {{ $docActual->nombre_original_pdf }}
                        </span>
                    </div>
                    <a href="{{ route('garantias.pdf', $docActual->id) }}" target="_blank" rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-brand-navy-50 text-brand-navy font-semibold hover:bg-brand-navy hover:text-white transition shrink-0">
                        <i class="fas fa-external-link-alt text-[10px]" aria-hidden="true"></i>
                        <span>Ver PDF actual</span>
                    </a>
                </div>
            @endif
        </div>

        <!-- MODO 2: Reutilizar factura ya registrada -->
        <div x-show="modo === 'existente'" x-cloak class="space-y-3">
            <input type="hidden" name="documento_garantia_id" :value="modo === 'existente' ? (docSeleccionadoId || '') : ''">

            <!-- Buscador -->
            <div class="relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400 pointer-events-none">
                    <i class="fas fa-search text-xs" aria-hidden="true"></i>
                </span>
                <input type="text" x-model="busquedaFactura"
                    placeholder="Buscar por código de factura, proveedor o placa de bien..."
                    class="block w-full pl-9 pr-8 rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold bg-white">
                <button type="button" x-show="busquedaFactura" @click="busquedaFactura = ''"
                    class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-gray-400 hover:text-gray-600 cursor-pointer">
                    <i class="fas fa-times text-xs" aria-hidden="true"></i>
                </button>
            </div>

            <!-- Lista con scroll (~5 facturas visibles) -->
            <div style="max-height: 15.5rem;" class="overflow-y-auto rounded-lg border border-gray-200 bg-white divide-y divide-gray-100">
                <template x-if="documentosFiltrados.length === 0">
                    <div class="px-4 py-6 text-center text-xs text-gray-400 italic">
                        No se encontraron facturas registradas que coincidan con la búsqueda.
                    </div>
                </template>
                <template x-for="doc in documentosFiltrados" :key="doc.id">
                    <button type="button" @click="seleccionarFacturaExistente(doc)"
                        class="w-full text-left px-3.5 py-2.5 flex items-center justify-between gap-3 transition cursor-pointer"
                        :class="docSeleccionadoId === doc.id ? 'bg-blue-50/90 ring-1 ring-inset ring-blue-300' : 'hover:bg-amber-50/50'">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono text-xs font-bold text-brand-navy" x-text="doc.codigo_factura"></span>
                                <span class="text-xs text-gray-700 font-medium truncate" x-text="doc.proveedor"></span>
                            </div>
                            <div class="text-[11px] text-gray-500 mt-0.5 flex items-center gap-2 flex-wrap">
                                <span>Ref. vence: <strong x-text="doc.fecha_vencimiento_texto"></strong></span>
                                <span>·</span>
                                <span x-text="doc.total_bienes + (doc.total_bienes === 1 ? ' bien' : ' bienes')"></span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold"
                                :class="doc.estado === 'vigente'
                                    ? 'bg-emerald-50 text-emerald-700'
                                    : (doc.estado === 'por_vencer'
                                        ? 'bg-amber-50 text-amber-800'
                                        : (doc.estado === 'disponible' ? 'bg-blue-50 text-blue-700' : 'bg-gray-100 text-gray-500'))"
                                x-text="doc.estado === 'vigente' ? 'Vigente' : (doc.estado === 'por_vencer' ? 'Por vencer' : (doc.estado === 'disponible' ? 'Disponible' : 'Vencida'))"></span>
                            <span x-show="docSeleccionadoId === doc.id" class="text-blue-700 text-xs font-bold">✓</span>
                        </div>
                    </button>
                </template>
            </div>
            @error('documento_garantia_id')
                <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
            @enderror

            <!-- Fecha de vencimiento individual para este bien al reutilizar factura -->
            <div x-show="docSeleccionado" class="rounded-lg bg-white border border-gray-200 p-3.5">
                <label for="garantia_fecha_vencimiento_existente" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                    Vencimiento de Garantía para este bien <span class="text-red-500">*</span>
                </label>
                <input type="date" name="garantia_fecha_vencimiento" id="garantia_fecha_vencimiento_existente"
                    x-model="fechaVencimiento"
                    :disabled="!(tieneGarantia && modo === 'existente')"
                    :required="tieneGarantia && modo === 'existente'"
                    class="block w-full sm:w-64 rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold @error('garantia_fecha_vencimiento') border-red-500 @enderror">
                <p class="mt-1 text-[11px] text-gray-500">
                    Se prellena con la fecha base de la factura, pero podés cambiarla si este bien tiene un plazo distinto (ej. 6 meses vs 1 año).
                </p>
                @error('garantia_fecha_vencimiento')
                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tarjeta de resumen de la factura seleccionada -->
            <template x-if="docSeleccionado">
                <div class="rounded-xl border border-blue-200 bg-blue-50/60 p-3.5 space-y-2.5 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="font-bold text-brand-navy">
                                Factura <span class="font-mono" x-text="docSeleccionado.codigo_factura"></span> · <span x-text="docSeleccionado.proveedor"></span>
                            </p>
                            <p class="text-[11px] text-gray-600 mt-0.5">
                                Vencimiento base: <strong x-text="docSeleccionado.fecha_vencimiento_texto"></strong> (<span x-text="docSeleccionado.etiqueta_estado"></span>)
                            </p>
                        </div>
                        <a :href="docSeleccionado.url_pdf" target="_blank" rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-brand-navy text-white text-xs font-semibold shadow-sm hover:bg-brand-navy-700 transition shrink-0">
                            <i class="fas fa-file-pdf text-xs" aria-hidden="true"></i>
                            <span>Ver PDF</span>
                        </a>
                    </div>

                    <div class="pt-2 border-t border-blue-200/70">
                        <p class="text-[11px] font-semibold text-brand-navy mb-1.5">
                            Bienes vinculados actualmente (<span x-text="docSeleccionado.total_bienes"></span>):
                        </p>
                        <template x-if="docSeleccionado.bienes.length === 0">
                            <p class="text-[11px] text-gray-500 italic">Sin bienes vinculados todavía.</p>
                        </template>
                        <div style="max-height: 7.5rem;" class="overflow-y-auto space-y-1 pr-1">
                            <template x-for="(b, idx) in docSeleccionado.bienes" :key="idx">
                                <div class="flex items-center justify-between gap-2 bg-white/80 rounded-md px-2.5 py-1 border border-blue-100">
                                    <div class="min-w-0 truncate">
                                        <span class="font-mono text-[11px] font-semibold text-brand-navy" x-text="b.etiqueta"></span>
                                        <span class="text-[11px] text-gray-700 ml-1" x-text="b.nombre"></span>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <span x-show="b.vence" class="text-[10px] text-gray-500" x-text="'Vence ' + b.vence"></span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold"
                                            :class="b.tipo === 'Dispositivo' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800'"
                                            x-text="b.tipo"></span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
