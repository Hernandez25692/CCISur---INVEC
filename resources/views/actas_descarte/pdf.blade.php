<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $acta->codigo }} - CCISUR</title>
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
        $fecha = $acta->fecha_acta ?? now();
        $fechaLarga = $fecha->day . ' de ' . ($meses[(int) $fecha->month] ?? '') . ' de ' . $fecha->year;

        $esSoloDispositivos = $acta->tipo_contenido === \App\Models\ActaDescarte::TIPO_DISPOSITIVOS;
        $esSoloMobiliario = $acta->tipo_contenido === \App\Models\ActaDescarte::TIPO_MOBILIARIO;
        $esMixto = $acta->tipo_contenido === \App\Models\ActaDescarte::TIPO_MIXTO;

        $tituloActa = $esSoloDispositivos
            ? ($totalGeneral === 1 ? 'ACTA DE DESCARGA DE EQUIPO DAÑADO' : 'ACTA DE DESCARGA DE EQUIPOS DAÑADOS')
            : ($esSoloMobiliario
                ? 'ACTA DE DESCARGA DE MOBILIARIO DAÑADO'
                : ($totalGeneral === 1 ? 'ACTA DE DESCARGA DE BIEN DAÑADO' : 'ACTA DE DESCARGA DE BIENES DAÑADOS'));

        $sustantivo = $esSoloDispositivos
            ? ($totalGeneral === 1 ? 'equipo' : 'equipos')
            : ($esSoloMobiliario
                ? ($totalGeneral === 1 ? 'mueble' : 'muebles')
                : ($totalGeneral === 1 ? 'bien' : 'bienes'));

        $articulo = $totalGeneral === 1 ? 'al' : 'a los';
        $descritos = $totalGeneral === 1 ? 'descrito' : 'descritos';
        $mismos = $totalGeneral === 1 ? 'el mismo se encuentra dañado' : 'los mismos se encuentran dañados';
        $cuales = $totalGeneral === 1 ? 'el cual será dado de baja y descontado' : 'los cuales serán dados de baja y descontados';
    @endphp
    <style>
        @page {
            margin: 108px 72px 78px 72px;
            size: letter portrait;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11.5pt;
            color: #111827;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }

        .header-fixed {
            position: fixed;
            top: -108px;
            left: -72px;
            right: -72px;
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
            bottom: -78px;
            left: -72px;
            right: -72px;
            z-index: -1000;
            text-align: center;
        }

        .footer-fixed img {
            width: 100%;
            height: auto;
            display: block;
        }

        .watermark-anulada {
            position: fixed;
            top: 38%;
            left: 10%;
            width: 80%;
            text-align: center;
            font-size: 56px;
            font-weight: bold;
            color: rgba(220, 38, 38, 0.16);
            transform: rotate(-32deg);
            z-index: 500;
            letter-spacing: 6px;
        }

        .doc-title-wrap {
            text-align: center;
            margin-bottom: 12px;
        }

        .doc-title {
            font-size: 13pt;
            font-weight: bold;
            color: #111827;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin: 0;
        }

        .doc-code {
            font-size: 9.5pt;
            color: #6b7280;
            margin-top: 2px;
        }

        .city-date {
            text-align: right;
            font-size: 12pt;
            color: #111827;
            margin: 8px 0 14px 0;
        }

        p {
            margin: 0 0 11px 0;
            text-align: justify;
        }

        .section-heading {
            font-size: 11pt;
            font-weight: bold;
            color: #031940;
            text-transform: uppercase;
            margin: 14px 0 6px 0;
        }

        table.items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 14px 0;
            font-size: 9.5pt;
        }

        table.items-table th {
            background-color: #f3f4f6;
            color: #111827;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            padding: 6px 5px;
            border: 1px solid #9ca3af;
            font-size: 8.8pt;
        }

        table.items-table td {
            padding: 5px 5px;
            border: 1px solid #9ca3af;
            vertical-align: middle;
            color: #111827;
        }

        table.items-table td.center {
            text-align: center;
        }

        table.items-table td.mono {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 9pt;
            font-weight: 600;
            color: #111827;
        }

        table.items-table tr.total-row td {
            font-weight: bold;
            background-color: #f9fafb;
            padding: 6px 6px;
            font-size: 10pt;
        }

        .total-general-box {
            text-align: right;
            font-weight: bold;
            font-size: 11pt;
            margin: 6px 0 14px 0;
            padding: 6px 8px;
            background-color: #f3f4f6;
            border: 1px solid #9ca3af;
        }

        .signatures-wrap {
            margin-top: 0;
            padding-top: {{ $totalGeneral <= 5 ? '76px' : '64px' }};
            page-break-inside: avoid;
        }

        table.signatures-table {
            width: 100%;
            border-collapse: collapse;
        }

        table.signatures-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 22px;
        }

        .sig-line {
            border-top: 1px solid #374151;
            width: 74%;
            margin: 0 auto 6px auto;
            height: 1px;
        }

        .sig-name {
            font-weight: bold;
            font-size: 11pt;
            color: #111827;
        }

        .sig-cargo {
            font-size: 10pt;
            color: #4b5563;
            margin-top: 1px;
        }

        .sig-third {
            width: 38%;
            margin: 66px auto 0 auto;
            text-align: center;
        }

        .anulada-banner {
            border: 1px solid #dc2626;
            background-color: #fef2f2;
            color: #991b1b;
            padding: 6px 10px;
            margin-bottom: 10px;
            font-size: 9.2px;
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

    @if ($acta->estaAnulada())
        <div class="watermark-anulada">ACTA ANULADA</div>
    @endif

    <div class="doc-title-wrap">
        <div class="doc-title">{{ $tituloActa }}</div>
        <div class="doc-code">Ref. {{ $acta->codigo }}</div>
    </div>

    @if ($acta->estaAnulada())
        <div class="anulada-banner">
            <strong>ACTA ANULADA</strong> el {{ $acta->anulada_at?->format('d/m/Y h:i A') }}
            por {{ $acta->anuladaPor?->name ?? 'Administrador' }}.
            Motivo: {{ $acta->motivo_anulacion }}
        </div>
    @endif

    <div class="city-date">
        {{ $acta->ciudad }}, {{ $fechaLarga }}
    </div>

    <p>
        <strong>ASUNTO:</strong> Descarga y baja definitiva de {{ $sustantivo }} en mal estado del inventario de bienes de la Cámara de Comercio e Industrias del Sur (CCISUR).
    </p>

    <p>
        Por medio de la presente acta se hace constar que, luego de la revisión técnica realizada {{ $articulo }} {{ $sustantivo }} {{ $descritos }} a continuación, se determinó que {{ $mismos }} y en condición no funcional, sin posibilidad de reparación o cuya reparación no resulta económicamente viable para la institución.
    </p>

    <p>
        En virtud de lo anterior, se procede a realizar la <strong>DESCARGA</strong> de un total de
        <strong>{{ $totalEnLetras }} ({{ $totalGeneral }}) {{ $sustantivo }}</strong>@if ($resumenAgrupado !== '') ({{ $resumenAgrupado }})@endif,
        <strong>{{ $cuales }} del inventario de la Cámara de Comercio e Industrias del Sur (CCISUR)</strong>, conforme al siguiente detalle:
    </p>

    @if ($detallesDispositivos->isNotEmpty())
        @if ($esMixto)
            <div class="section-heading">I. Equipos Tecnológicos</div>
        @endif
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 5%;">No.</th>
                    <th style="width: 17%;">ETIQUETA</th>
                    <th style="width: 14%;">MARCA</th>
                    <th style="width: 18%;">MODELO</th>
                    <th style="width: 22%;">No. DE SERIE</th>
                    <th style="width: 24%;">OBSERVACIÓN</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($detallesDispositivos as $idx => $det)
                    @php $d = $det->dispositivo; @endphp
                    <tr>
                        <td class="center">{{ $idx + 1 }}</td>
                        <td class="center mono">{{ $d->etiqueta ?? 'S/E' }}</td>
                        <td class="center">{{ $d->marca ?: 'N/A' }}</td>
                        <td class="center">{{ $d->modelo ?: $d->tipo }}</td>
                        <td class="center mono">{{ $d->n_serie ?: 'Sin serie' }}</td>
                        <td class="center">{{ $det->observacion ?: ($d->motivo_baja ?: 'N/A') }}</td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="5" style="text-align: right;">TOTAL DE EQUIPOS DADOS DE BAJA:</td>
                    <td class="center">{{ $detallesDispositivos->count() }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    @if ($detallesMobiliario->isNotEmpty())
        @if ($esMixto)
            <div class="section-heading">II. Mobiliario</div>
        @endif
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 6%;">No.</th>
                    <th style="width: 18%;">ETIQUETA</th>
                    <th style="width: 30%;">NOMBRE / DESCRIPCIÓN</th>
                    <th style="width: 18%;">TIPO</th>
                    <th style="width: 28%;">OBSERVACIÓN</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($detallesMobiliario as $idx => $det)
                    @php $m = $det->mobiliario; @endphp
                    <tr>
                        <td class="center">{{ $idx + 1 }}</td>
                        <td class="center mono">{{ $m->etiqueta ?? 'S/E' }}</td>
                        <td>{{ $m->nombre }}</td>
                        <td class="center">{{ $m->tipo }}</td>
                        <td class="center">{{ $det->observacion ?: ($m->motivo_baja ?: 'N/A') }}</td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="4" style="text-align: right;">TOTAL DE MOBILIARIO DADO DE BAJA:</td>
                    <td class="center">{{ $detallesMobiliario->count() }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    @if ($esMixto)
        <div class="total-general-box">
            TOTAL GENERAL DE BIENES DADOS DE BAJA: {{ $totalGeneral }}
        </div>
    @endif

    <p style="margin-top: 10px;">
        <strong>MOTIVO DE LA DESCARGA:</strong> {{ $acta->motivo }}
    </p>

    <p>
        <strong>DISPOSICIONES:</strong> {{ $acta->disposiciones ?: \App\Models\ActaDescarte::DISPOSICIONES_DEFAULT }}
    </p>

    <p>
        Y para constancia de lo actuado, se firma la presente acta en la ciudad y fecha antes indicadas.
    </p>

    <div class="signatures-wrap">
        <table class="signatures-table">
            <tr>
                <td>
                    <div class="sig-line"></div>
                    <div class="sig-name">{{ $acta->firmante_1_nombre }}</div>
                    <div class="sig-cargo">{{ $acta->firmante_1_cargo }}</div>
                </td>
                <td>
                    <div class="sig-line"></div>
                    <div class="sig-name">{{ $acta->firmante_2_nombre }}</div>
                    <div class="sig-cargo">{{ $acta->firmante_2_cargo }}</div>
                </td>
            </tr>
        </table>

        <div class="sig-third">
            <div class="sig-line" style="width: 100%;"></div>
            <div class="sig-name">{{ $acta->firmante_3_nombre }}</div>
            <div class="sig-cargo">{{ $acta->firmante_3_cargo }}</div>
        </div>
    </div>
</body>
</html>
