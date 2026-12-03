@props(['bien'])

@php
    $doc = $bien?->documentoGarantia;
    $vigente = $bien && $doc && $bien->tieneGarantiaVigente();
    $venceTexto = $vigente ? ($bien->garantia_fecha_vencimiento_efectiva?->format('d/m/Y') ?? 'N/A') : '';
@endphp

@if ($vigente)
    @once
        <script>
            window.invecGarantiaTallerRadio = function (cfg) {
                return {
                    esGarantia: '1',
                    proveedor: cfg.proveedor || '',
                    vence: cfg.vence || '',
                    confirmadoTallerInterno: false,
                    sincronizarCampoProveedor() {
                        const form = this.$el.closest('form');
                        if (!form) return;
                        const input = form.querySelector('input[name="taller_proveedor"]');
                        if (!input) return;

                        if (this.esGarantia === '1') {
                            if (!input.value.trim() || input.dataset.autofilledGarantia === 'true') {
                                input.value = this.proveedor;
                                input.dataset.autofilledGarantia = 'true';
                            }
                        } else {
                            if (input.value.trim() === this.proveedor && input.dataset.autofilledGarantia === 'true') {
                                input.value = '';
                                delete input.dataset.autofilledGarantia;
                            }
                        }
                    },
                    init() {
                        this.$nextTick(() => this.sincronizarCampoProveedor());
                        this.$watch('esGarantia', () => this.sincronizarCampoProveedor());

                        const form = this.$el.closest('form');
                        if (!form) return;

                        form.addEventListener('submit', (event) => {
                            if (this.esGarantia === '1' || this.confirmadoTallerInterno) {
                                return;
                            }

                            event.preventDefault();

                            const mensajeTexto = `Este bien cuenta con garantía vigente hasta el ${this.vence} con ${this.proveedor}. Ingresarlo a taller normal podría anular la garantía del proveedor. ¿Deseás continuar de todas formas?`;

                            if (typeof window.Swal === 'undefined') {
                                if (window.confirm(mensajeTexto)) {
                                    this.confirmadoTallerInterno = true;
                                    this.$nextTick(() => form.submit());
                                }
                                return;
                            }

                            window.Swal.fire({
                                icon: 'warning',
                                title: 'Bien con garantía vigente',
                                text: mensajeTexto,
                                showCancelButton: true,
                                confirmButtonText: 'Sí, enviar a taller normal',
                                cancelButtonText: 'Cancelar',
                                confirmButtonColor: '#b45309',
                                cancelButtonColor: '#6b7280',
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    this.confirmadoTallerInterno = true;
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
        $radioCfgJs = [
            'proveedor' => (string) $doc->proveedor,
            'vence' => (string) $venceTexto,
        ];
    @endphp

    <div x-data="window.invecGarantiaTallerRadio(@js($radioCfgJs))"
        class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5 space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-xs font-bold text-emerald-900">
                <i class="fas fa-shield-alt text-emerald-600" aria-hidden="true"></i>
                <span>Garantía vigente hasta el {{ $venceTexto }}</span>
            </div>
            <a href="{{ route('garantias.pdf', $doc->id) }}" target="_blank" rel="noopener noreferrer"
                class="inline-flex items-center gap-1 text-[11px] font-semibold text-brand-navy hover:underline">
                <i class="fas fa-file-pdf text-red-600 text-[10px]" aria-hidden="true"></i>
                <span>Ver Factura ({{ $doc->codigo_factura }})</span>
            </a>
        </div>

        <p class="text-[11px] text-emerald-800">
            Elegí si este ingreso se gestionará por garantía con el proveedor o en taller normal:
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
            <label class="flex items-start gap-2.5 p-2.5 rounded-lg border cursor-pointer transition"
                :class="esGarantia === '1' ? 'bg-white border-emerald-500 ring-1 ring-emerald-500/40' : 'bg-white/70 border-gray-200 hover:bg-white'">
                <input type="radio" name="es_garantia_proveedor" value="1" x-model="esGarantia"
                    class="mt-0.5 text-emerald-600 focus:ring-emerald-500 cursor-pointer">
                <span>
                    <span class="font-semibold text-brand-navy block">Garantía con proveedor</span>
                    <span class="text-[11px] text-gray-500">Se asigna a <strong>{{ $doc->proveedor }}</strong> automáticamente.</span>
                </span>
            </label>

            <label class="flex items-start gap-2.5 p-2.5 rounded-lg border cursor-pointer transition"
                :class="esGarantia === '0' ? 'bg-white border-amber-500 ring-1 ring-amber-500/40' : 'bg-white/70 border-gray-200 hover:bg-white'">
                <input type="radio" name="es_garantia_proveedor" value="0" x-model="esGarantia"
                    class="mt-0.5 text-amber-600 focus:ring-amber-500 cursor-pointer">
                <span>
                    <span class="font-semibold text-brand-navy block">Taller interno / externo</span>
                    <span class="text-[11px] text-gray-500">Ingreso normal (requerirá confirmación).</span>
                </span>
            </label>
        </div>
    </div>
@endif
