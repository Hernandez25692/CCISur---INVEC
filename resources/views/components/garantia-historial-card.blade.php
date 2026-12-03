@props(['bien'])

@php
    $doc = $bien->documentoGarantia;
    $estadoBien = $bien->estado_garantia;
    $etiquetaEstadoBien = $bien->etiqueta_estado_garantia;
    $fechaVencBien = $bien->garantia_fecha_vencimiento_efectiva;
    $bienesLote = $doc ? $doc->bienesVinculadosResumen() : [];
    $otrosBienes = array_values(array_filter($bienesLote, function (array $b) use ($bien): bool {
        $tipoBien = $bien instanceof \App\Models\Mobiliario ? 'mobiliario' : 'dispositivo';

        return ! ($b['tipo'] === $tipoBien && $b['id'] === (int) $bien->id);
    }));
@endphp

@if ($doc || $bien->creadoPor)
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5 space-y-3" x-data="{ verLote: false }">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg {{ $doc ? ($estadoBien === 'vigente' ? 'bg-emerald-50 text-emerald-700' : ($estadoBien === 'por_vencer' ? 'bg-amber-50 text-amber-700' : 'bg-gray-100 text-gray-500')) : 'bg-gray-100 text-gray-500' }}">
                    <i class="fas fa-shield-alt text-sm" aria-hidden="true"></i>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-brand-navy">Garantía y Trazabilidad de Registro</h2>
                    @if ($bien->creadoPor)
                        <p class="text-[11px] text-gray-500">
                            Bien registrado por <strong class="text-gray-700">{{ $bien->creadoPor->name }}</strong>
                            @if ($bien->created_at)
                                el {{ $bien->created_at->format('d/m/Y h:i A') }}
                            @endif
                        </p>
                    @endif
                </div>
            </div>

            @if ($doc)
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold ring-1 ring-inset
                        {{ $estadoBien === 'vigente'
                            ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'
                            : ($estadoBien === 'por_vencer'
                                ? 'bg-amber-50 text-amber-800 ring-amber-500/30'
                                : 'bg-gray-100 text-gray-600 ring-gray-400/30') }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $estadoBien === 'vigente' ? 'bg-emerald-500' : ($estadoBien === 'por_vencer' ? 'bg-amber-500' : 'bg-gray-400') }}"></span>
                        {{ $etiquetaEstadoBien }}
                    </span>

                    <a href="{{ route('garantias.pdf', $doc->id) }}" target="_blank" rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-brand-navy text-white text-xs font-semibold shadow-sm hover:bg-brand-navy-700 transition">
                        <i class="fas fa-file-pdf text-xs" aria-hidden="true"></i>
                        <span>Ver Factura (PDF)</span>
                    </a>
                </div>
            @else
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-500">
                    Sin garantía registrada
                </span>
            @endif
        </div>

        @if ($doc)
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-gray-100 text-xs">
                <div class="rounded-lg bg-gray-50 px-3 py-2 border border-gray-100">
                    <span class="block text-[10px] font-semibold uppercase tracking-wider text-gray-400">Proveedor</span>
                    <span class="font-semibold text-brand-navy">{{ $doc->proveedor }}</span>
                </div>
                <div class="rounded-lg bg-gray-50 px-3 py-2 border border-gray-100">
                    <span class="block text-[10px] font-semibold uppercase tracking-wider text-gray-400">Código / Factura</span>
                    <span class="font-mono font-semibold text-brand-navy">{{ $doc->codigo_factura }}</span>
                </div>
                <div class="rounded-lg bg-gray-50 px-3 py-2 border border-gray-100">
                    <span class="block text-[10px] font-semibold uppercase tracking-wider text-gray-400">Vencimiento de este bien</span>
                    <span class="font-semibold text-brand-navy">{{ $fechaVencBien?->format('d/m/Y') ?? 'N/A' }}</span>
                </div>
            </div>

            <!-- Auditoría de garantía -->
            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-gray-500 pt-1">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                    @php
                        $quienRegistro = $bien->garantiaRegistradaPor ?? $doc->creadoPor;
                        $cuandoRegistro = $bien->garantia_registrada_at ?? $doc->created_at;
                        $quienActualizo = $bien->garantiaActualizadaPor ?? $doc->actualizadoPor;
                        $cuandoActualizo = $bien->garantia_actualizada_at ?? $doc->updated_at;
                    @endphp
                    @if ($quienRegistro)
                        <span>
                            <i class="fas fa-user-check text-gray-400 mr-1" aria-hidden="true"></i>
                            Garantía registrada por <strong class="text-gray-700">{{ $quienRegistro->name }}</strong>
                            @if ($cuandoRegistro)
                                ({{ $cuandoRegistro->format('d/m/Y h:i A') }})
                            @endif
                        </span>
                    @endif
                    @if ($quienActualizo && $cuandoActualizo && (! $cuandoRegistro || $cuandoActualizo->ne($cuandoRegistro)))
                        <span>
                            <i class="fas fa-user-edit text-gray-400 mr-1" aria-hidden="true"></i>
                            Última edición de garantía/PDF por <strong class="text-gray-700">{{ $quienActualizo->name }}</strong>
                            ({{ $cuandoActualizo->format('d/m/Y h:i A') }})
                        </span>
                    @endif
                </div>

                @if (! empty($otrosBienes))
                    <button type="button" @click="verLote = !verLote"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-blue-700 hover:text-blue-900 transition cursor-pointer">
                        <i class="fas fa-layer-group text-[11px]" aria-hidden="true"></i>
                        <span>Compartida con {{ count($otrosBienes) }} {{ count($otrosBienes) === 1 ? 'bien más' : 'bienes más' }}</span>
                        <i class="fas fa-chevron-down text-[10px] transition-transform" :class="verLote ? 'rotate-180' : ''" aria-hidden="true"></i>
                    </button>
                @endif
            </div>

            @if (! empty($otrosBienes))
                <div x-show="verLote" x-cloak x-transition class="pt-2 border-t border-gray-100">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                        @foreach ($otrosBienes as $ob)
                            <a href="{{ $ob['url'] }}"
                                class="flex items-center justify-between gap-2 px-3 py-1.5 rounded-lg bg-blue-50/50 hover:bg-blue-50 border border-blue-100 text-xs transition">
                                <span class="truncate">
                                    <span class="font-mono font-semibold text-brand-navy">{{ $ob['etiqueta'] }}</span>
                                    <span class="text-gray-700 ml-1">{{ $ob['nombre'] }}</span>
                                </span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold shrink-0 {{ $ob['tipo'] === 'dispositivo' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $ob['tipo_label'] }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif
    </div>
@endif
