<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acta de Devolución {{ $correlativo }} - CCISUR</title>
    @php
        $headerPath = public_path('Logo/membrete_header.jpg');
        $headerBase64 = file_exists($headerPath) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($headerPath)) : null;

        $footerPath = public_path('Logo/membrete_footer.jpg');
        $footerBase64 = file_exists($footerPath) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($footerPath)) : null;
    @endphp
    <style>
        @page {
            margin: 100px 45px 65px 45px;
            size: letter portrait;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10.5px;
            color: #1f2937;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }

        .header-fixed {
            position: fixed;
            top: -100px;
            left: -45px;
            right: -45px;
            height: 90px;
            text-align: center;
            z-index: 100;
        }

        .header-fixed img {
            width: 100%;
            height: auto;
            display: block;
        }

        .footer-fixed {
            position: fixed;
            bottom: -65px;
            left: -45px;
            right: -45px;
            z-index: -1000;
            text-align: center;
        }

        .footer-fixed img {
            width: 100%;
            height: auto;
            display: block;
        }

        .doc-header {
            text-align: center;
            margin-bottom: 12px;
            padding-bottom: 6px;
            border-bottom: 2px solid #af9731;
        }

        .doc-title {
            font-size: 13px;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0 0 3px 0;
        }

        .doc-subtitle {
            font-size: 10.5px;
            font-weight: 600;
            color: #af9731;
            text-transform: uppercase;
            margin: 0 0 4px 0;
        }

        .doc-meta {
            width: 100%;
            margin-top: 4px;
        }

        .doc-meta td {
            font-size: 9.5px;
            color: #4b5563;
        }

        .doc-meta .code-badge {
            font-weight: bold;
            color: #0f172a;
        }

        .section-title {
            font-size: 10px;
            font-weight: bold;
            color: #0f172a;
            background-color: #f8fafc;
            border-left: 3px solid #af9731;
            padding: 3px 6px;
            margin-top: 10px;
            margin-bottom: 5px;
            text-transform: uppercase;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        .info-table th, 
        .info-table td {
            padding: 4px 7px;
            font-size: 10px;
            border: 1px solid #e2e8f0;
            vertical-align: middle;
        }

        .info-table th {
            background-color: #f1f5f9;
            color: #334155;
            font-weight: 600;
            text-align: left;
            width: 25%;
        }

        .info-table td {
            background-color: #ffffff;
            color: #0f172a;
        }

        .item-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        .item-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 9.5px;
            font-weight: 600;
            text-transform: uppercase;
            padding: 5px 7px;
            border: 1px solid #0f172a;
            text-align: left;
        }

        .item-table td {
            padding: 5px 7px;
            font-size: 9.5px;
            border: 1px solid #cbd5e1;
            background-color: #ffffff;
        }

        .clause-box {
            background-color: #fafaf9;
            border: 1px solid #e7e5e4;
            border-radius: 4px;
            padding: 7px 9px;
            font-size: 9px;
            color: #44403c;
            text-align: justify;
            line-height: 1.35;
            margin-top: 8px;
            margin-bottom: 10px;
        }

        .clause-box strong {
            color: #0f172a;
        }

        .signatures-table {
            width: 100%;
            margin-top: 55px;
            border-collapse: collapse;
        }

        .signatures-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 25px;
        }

        .signature-line {
            border-top: 1px solid #0f172a;
            width: 80%;
            margin: 0 auto 5px auto;
        }

        .signature-name {
            font-weight: bold;
            font-size: 10px;
            color: #0f172a;
            margin: 0;
        }

        .signature-role {
            font-size: 9px;
            color: #64748b;
            margin: 1px 0 0 0;
            text-transform: uppercase;
        }

        /* Paginación limpia para actas extensas */
        .item-table thead {
            display: table-header-group;
        }

        .item-table tr {
            page-break-inside: avoid;
        }

        .keep-together {
            page-break-inside: avoid;
        }

        /* Bloque compacto de QR en el encabezado */
        .header-layout {
            width: 100%;
            border-collapse: collapse;
        }

        .header-layout td {
            vertical-align: middle;
            padding: 0;
        }

        .qr-cell {
            width: 80px;
            text-align: center;
            padding-left: 8px !important;
        }

        .qr-box {
            display: inline-block;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 3px;
            background: #ffffff;
        }

        .qr-box img {
            display: block;
            width: 58px;
            height: 58px;
            margin: 0 auto;
        }

        .qr-caption {
            font-size: 6.5px;
            color: #475569;
            margin-top: 2px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            line-height: 1.1;
        }
    </style>
