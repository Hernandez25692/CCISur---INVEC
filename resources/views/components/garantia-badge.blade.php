@props(['bien'])

@php
    $doc = $bien?->documentoGarantia;
    $estado = $bien?->estado_garantia;
    $venceTexto = $bien?->garantia_fecha_vencimiento_efectiva?->format('d/m/Y');
@endphp

@if (! $doc)
    <span title="Sin garantía registrada"
        class="inline-flex items-center px-2 py-0.5 text-xs font-medium rounded-full ring-1 ring-inset bg-gray-100 text-gray-500 ring-gray-200">
        No aplica
    </span>
@elseif ($estado === 'vigente')
    <span title="Garantía vigente · {{ $doc->proveedor }} · Factura {{ $doc->codigo_factura }} · Vence {{ $venceTexto }}"
        class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-medium rounded-full ring-1 ring-inset bg-emerald-50 text-emerald-700 ring-emerald-600/20">
        <i class="fas fa-shield-alt text-[10px]" aria-hidden="true"></i>
        Vigente
    </span>
@elseif ($estado === 'por_vencer')
    <span title="Garantía por vencer · {{ $doc->proveedor }} · Factura {{ $doc->codigo_factura }} · Vence {{ $venceTexto }}"
        class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-medium rounded-full ring-1 ring-inset bg-amber-50 text-amber-800 ring-amber-600/20">
        <i class="fas fa-shield-alt text-[10px]" aria-hidden="true"></i>
        Por vencer
    </span>
@else
    <span title="Garantía vencida · {{ $doc->proveedor }} · Factura {{ $doc->codigo_factura }} · Venció {{ $venceTexto }}"
        class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-medium rounded-full ring-1 ring-inset bg-red-50 text-red-700 ring-red-600/20">
        <i class="fas fa-shield-alt text-[10px]" aria-hidden="true"></i>
        Vencida
    </span>
@endif
