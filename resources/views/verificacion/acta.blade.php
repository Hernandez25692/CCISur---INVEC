<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verificación Oficial de Acta — INVEC CCISUR</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-slate-100 text-slate-800 antialiased min-h-screen py-6 px-4">
    <div class="max-w-2xl mx-auto space-y-5">

        {{-- Encabezado institucional --}}
        <div class="bg-[#002855] text-white rounded-2xl shadow-md border-b-4 border-[#af9731] p-5 sm:p-6">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-widest text-[#e5cf75]">
                        Cámara de Comercio e Industrias del Sur (CCISUR)
                    </p>
                    <h1 class="text-lg sm:text-xl font-extrabold mt-0.5">
                        Verificación Oficial de Documento
                    </h1>
                    <p class="text-xs text-slate-300 mt-0.5">
                        Sistema Integrado de Control de Inventario (INVEC)
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-white/10 border border-[#af9731]/40 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6 text-[#e5cf75]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                </div>
            </div>
        </div>

        @if (! ($encontrado ?? false))
            {{-- Documento no encontrado --}}
            <div class="bg-white rounded-2xl shadow-sm border border-rose-200 p-6 sm:p-8 text-center space-y-3">
                <div class="w-14 h-14 mx-auto rounded-full bg-rose-50 text-rose-600 flex items-center justify-center">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <h2 class="text-lg font-bold text-rose-900">Documento no encontrado</h2>
                <p class="text-sm text-slate-600 max-w-md mx-auto">
                    El código QR escaneado no corresponde a ningún acta registrada en el sistema INVEC. Verifique que el enlace esté completo o consulte con Administración.
                </p>
            </div>
        @else
            {{-- Sello de estado en tiempo real --}}
            @php
                $bannerClases = match ($estadoBadge) {
                    'vigente' => 'bg-emerald-50 border-emerald-300 text-emerald-900',
                    'parcial' => 'bg-amber-50 border-amber-300 text-amber-900',
                    'concluida' => 'bg-slate-100 border-slate-300 text-slate-900',
                    default => 'bg-rose-50 border-rose-300 text-rose-900',
                };
                $pillClases = match ($estadoBadge) {
                    'vigente' => 'bg-emerald-600 text-white',
                    'parcial' => 'bg-amber-600 text-white',
                    'concluida' => 'bg-slate-700 text-white',
                    default => 'bg-rose-600 text-white',
                };
            @endphp

            <div class="rounded-2xl border p-4 sm:p-5 shadow-sm {{ $bannerClases }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold tracking-wide {{ $pillClases }}">
                        @if ($estadoBadge === 'anulada')
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        @else
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        @endif
                        {{ $estadoTitulo }}
                    </span>
                    <span class="font-mono text-xs font-bold opacity-85">{{ $correlativo }}</span>
                </div>
                <p class="text-xs sm:text-sm mt-2 leading-relaxed">
                    {{ $estadoDescripcion }}
                </p>
                @if ($estadoBadge === 'anulada' && (! empty($anuladoPor) || ! empty($motivoAnulacion)))
                    <div class="mt-3 pt-2.5 border-t border-rose-200/80 text-xs space-y-1">
                        @if (! empty($anuladoPor))
                            <p><span class="font-bold">Anulada por:</span> {{ $anuladoPor }}</p>
                        @endif
                        @if (! empty($motivoAnulacion))
                            <p><span class="font-bold">Motivo de anulación:</span> {{ $motivoAnulacion }}</p>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Ficha principal de respaldo --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-[#002855]">{{ $tituloDocumento }}</h2>
                    <span class="text-xs font-mono font-semibold text-slate-500">Emisión: {{ $fechaEmision }}</span>
                </div>

                <div class="p-5 space-y-5">
                    {{-- Datos generales --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                {{ $esAreaComun ? 'Ubicación / Espacio' : 'Custodio Institucional' }}
                            </p>
                            <p class="font-bold text-[#002855] text-sm mt-0.5">{{ $custodioNombre }}</p>
                            @if ($custodioCodigo || $custodioDniEnmascarado)
                                <p class="text-slate-500 font-mono mt-0.5">
                                    @if ($custodioCodigo) {{ $custodioCodigo }} @endif
                                    @if ($custodioCodigo && $custodioDniEnmascarado) &bull; @endif
                                    @if ($custodioDniEnmascarado) DNI: {{ $custodioDniEnmascarado }} @endif
                                </p>
                            @endif
                        </div>

                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Área y Sede</p>
                            <p class="font-semibold text-slate-800 mt-0.5">{{ $area }}</p>
                            <p class="text-slate-500 mt-0.5">Sede {{ $sede }}</p>
                        </div>

                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ $responsableInstitucionalLabel }}</p>
                            <p class="font-semibold text-slate-800 mt-0.5">{{ $responsableInstitucional }}</p>
                        </div>

                        @if ($actaOrigenCorrelativo)
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Acta de Asignación de Origen</p>
                                @if (! empty($actaOrigenUrl))
                                    <a href="{{ $actaOrigenUrl }}" class="inline-flex items-center gap-1 font-mono font-bold text-[#002855] hover:text-[#af9731] hover:underline mt-0.5 transition">
                                        <span>{{ $actaOrigenCorrelativo }}</span>
                                        <span class="text-[10px]">→</span>
                                    </a>
                                @else
                                    <p class="font-mono font-bold text-[#002855] mt-0.5">{{ $actaOrigenCorrelativo }}</p>
                                @endif
                            </div>
                        @else
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total de Bienes Amparados</p>
                                <p class="font-bold text-[#002855] mt-0.5">{{ count($bienes) }} {{ count($bienes) === 1 ? 'bien institucional' : 'bienes institucionales' }}</p>
                            </div>
                        @endif
                    </div>

                    {{-- Bienes amparados --}}
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#002855] mb-2.5">
                            Bienes Amparados en esta Acta ({{ count($bienes) }})
                        </h3>
                        <div class="space-y-2">
                            @foreach ($bienes as $b)
                                <div class="p-3 rounded-xl border border-slate-200 bg-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-slate-100 text-[#002855] border border-slate-200 whitespace-nowrap">
                                                {{ $b['etiqueta'] }}
                                            </span>
                                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded {{ $b['tipo'] === 'Dispositivo' ? 'bg-blue-50 text-blue-700' : 'bg-amber-50 text-amber-700' }}">
                                                {{ $b['tipo'] }}
                                            </span>
                                        </div>
                                        <p class="font-semibold text-slate-900 text-xs sm:text-sm mt-1">{{ $b['nombre'] }}</p>
                                        <p class="text-[11px] text-slate-500 mt-0.5">
                                            Estado: <span class="font-medium text-slate-700">{{ $b['estado_fisico'] }}</span>
                                            @if (! empty($b['destino']))
                                                &bull; Destino: <span class="font-medium text-slate-700">{{ $b['destino'] }}</span>
                                            @endif
                                        </p>
                                        @if (! empty($b['observaciones']))
                                            <p class="text-[11px] text-slate-600 mt-1 italic">
                                                Obs.: {{ $b['observaciones'] }}
                                            </p>
                                        @endif
                                    </div>

                                    <div class="shrink-0">
                                        @php
                                            $chipBien = match ($b['estado_custodia']) {
                                                'En custodia' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                                'Anulada' => 'bg-rose-50 text-rose-700 border-rose-200',
                                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                                            };
                                        @endphp
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $chipBien }}">
                                            {{ $b['estado_custodia'] }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Observaciones oficiales del acta --}}
                    @if (! empty($observacionesActa))
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                            <h3 class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                Observaciones del Acta
                            </h3>
                            <p class="text-xs text-slate-700 leading-relaxed">{{ $observacionesActa }}</p>
                        </div>
                    @endif

                    {{-- Resumen de Trazabilidad Técnica (si aplica en devolución) --}}
                    @if (! empty($resumenTecnico))
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 border-l-4 border-l-[#af9731]">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[#002855] mb-2">
                                Resumen de Trazabilidad Técnica en Custodia
                            </h3>
                            <ul class="space-y-1.5 text-xs text-slate-700">
                                @foreach ($resumenTecnico as $rt)
                                    <li>
                                        <span class="font-mono font-bold text-[#002855]">{{ $rt['etiqueta'] }}</span>
                                        ({{ $rt['nombre'] }}):
                                        @if ($rt['mantenimientos_resumen'])
                                            <span>{{ $rt['mantenimientos_resumen'] }}.</span>
                                        @endif
                                        @if (! empty($rt['cambios_hardware']))
                                            <span class="font-semibold text-slate-800">Hardware:</span>
                                            {{ implode(' · ', $rt['cambios_hardware']) }}.
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Pie de consulta --}}
            <div class="text-center text-[11px] text-slate-500 space-y-1 pt-1">
                <p>Verificación en tiempo real consultada el <strong>{{ $verificadoEn }}</strong>.</p>
                <p>Respaldo oficial emitido por el Sistema de Inventario CCISUR (INVEC).</p>
            </div>
        @endif
    </div>
</body>
</html>