</head>
<body>

    <div class="header-fixed">
        @if ($headerBase64)
            <img src="{{ $headerBase64 }}" alt="Encabezado Oficial CCISUR">
        @endif
    </div>

    <div class="footer-fixed">
        @if ($footerBase64)
            <img src="{{ $footerBase64 }}" alt="Pie de Página Oficial CCISUR">
        @endif
    </div>

    <div class="doc-header">
        <table class="header-layout">
            <tr>
                <td style="text-align: center;">
                    <h1 class="doc-title">Acta Formal de Devolución y Recepción de Bienes</h1>
                    <h2 class="doc-subtitle">Cámara de Comercio e Industrias del Sur (CCISUR)</h2>
                    <table class="doc-meta">
                        <tr>
                            <td style="text-align: left;">
                                <strong>Correlativo:</strong>
                                <span class="code-badge">{{ $correlativo }}</span>
                            </td>
                            <td style="text-align: center;">
                                <strong>Sede:</strong> {{ $item->ubicacion ?? $asignacion->empleado->ubicacion ?? 'Choluteca' }}
                            </td>
                            <td style="text-align: right;">
                                <strong>Fecha:</strong> {{ $devolucion->fecha_devolucion ? $devolucion->fecha_devolucion->format('d/m/Y') : date('d/m/Y') }}
                            </td>
                        </tr>
                    </table>
                </td>
                @if (! empty($qrDataUri))
                    <td class="qr-cell">
                        <div class="qr-box">
                            <img src="{{ $qrDataUri }}" alt="QR de Verificación">
                            <div class="qr-caption">Verificar acta</div>
                        </div>
                    </td>
                @endif
            </tr>
        </table>
    </div>

    <!-- 1. Información del Colaborador o Área Común -->
    @if ($asignacion->es_area_comun)
        <div class="section-title">1. Información del Espacio Institucional / Área Común</div>
        <table class="info-table">
            <tr>
                <th>Origen:</th>
                <td><strong>Área Común / Dependencia Institucional</strong></td>
                <th>Sede Institucional:</th>
                <td><strong>Sede {{ $item->ubicacion ?? 'Choluteca' }}</strong></td>
            </tr>
            <tr>
                <th>Área / Espacio:</th>
                <td>{{ $asignacion->area }}</td>
                <th>Fecha de Recepción:</th>
                <td>{{ $devolucion->fecha_devolucion ? $devolucion->fecha_devolucion->format('d/m/Y') : date('d/m/Y') }}</td>
            </tr>
            <tr>
                <th>Recibido Por:</th>
                <td colspan="3">{{ $devolucion->recibido_por }} (Control de Bienes / Administración CCISUR)</td>
            </tr>
        </table>
    @else
        <div class="section-title">1. Información del Colaborador que Entrega</div>
        <table class="info-table">
            <tr>
                <th>Nombre Completo:</th>
                <td>{{ $asignacion->empleado->nombre_completo ?? 'N/A' }}</td>
                <th>Código de Empleado:</th>
                <td>{{ $asignacion->empleado->codigo ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Número de Identidad:</th>
                <td>{{ $asignacion->empleado->identidad_formateada ?? $asignacion->empleado->identidad ?? 'N/A' }}</td>
                <th>Área / Gerencia:</th>
                <td>{{ $asignacion->empleado->gerencia ?? $asignacion->area }}</td>
            </tr>
            <tr>
                <th>Sede Institucional:</th>
                <td><strong>Sede {{ $asignacion->empleado->ubicacion ?? $item->ubicacion ?? 'Choluteca' }}</strong></td>
                <th>Fecha de Devolución:</th>
                <td>{{ $devolucion->fecha_devolucion ? $devolucion->fecha_devolucion->format('d/m/Y') : date('d/m/Y') }}</td>
            </tr>
            <tr>
                <th>Recibido Por:</th>
                <td colspan="3">{{ $devolucion->recibido_por }} (Control de Bienes / Administración CCISUR)</td>
            </tr>
        </table>
    @endif

    <!-- 2. Detalle de los Bienes Devueltos -->
    <div class="section-title">2. Detalle {{ $devolucion->detalles->count() > 1 ? 'de los Bienes Devueltos' : 'del Bien Devuelto' }}</div>
    <table class="item-table">
        <thead>
            <tr>
                @if ($devolucion->detalles->count() > 1)
                    <th style="width: 5%; text-align: center;">#</th>
                @endif
                <th style="width: 17%;">Código / Placa</th>
                <th style="width: 27%;">Nombre / Descripción</th>
                <th style="width: 13%;">Tipo</th>
                <th style="width: 15%;">Estado Físico</th>
                <th style="width: 11%;">Destino</th>
                <th style="width: 12%;">Sede</th>
            </tr>
        </thead>
        <tbody>
            @if ($devolucion->detalles->isNotEmpty())
                @foreach ($devolucion->detalles as $idx => $det)
                    @php
                        $b = $det->bien;
                        $destinoTexto = match ($det->destino) {
                            'baja' => 'Baja',
                            'taller' => 'Taller',
                            default => 'Bodega',
                        };
                    @endphp
                    <tr>
                        @if ($devolucion->detalles->count() > 1)
                            <td style="text-align: center; font-weight: bold;">{{ $idx + 1 }}</td>
                        @endif
                        <td><strong>{{ $b?->etiqueta ?? 'S/E' }}</strong></td>
                        <td>
                            <strong>{{ $b?->nombre ?? 'N/A' }}</strong>
                            @if ($det->tipo === 'dispositivo' && $b && !empty($b->n_serie))
                                <br><span style="font-size: 8px; color: #64748b;">S/N: {{ $b->n_serie }}</span>
                            @endif
                            @if ($det->tipo === 'dispositivo' && $b && !empty($b->especificaciones_texto))
                                <div style="font-size: 8px; color: #475569; margin-top: 2px; line-height: 1.25;">
                                    <span style="font-weight: bold; color: #1e293b;">Esp:</span> {{ $b->especificaciones_texto }}
                                </div>
                            @endif
                        </td>
                        <td>{{ ucfirst($det->tipo) }}</td>
                        <td>
                            <strong>{{ $det->estado_devuelto }}</strong>
                            @if (! empty($det->estado_anterior))
                                <br><span style="font-size: 8px; color: #64748b;">(Prev: {{ $det->estado_anterior }})</span>
                            @endif
                        </td>
                        <td><strong>{{ $destinoTexto }}</strong></td>
                        <td>Sede {{ $b?->ubicacion ?? 'Choluteca' }}</td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td><strong>{{ $item->etiqueta ?? 'S/E' }}</strong></td>
                    <td>
                        <strong>{{ $item->nombre ?? 'N/A' }}</strong>
                        @if ($asignacion->tipo === 'dispositivo' && $item && !empty($item->especificaciones_texto))
                            <div style="font-size: 8px; color: #475569; margin-top: 2px; line-height: 1.25;">
                                <span style="font-weight: bold; color: #1e293b;">Esp:</span> {{ $item->especificaciones_texto }}
                            </div>
                        @endif
                    </td>
                    <td>{{ ucfirst($asignacion->tipo) }} {{ isset($item->tipo) ? '('.$item->tipo.')' : '' }}</td>
                    <td>
                        <strong>{{ $devolucion->estado_devuelto ?? $item->estado ?? 'Buen estado' }}</strong>
                        @if (! empty($devolucion->estado_anterior))
                            <br><span style="font-size: 8px; color: #64748b;">(Previo: {{ $devolucion->estado_anterior }})</span>
                        @endif
                    </td>
                    <td>Bodega</td>
                    <td>Sede {{ $item->ubicacion ?? 'Choluteca' }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    @if ($asignacion && $asignacion->totalEnCustodia() > 0)
    <div style="background-color: #fefce8; border: 1px solid #fef08a; border-left: 3px solid #ca8a04; border-radius: 3px; padding: 4px 7px; margin-top: -3px; margin-bottom: 6px; font-size: 8.5px; line-height: 1.3;">
        <strong style="color: #854d0e; text-transform: uppercase;">Constancia de Devolución Parcial:</strong>
        <span style="color: #713f12;">Esta acta ampara formalmente la restitución de {{ $devolucion->detalles->count() > 0 ? $devolucion->detalles->count() : 1 }} bien(es). El colaborador / espacio institucional mantiene en custodia activa {{ $asignacion->totalEnCustodia() }} bien(es) amparados en el acta original ACT-INV-{{ $asignacion->fecha_entrega ? $asignacion->fecha_entrega->format('Y') : date('Y') }}-{{ str_pad($asignacion->id, 4, '0', STR_PAD_LEFT) }}.</span>
    </div>
    @endif

    @if ($devolucion->detalles->count() <= 1 && $item && ($asignacion->tipo === 'dispositivo' || ($item instanceof \App\Models\Dispositivo)))
    <table class="info-table" style="margin-top: -5px;">
        <tr>
            <th style="width: 16%;">Marca:</th>
            <td style="width: 17%;">{{ $item->marca ?? '---' }}</td>
            <th style="width: 16%;">Modelo:</th>
            <td style="width: 17%;">{{ $item->modelo ?? '---' }}</td>
            <th style="width: 16%;">N° de Serie:</th>
            <td style="width: 18%;">{{ $item->n_serie ?? '---' }}</td>
        </tr>
        @if ($item->tiene_especificaciones)
        <tr>
            <th style="width: 16%;">Especificaciones:</th>
            <td colspan="5">{{ $item->especificaciones_texto }}</td>
        </tr>
        @endif
    </table>
    @elseif ($devolucion->detalles->count() <= 1 && $asignacion->tipo === 'mobiliario' && $item)
    <table class="info-table" style="margin-top: -5px;">
        <tr>
            <th style="width: 16%;">Material:</th>
            <td style="width: 17%;">{{ $item->material ?? '---' }}</td>
            <th style="width: 16%;">Color:</th>
            <td style="width: 17%;">{{ $item->color ?? '---' }}</td>
            <th style="width: 16%;">Ubicación Resguardo:</th>
            <td style="width: 18%;">{{ $item->ubicacion ?? 'Bodega Central' }}</td>
        </tr>
    </table>
    @endif

    @if (! empty($resumenTecnico))
    <div style="background-color: #f8fafc; border: 1px solid #cbd5e1; border-left: 3px solid #af9731; border-radius: 3px; padding: 5px 8px; margin-top: 2px; margin-bottom: 6px; font-size: 8px; line-height: 1.35; page-break-inside: avoid;">
        <strong style="color: #0f172a; text-transform: uppercase;">Resumen de Trazabilidad Técnica en Custodia:</strong>
        <ul style="margin: 2px 0 0 0; padding-left: 13px; color: #334155;">
            @foreach ($resumenTecnico as $rt)
                <li>
                    <strong>[{{ $rt['etiqueta'] }}]</strong> {{ $rt['nombre'] }}:
                    @if ($rt['mantenimientos_resumen'])
                        {{ $rt['mantenimientos_resumen'] }}.
                    @endif
                    @if (! empty($rt['cambios_hardware']))
                        <strong>Cambios de hardware:</strong> {{ implode(' · ', $rt['cambios_hardware']) }}.
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
    @endif

    @php
        $esPluralDev = $devolucion->detalles->count() > 1;
        if ($esPluralDev) {
            $destinosUnicos = $devolucion->detalles->pluck('destino')->filter()->unique()->values();
            if ($destinosUnicos->count() === 1 && $destinosUnicos->first() === 'baja') {
                $obsDevDefecto = 'Los bienes se reciben formalmente con averías físicas o fallas no reparables, procediendo a su desincorporación y pase al archivo de bajas.';
            } elseif ($destinosUnicos->count() === 1 && $destinosUnicos->first() === 'taller') {
                $obsDevDefecto = 'Los bienes se reciben formalmente para su respectiva inspección y revisión técnica en taller.';
            } elseif ($destinosUnicos->contains('baja') || $destinosUnicos->contains('taller')) {
                $obsDevDefecto = 'Los bienes se reciben formalmente en las instalaciones de CCISUR, quedando cada activo registrado según el estado físico y destino detallados en el cuadro anterior.';
            } else {
                $obsDevDefecto = 'Los bienes se reciben formalmente en las instalaciones de CCISUR a satisfacción de la administración sin novedades adicionales.';
            }
        } else {
            if ($devolucion->estado_devuelto === 'Dañado / Defectuoso') {
                $obsDevDefecto = 'El bien se recibe formalmente con averías físicas o fallas no reparables, procediendo a su desincorporación y pase al archivo de bajas.';
            } elseif ($devolucion->estado_devuelto === 'En reparación / En revisión') {
                $obsDevDefecto = 'El bien se recibe formalmente para su respectiva inspección y revisión técnica en taller.';
            } else {
                $obsDevDefecto = 'El bien se recibe formalmente en las instalaciones de CCISUR a satisfacción de la administración sin novedades adicionales.';
            }
        }
    @endphp

    <!-- 3. Observaciones de Recepción -->
    <div class="section-title">3. Observaciones y Evaluación de Entrega</div>
    <table class="info-table">
        <tr>
            <th style="width: 25%;">Observaciones:</th>
            <td>{{ !empty($devolucion->observaciones_pdf) ? $devolucion->observaciones_pdf : $obsDevDefecto }}</td>
        </tr>
    </table>

    <!-- 4. Constancia, Finiquito y Firmas -->
    <div class="keep-together">
        <div class="clause-box">
            <strong>Constancia de Recepción y Finiquito:</strong>
            @if ($esPluralDev)
                Por medio de la presente se hace constar que el custodio ha entregado formalmente a la Cámara de Comercio e Industrias del Sur (CCISUR) los bienes institucionales antes detallados, quedando plenamente liberado de la custodia material y responsabilidad directa sobre los mismos a partir de la fecha suscrita en este documento.
            @else
                Por medio de la presente se hace constar que el custodio ha entregado formalmente a la Cámara de Comercio e Industrias del Sur (CCISUR) el bien institucional antes detallado, quedando plenamente liberado de la custodia material y responsabilidad directa sobre el mismo a partir de la fecha suscrita en este documento.
            @endif
        </div>

        <!-- Firmas -->
        <table class="signatures-table">
            <tr>
                <td>
                    <div style="height: 55px;"></div>
                    <div class="signature-line"></div>
                    <p class="signature-name">{{ $devolucion->recibido_por ?? 'Administración' }}</p>
                    <p class="signature-role">Recibido por / Control de Bienes</p>
                    <p class="signature-role">CCISUR</p>
                </td>
                <td>
                    <div style="height: 55px;"></div>
                    <div class="signature-line"></div>
                    @if ($asignacion->es_area_comun)
                        <p class="signature-name">Responsable de Gerencia / Área</p>
                        <p class="signature-role">Entrega / {{ $asignacion->area }}</p>
                        <p class="signature-role">CCISUR</p>
                    @else
                        <p class="signature-name">{{ $asignacion->empleado->nombre_completo ?? 'Colaborador' }}</p>
                        <p class="signature-role">Entregué Conforme / Colaborador</p>
                        <p class="signature-role">DNI: {{ $asignacion->empleado->identidad_formateada ?? $asignacion->empleado->identidad ?? '----------------' }}</p>
                    @endif
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
