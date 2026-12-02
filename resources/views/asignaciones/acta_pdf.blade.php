<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acta de Entrega #{{ $asignacion->id }} - CCISUR</title>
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

        /* Encabezado fijo institucional */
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

        /* Pie de página con el membrete oficial intacto en la capa de fondo */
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

        /* Tablas y secciones compactas y ejecutivas */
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

        /* Tabla de detalle del activo */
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

        /* Cláusula de responsabilidad */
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

        /* Sección de Firmas */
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

    <!-- Encabezado Membretado Oficial -->
    <div class="header-fixed">
        @if ($headerBase64)
            <img src="{{ $headerBase64 }}" alt="Encabezado Oficial CCISUR">
        @endif
    </div>

    <!-- Pie de Página Oficial (Imagen original limpia: franja + curvas doradas en fondo) -->
    <div class="footer-fixed">
        @if ($footerBase64)
            <img src="{{ $footerBase64 }}" alt="Pie de Página Oficial CCISUR">
        @endif
    </div>

    <!-- Título y Encabezado del Acta -->
    <div class="doc-header">
        <table class="header-layout">
            <tr>
                <td style="text-align: center;">
                    <h1 class="doc-title">Acta de Entrega y Recepción de Bienes</h1>
                    <h2 class="doc-subtitle">Cámara de Comercio e Industrias del Sur (CCISUR)</h2>
                    <table class="doc-meta">
                        <tr>
                            <td style="text-align: left;">
                                <strong>Correlativo:</strong>
                                <span class="code-badge">ACT-INV-{{ $asignacion->fecha_entrega ? $asignacion->fecha_entrega->format('Y') : date('Y') }}-{{ str_pad($asignacion->id, 4, '0', STR_PAD_LEFT) }}</span>
                            </td>
                            <td style="text-align: center;">
                                <strong>Sede:</strong> {{ $asignacion->empleado->ubicacion ?? $item->ubicacion ?? 'Choluteca' }}
                            </td>
                            <td style="text-align: right;">
                                <strong>Fecha:</strong> {{ \Carbon\Carbon::parse($asignacion->fecha_entrega)->format('d/m/Y') }}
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

    <!-- 1. Datos del Colaborador o Área Común -->
    @if ($asignacion->es_area_comun)
        <div class="section-title">1. Información de Ubicación / Espacio Institucional</div>
        <table class="info-table">
            <tr>
                <th>Destino:</th>
                <td><strong>Área Común / Dependencia Institucional</strong></td>
                <th>Sede Institucional:</th>
                <td><strong>Sede {{ $item->ubicacion ?? 'Choluteca' }}</strong></td>
            </tr>
            <tr>
                <th>Área / Espacio:</th>
                <td>{{ $asignacion->area }}</td>
                <th>Fecha de Asignación:</th>
                <td>{{ \Carbon\Carbon::parse($asignacion->fecha_entrega)->format('d/m/Y') }}</td>
            </tr>
        </table>
    @else
        <div class="section-title">1. Información del Colaborador (Receptor)</div>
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
                <th>Fecha de Entrega:</th>
                <td>{{ \Carbon\Carbon::parse($asignacion->fecha_entrega)->format('d/m/Y') }}</td>
            </tr>
        </table>
    @endif

    <!-- 2. Detalle de los Bienes Asignados -->
    <div class="section-title">2. Descripción y Detalle {{ $asignacion->detalles->count() > 1 ? 'de los Bienes Asignados' : 'del Bien Asignado' }}</div>
    <table class="item-table">
        <thead>
            <tr>
                @if ($asignacion->detalles->count() > 1)
                    <th style="width: 4%; text-align: center;">#</th>
                @endif
                <th style="width: {{ $asignacion->detalles->count() > 1 ? '16%' : '18%' }};">Código / Placa</th>
                <th style="width: {{ $asignacion->detalles->count() > 1 ? '34%' : '36%' }};">Nombre / Descripción</th>
                <th style="width: 13%;">Tipo / Categoría</th>
                <th style="width: 19%;">Marca / Serie</th>
                <th style="width: 14%;">Estado</th>
            </tr>
        </thead>
        <tbody>
            @if ($asignacion->detalles->isNotEmpty())
                @foreach ($asignacion->detalles as $idx => $det)
                    @php
                        $b = $det->bien;
                        $serieInfo = ($det->tipo === 'dispositivo' && $b)
                            ? trim(($b->marca ? $b->marca.' ' : '').($b->modelo ? $b->modelo.' ' : '').(!empty($b->n_serie) ? 'S/N: '.$b->n_serie : ''))
                            : '---';
                        $specs = ($det->tipo === 'dispositivo' && $b) ? $b->especificaciones_texto : null;
                    @endphp
                    <tr>
                        @if ($asignacion->detalles->count() > 1)
                            <td style="text-align: center; font-weight: bold;">{{ $idx + 1 }}</td>
                        @endif
                        <td><strong>{{ $b?->etiqueta ?? 'S/E' }}</strong></td>
                        <td>
                            <strong>{{ $b?->nombre ?? 'N/A' }}</strong>
                            @if (!empty($specs))
                                <div style="font-size: 8px; color: #475569; margin-top: 2px; line-height: 1.25;">
                                    <span style="font-weight: bold; color: #1e293b;">Esp:</span> {{ $specs }}
                                </div>
                            @endif
                        </td>
                        <td>{{ ucfirst($det->tipo) }}</td>
                        <td style="font-size: 8.5px;">{{ $serieInfo ?: '---' }}</td>
                        <td>{{ $det->estado_entregado ?? 'Buen estado' }}</td>
                    </tr>
                @endforeach
            @else
                @php
                    $singleSpecs = ($asignacion->tipo === 'dispositivo' && $item) ? $item->especificaciones_texto : null;
                @endphp
                <tr>
                    <td><strong>{{ $item->etiqueta ?? 'S/E' }}</strong></td>
                    <td>
                        <strong>{{ $item->nombre ?? 'N/A' }}</strong>
                        @if (!empty($singleSpecs))
                            <div style="font-size: 8px; color: #475569; margin-top: 2px; line-height: 1.25;">
                                <span style="font-weight: bold; color: #1e293b;">Esp:</span> {{ $singleSpecs }}
                            </div>
                        @endif
                    </td>
                    <td>{{ ucfirst($asignacion->tipo) }} {{ isset($item->tipo) ? '('.$item->tipo.')' : '' }}</td>
                    <td style="font-size: 8.5px;">{{ trim(($item->marca ?? '').' '.($item->modelo ?? '').' '.(!empty($item->n_serie) ? 'S/N: '.$item->n_serie : '')) ?: '---' }}</td>
                    <td>{{ $item->estado ?? 'Buen estado' }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    @php
        $esPlural = $asignacion->detalles->count() > 1;
        if ($esPlural) {
            $observacionPorDefecto = $asignacion->es_area_comun
                ? 'Los bienes se entregan en óptimas condiciones para su uso institucional en el espacio asignado.'
                : 'Los bienes se entregan en óptimas condiciones para el desempeño de sus labores ordinarias.';
        } else {
            $observacionPorDefecto = $asignacion->es_area_comun
                ? 'El bien se entrega en óptimas condiciones para su uso institucional en el espacio asignado.'
                : 'El bien se entrega en óptimas condiciones para el desempeño de sus labores ordinarias.';
        }
    @endphp

    <!-- Observaciones si existen -->
    <div class="section-title">3. Observaciones del Registro</div>
    <table class="info-table">
        <tr>
            <th style="width: 25%;">Observaciones:</th>
            <td>{{ !empty($asignacion->observaciones_pdf) ? $asignacion->observaciones_pdf : $observacionPorDefecto }}</td>
        </tr>
    </table>

    <!-- Cláusula de Responsabilidad y Firmas -->
    <div class="keep-together">
        <div class="clause-box">
            <strong>Términos de Responsabilidad y Custodia:</strong>
            @if ($esPlural)
                Por medio de la presente, el colaborador abajo firmante certifica haber recibido a su entera satisfacción los bienes institucionales detallados en este documento. Se compromete a destinarlos exclusivamente al cumplimiento de las funciones encomendadas por la Cámara de Comercio e Industrias del Sur (CCISUR), asumiendo la responsabilidad directa de su cuidado, custodia y buen uso, debiendo reportar inmediatamente cualquier deterioro o extravío. Asimismo, acepta la obligación de restituir los activos al momento de que le sean solicitados o al término de su relación laboral.
            @else
                Por medio de la presente, el colaborador abajo firmante certifica haber recibido a su entera satisfacción el bien institucional detallado en este documento. Se compromete a destinarlo exclusivamente al cumplimiento de las funciones encomendadas por la Cámara de Comercio e Industrias del Sur (CCISUR), asumiendo la responsabilidad directa de su cuidado, custodia y buen uso, debiendo reportar inmediatamente cualquier deterioro o extravío. Asimismo, acepta la obligación de restituir el activo al momento de que le sea solicitado o al término de su relación laboral.
            @endif
        </div>

        <!-- Sección de Firmas Formales -->
        <table class="signatures-table">
            <tr>
                <td>
                    <div style="height: 55px;"></div>
                    <div class="signature-line"></div>
                    <p class="signature-name">{{ $asignacion->entregado_por ?? 'Administración' }}</p>
                    <p class="signature-role">Entregado por / Control de Bienes</p>
                    <p class="signature-role">CCISUR</p>
                </td>
                <td>
                    <div style="height: 55px;"></div>
                    <div class="signature-line"></div>
                    @if ($asignacion->es_area_comun)
                        <p class="signature-name">{{ $asignacion->area }}</p>
                        <p class="signature-role">Instalado / Destinado en Espacio</p>
                        <p class="signature-role">Área Común CCISUR</p>
                    @else
                        <p class="signature-name">{{ $asignacion->empleado->nombre_completo ?? 'Colaborador' }}</p>
                        <p class="signature-role">Recibí Conforme / Colaborador</p>
                        <p class="signature-role">Identidad: {{ $asignacion->empleado->identidad_formateada ?? $asignacion->empleado->identidad ?? '----------------' }}</p>
                    @endif
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
