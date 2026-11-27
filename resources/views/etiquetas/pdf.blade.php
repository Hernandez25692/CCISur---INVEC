<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Etiquetas de Inventario - CCISUR</title>
    <style>
        @page {
            size: letter portrait;
            margin: 6mm 5mm 6mm 5mm;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #ffffff;
            color: #0f172a;
        }

        .pagina-etiquetas {
            width: 100%;
        }

        .salto-pagina {
            page-break-before: always;
        }

        /* Cuadrícula con separación amplia y limpia entre stickers */
        table.tabla-pliego {
            width: 100%;
            border-collapse: separate;
            border-spacing: 4.5mm 2.5mm;
            table-layout: fixed;
        }

        table.tabla-pliego td {
            width: 33.3333%;
            height: 27mm;
            vertical-align: top;
            padding: 0;
        }

        /* Cuadro de la etiqueta individual con borde nítido institucional */
        .etiqueta-box {
            width: 100%;
            height: 26.5mm;
            border: 1px solid #94a3b8;
            border-top: 3px solid #031940;
            border-radius: 4px;
            background-color: #ffffff;
            overflow: hidden;
            position: relative;
            padding: 1.2mm 2.5mm 1mm 2.5mm;
        }

        /* Celda vacía sin borde */
        .etiqueta-vacia {
            width: 100%;
            height: 26.5mm;
            border: none;
            background: transparent;
        }

        /* Encabezado: Logo CCISUR sobre fondo blanco para máxima nitidez */
        .etiqueta-header {
            width: 100%;
            height: 5.5mm;
            margin-bottom: 0.8mm;
            border-bottom: 0.8px solid #e2e8f0;
            padding-bottom: 0.6mm;
        }

        .etiqueta-header table {
            width: 100%;
            border-collapse: collapse;
            border-spacing: 0;
        }

        .etiqueta-header td {
            padding: 0 !important;
            height: auto !important;
            vertical-align: middle !important;
            border: none !important;
        }

        .etiqueta-logo {
            height: 5mm;
            max-width: 25mm;
            display: block;
        }

        .etiqueta-institucion {
            font-size: 5.2pt;
            font-weight: 800;
            color: #031940;
            text-align: right;
            line-height: 1.1;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .etiqueta-institucion .dorado {
            color: #b45309;
        }

        /* Código de inventario: Línea completa para evitar saltos o cortes */
        .etiqueta-codigo {
            font-size: 9pt;
            font-weight: 900;
            color: #031940;
            letter-spacing: 0.4px;
            line-height: 1.1;
            margin-bottom: 0.6mm;
            white-space: nowrap;
        }

        /* Nombre / Descripción del bien (hasta 2 líneas limpias sin cortes bruscos) */
        .etiqueta-nombre {
            font-size: 7.2pt;
            font-weight: bold;
            color: #1e293b;
            line-height: 1.15;
            height: 5.2mm;
            overflow: hidden;
            word-wrap: break-word;
            margin-bottom: 0.6mm;
        }

        /* Línea de Serie y Sede */
        .etiqueta-meta {
            width: 100%;
            height: 3.8mm;
            margin-bottom: 0.5mm;
        }

        .etiqueta-meta table {
            width: 100%;
            border-collapse: collapse;
            border-spacing: 0;
        }

        .etiqueta-meta td {
            padding: 0 !important;
            vertical-align: middle !important;
            border: none !important;
            height: auto !important;
        }

        .etiqueta-serie {
            font-family: 'Courier New', Courier, monospace;
            font-size: 6.2pt;
            font-weight: bold;
            color: #334155;
            text-align: left;
            white-space: nowrap;
        }

        .etiqueta-sede {
            font-size: 5pt;
            font-weight: 700;
            color: #475569;
            background-color: #f1f5f9;
            border: 0.5px solid #cbd5e1;
            border-radius: 2px;
            padding: 0.3mm 1.2mm;
            text-align: right;
            text-transform: uppercase;
            display: inline-block;
        }

        /* Pie institucional */
        .etiqueta-footer {
            position: absolute;
            bottom: 0.8mm;
            left: 2.5mm;
            right: 2.5mm;
            border-top: 0.5px solid #e2e8f0;
            padding-top: 0.6mm;
            text-align: center;
        }

        .etiqueta-footer table {
            width: 100%;
            border-collapse: collapse;
            border-spacing: 0;
        }

        .etiqueta-footer td {
            padding: 0 !important;
            vertical-align: middle !important;
            border: none !important;
            height: auto !important;
        }

        .etiqueta-pie-izq {
            font-size: 4.2pt;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .etiqueta-pie-der {
            font-size: 4.2pt;
            font-weight: 800;
            color: #b45309;
            text-align: right;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
    </style>
</head>
<body>
    @foreach ($paginas as $numPagina => $pagina)
        <div class="pagina-etiquetas {{ $numPagina > 0 ? 'salto-pagina' : '' }}">
            <table class="tabla-pliego">
                <tbody>
                    @php
                        $filas = $pagina->chunk(3);
                    @endphp

                    @foreach ($filas as $fila)
                        <tr>
                            @foreach ($fila as $etiqueta)
                                <td>
                                    <div class="etiqueta-box">
                                        <!-- Encabezado con Logo nítido sobre fondo blanco -->
                                        <div class="etiqueta-header">
                                            <table>
                                                <tr>
                                                    <td style="width: 48%;">
                                                        @if ($logoBase64)
                                                            <img src="{{ $logoBase64 }}" class="etiqueta-logo" alt="CCISUR">
                                                        @else
                                                            <span style="font-size: 6pt; font-weight: 900; color: #031940;">CCISUR</span>
                                                        @endif
                                                    </td>
                                                    <td style="width: 52%;" class="etiqueta-institucion">
                                                        ACTIVO FIJO <span class="dorado">·</span> CCISUR
                                                    </td>
                                                </tr>
                                            </table>
                                        </div>

                                        <!-- Código del Bien (Línea completa para nunca dividirse) -->
                                        <div class="etiqueta-codigo">
                                            {{ $etiqueta['etiqueta'] }}
                                        </div>

                                        <!-- Nombre y Modelo -->
                                        <div class="etiqueta-nombre" title="{{ $etiqueta['nombre'] }}">
                                            {{ $etiqueta['nombre'] }}
                                        </div>

                                        <!-- Serie a la izquierda y Sede a la derecha -->
                                        <div class="etiqueta-meta">
                                            <table>
                                                <tr>
                                                    <td class="etiqueta-serie" style="width: 65%;">
                                                        @if (!empty($etiqueta['n_serie']))
                                                            S/N: {{ $etiqueta['n_serie'] }}
                                                        @else
                                                            {{ $etiqueta['categoria'] ?? 'Activo Fijo' }}
                                                        @endif
                                                    </td>
                                                    <td style="width: 35%; text-align: right;">
                                                        <span class="etiqueta-sede">
                                                            {{ $etiqueta['ubicacion'] ?? 'CCISUR' }}
                                                        </span>
                                                    </td>
                                                </tr>
                                            </table>
                                        </div>

                                        <!-- Pie institucional -->
                                        <div class="etiqueta-footer">
                                            <table>
                                                <tr>
                                                    <td class="etiqueta-pie-izq">Propiedad Institucional</td>
                                                    <td class="etiqueta-pie-der">No Remover</td>
                                                </tr>
                                            </table>
                                        </div>
                                    </div>
                                </td>
                            @endforeach

                            {{-- Rellenar con celdas vacías si la fila tiene menos de 3 --}}
                            @for ($i = count($fila); $i < 3; $i++)
                                <td><div class="etiqueta-vacia"></div></td>
                            @endfor
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
</body>
</html>
