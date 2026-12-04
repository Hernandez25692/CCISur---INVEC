<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Bienes en Custodia Vigente - {{ $empleado->codigo }} - CCISUR</title>
    @php
        $headerPath = public_path('Logo/membrete_header.jpg');
        $headerBase64 = file_exists($headerPath) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($headerPath)) : null;

        $footerPath = public_path('Logo/membrete_footer.jpg');
        $footerBase64 = file_exists($footerPath) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($footerPath)) : null;

        $meses = [
            1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
            5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
            9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
        ];
        $ahora = now();
        $fechaLarga = $ahora->day . ' de ' . ($meses[(int) $ahora->month] ?? '') . ' de ' . $ahora->year;
        $totalGeneral = count($dispositivosVigentes) + count($mobiliarioVigente);
    @endphp
    <style>
        @page {
            margin: 105px 52px 72px 52px;
            size: letter portrait;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10pt;
            color: #111827;
            line-height: 1.42;
            margin: 0;
            padding: 0;
        }

        .header-fixed {
            position: fixed;
            top: -105px;
            left: -52px;
            right: -52px;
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
            bottom: -72px;
            left: -52px;
            right: -52px;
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
            padding-bottom: 7px;
            border-bottom: 2px solid #af9731;
        }

        .doc-title {
            font-size: 12.5pt;
            font-weight: bold;
            color: #031940;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin: 0;
        }

        .doc-subtitle {
            font-size: 9pt;
            color: #4b5563;
            margin-top: 3px;
        }

        .info-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            background-color: #f9fafb;
            border: 1px solid #d1d5db;
            font-size: 9.2pt;
        }

        .info-box td {
            padding: 5px 8px;
            border: 1px solid #e5e7eb;
            vertical-align: top;
        }

        .info-label {
            font-size: 7.8pt;
            font-weight: bold;
            color: #031940;
            text-transform: uppercase;
            display: block;
            margin-bottom: 1px;
        }

        .intro-text {
            font-size: 9.8pt;
            text-align: justify;
            margin: 0 0 12px 0;
        }

        .section-heading {
            font-size: 9.8pt;
            font-weight: bold;
            color: #031940;
            text-transform: uppercase;
            margin: 12px 0 5px 0;
            page-break-after: avoid;
        }

        table.items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0 0 12px 0;
            font-size: 8.6pt;
        }

        table.items-table thead {
            display: table-header-group;
        }

        table.items-table tr {
            page-break-inside: avoid;
        }

        table.items-table th {
            background-color: #031940;
            color: #ffffff;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            padding: 5px 4px;
            border: 1px solid #031940;
            font-size: 7.8pt;
        }

        table.items-table td {
            padding: 4.5px 5px;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
            color: #111827;
        }

        table.items-table td.center {
            text-align: center;
        }

        table.items-table td.code {
            font-weight: 600;
            font-size: 8.2pt;
            text-align: center;
            white-space: nowrap;
        }

        table.items-table tr.total-row td {
            font-weight: bold;
            background-color: #f3f4f6;
            padding: 5px 6px;
        }

        .empty-box {
            border: 1px solid #d1d5db;
            background-color: #f9fafb;
            padding: 16px;
            text-align: center;
            color: #374151;
            font-size: 10pt;
            margin: 14px 0;
        }

        .total-banner {
            text-align: right;
            font-weight: bold;
            font-size: 9.8pt;
            padding: 6px 10px;
            background-color: #f3f4f6;
            border: 1px solid #cbd5e1;
            color: #031940;
            margin-bottom: 12px;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    @if ($headerBase64)
        <div class="header-fixed">
            <img src="{{ $headerBase64 }}" alt="CCISUR">
        </div>
    @endif

    @if ($footerBase64)
        <div class="footer-fixed">
            <img src="{{ $footerBase64 }}" alt="CCISUR">
        </div>
    @endif

    <div class="doc-header">
        <div class="doc-title">Constancia de Bienes en Custodia Vigente</div>
        <div class="doc-subtitle">
            Cámara de Comercio e Industrias del Sur (CCISUR) · Emitido el {{ $fechaLarga }} a las {{ $ahora->format('h:i A') }}
        </div>
    </div>

    <table class="info-box">
        <tr>
            <td style="width: 55%;">
                <span class="info-label">Colaborador</span>
                <strong>{{ $empleado->nombre_completo }}</strong>
            </td>
            <td style="width: 20%;">
                <span class="info-label">Código</span>
                <strong>{{ $empleado->codigo }}</strong>
            </td>
            <td style="width: 25%;">
                <span class="info-label">Identidad (DNI)</span>
                {{ $empleado->identidad_formateada }}
            </td>
        </tr>
        <tr>
            <td>
                <span class="info-label">Gerencia / Área</span>
                {{ $empleado->gerencia }}
            </td>
            <td>
                <span class="info-label">Sede</span>
                {{ $empleado->ubicacion }}
            </td>
            <td>
                <span class="info-label">Bienes en Custodia</span>
                <strong>{{ $totalGeneral }} {{ $totalGeneral === 1 ? 'bien vigente' : 'bienes vigentes' }}</strong>
            </td>
        </tr>
    </table>

    <p class="intro-text">
        El presente documento detalla únicamente los bienes institucionales que se encuentran <strong>actualmente asignados y vigentes en custodia</strong> del colaborador al momento de su emisión ({{ $ahora->format('d/m/Y h:i A') }}). Los bienes devueltos formalmente en fechas anteriores se excluyen automáticamente de este listado.
    </p>

    @if ($totalGeneral === 0)
        <div class="empty-box">
            <strong>Sin bienes asignados vigentes.</strong><br>
            Al momento de emisión de este reporte, el colaborador no registra dispositivos ni mobiliario en custodia activa.
        </div>
    @else
        @if (count($dispositivosVigentes) > 0)
            <div class="section-heading">I. Dispositivos Tecnológicos en Custodia ({{ count($dispositivosVigentes) }})</div>
            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width: 5%;">No.</th>
                        <th style="width: 17%;">Etiqueta</th>
                        <th style="width: 28%;">Equipo / Marca / Modelo</th>
                        <th style="width: 18%;">No. de Serie</th>
                        <th style="width: 17%;">Acta / Entrega</th>
                        <th style="width: 15%;">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($dispositivosVigentes as $idx => $d)
                        <tr>
                            <td class="center">{{ $idx + 1 }}</td>
                            <td class="code">{{ $d['etiqueta'] }}</td>
                            <td>
                                <strong>{{ $d['nombre'] }}</strong>
                                @if ($d['marca_modelo'] !== '')
                                    <br><span style="color:#4b5563; font-size:8pt;">{{ $d['tipo'] }} · {{ $d['marca_modelo'] }}</span>
                                @endif
                            </td>
                            <td class="code">{{ $d['n_serie'] }}</td>
                            <td class="center">
                                <span style="font-weight:600;">{{ $d['acta_codigo'] }}</span><br>
                                <span style="color:#4b5563; font-size:7.8pt;">{{ $d['fecha_entrega'] }}</span>
                            </td>
                            <td class="center">{{ $d['estado'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if (count($mobiliarioVigente) > 0)
            <div class="section-heading">{{ count($dispositivosVigentes) > 0 ? 'II.' : 'I.' }} Mobiliario en Custodia ({{ count($mobiliarioVigente) }})</div>
            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width: 5%;">No.</th>
                        <th style="width: 17%;">Etiqueta</th>
                        <th style="width: 30%;">Mueble / Tipo</th>
                        <th style="width: 16%;">Área</th>
                        <th style="width: 17%;">Acta / Entrega</th>
                        <th style="width: 15%;">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($mobiliarioVigente as $idx => $m)
                        <tr>
                            <td class="center">{{ $idx + 1 }}</td>
                            <td class="code">{{ $m['etiqueta'] }}</td>
                            <td>
                                <strong>{{ $m['nombre'] }}</strong><br>
                                <span style="color:#4b5563; font-size:8pt;">{{ $m['tipo'] }}</span>
                            </td>
                            <td class="center">{{ $m['area'] }}</td>
                            <td class="center">
                                <span style="font-weight:600;">{{ $m['acta_codigo'] }}</span><br>
                                <span style="color:#4b5563; font-size:7.8pt;">{{ $m['fecha_entrega'] }}</span>
                            </td>
                            <td class="center">{{ $m['estado'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="total-banner">
            TOTAL DE BIENES EN CUSTODIA VIGENTE: {{ $totalGeneral }}
            ({{ count($dispositivosVigentes) }} {{ count($dispositivosVigentes) === 1 ? 'dispositivo' : 'dispositivos' }} ·
            {{ count($mobiliarioVigente) }} {{ count($mobiliarioVigente) === 1 ? 'mueble' : 'muebles' }})
        </div>
    @endif
</body>
</html>
