<x-app-layout>
    @php
        $from = request('from', old('from'));
        $asignacionIdParam = request('asignacion_id', old('asignacion_id_origen'));

        if ($from === 'asignaciones_show' && $asignacionIdParam) {
            $cancelUrl = route('asignaciones.show', $asignacionIdParam);
            $volverTexto = 'Volver al Acta';
            $breadcrumbPadreUrl = route('asignaciones.index');
            $breadcrumbPadreTexto = 'Asignaciones';
        } elseif ($from === 'asignaciones' || (!empty($asignacionIdParam) && empty($from))) {
            $cancelUrl = route('asignaciones.index');
            $volverTexto = 'Volver a Asignaciones';
            $breadcrumbPadreUrl = route('asignaciones.index');
            $breadcrumbPadreTexto = 'Asignaciones';
        } else {
            $cancelUrl = route('devoluciones.index');
            $volverTexto = 'Ver Listado';
            $breadcrumbPadreUrl = route('devoluciones.index');
            $breadcrumbPadreTexto = 'Devoluciones';
        }
    @endphp

    <div class="py-6 space-y-6 max-w-4xl mx-auto" x-data="devolucionForm()">
        {{-- Encabezado con breadcrumb --}}
        <div>
            <nav class="flex items-center gap-2 text-xs text-gray-500 mb-1" aria-label="Breadcrumb">
                <a href="{{ route('dashboard') }}" class="hover:text-brand-navy">Inicio</a>
                <span>/</span>
                <a href="{{ $breadcrumbPadreUrl }}" class="hover:text-brand-navy">{{ $breadcrumbPadreTexto }}</a>
                <span>/</span>
                <span class="text-brand-navy font-semibold">Nueva Devolución</span>
            </nav>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-brand-navy tracking-tight">Registrar Devolución de Bienes</h1>
                    <p class="text-xs sm:text-sm text-gray-500 mt-1">Recepción formal (total o parcial) de bienes asignados y actualización de inventario</p>
                </div>
                <a href="{{ $cancelUrl }}"
                    class="inline-flex items-center justify-center gap-1.5 px-3 py-2 border border-gray-300 text-gray-600 hover:text-brand-navy hover:bg-gray-50 text-xs font-semibold rounded-lg shadow-sm transition shrink-0 w-full sm:w-auto">
                    <i class="fas {{ $from ? 'fa-arrow-left' : 'fa-list' }} text-xs" aria-hidden="true"></i>
                    {{ $volverTexto }}
                </a>
            </div>
        </div>

        {{-- Alertas de error del servidor --}}
        @if ($errors->any())
            <div class="rounded-xl bg-red-50 p-4 border border-red-200">
                <div class="flex items-start">
                    <i class="fas fa-exclamation-circle text-red-500 text-lg mt-0.5 mr-3" aria-hidden="true"></i>
                    <div>
                        <h3 class="text-sm font-semibold text-red-800">Por favor verifique los siguientes campos:</h3>
                        <ul class="mt-2 list-disc list-inside text-xs text-red-700 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('devoluciones.store') }}" class="space-y-6" @submit="validarEnvio($event)">
            @csrf

            {{-- Origen contextual de navegación para cancelaciones y reenvíos --}}
            <input type="hidden" name="from" value="{{ $from }}">
            <input type="hidden" name="asignacion_id_origen" value="{{ $asignacionIdParam }}">

            {{-- Inputs ocultos de la colección de bienes a devolver --}}
            <input type="hidden" name="asignacion_id" :value="asignacionSeleccionada ? asignacionSeleccionada.id : ''" required>
            <input type="hidden" name="estado_devuelto" :value="bienesDevolver.length > 0 ? bienesDevolver[0].estado_devuelto : 'Usado / Segunda mano'">

            <template x-for="(it, idx) in bienesDevolver" :key="it.detalle_id">
                <div>
                    <input type="hidden" :name="'items[' + idx + '][asignacion_detalle_id]'" :value="it.detalle_id">
                    <input type="hidden" :name="'items[' + idx + '][estado_devuelto]'" :value="it.estado_devuelto">
                    <input type="hidden" :name="'items[' + idx + '][observaciones]'" :value="it.observaciones || ''">
                </div>
            </template>

            {{-- SECCIÓN 1: SELECCIÓN DE ASIGNACIÓN ACTIVA --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-5">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-brand-navy text-brand-gold flex items-center justify-center font-bold text-xs">
                            1
                        </span>
                        <h2 class="text-sm font-bold text-gray-800 uppercase tracking-wider">Asignación Activa a Devolver</h2>
                    </div>
                    <template x-if="asignacionSeleccionada">
                        <button type="button" @click="limpiarAsignacion()" class="text-xs font-semibold text-red-600 hover:text-red-700 hover:underline">
                            <i class="fas fa-exchange-alt mr-1"></i> Cambiar asignación
                        </button>
                    </template>
                </div>

                {{-- Buscador reactivo (cuando no hay selección) --}}
                <div x-show="!asignacionSeleccionada" @click.away="desplegableAbierto = false" class="relative">
                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                        Buscar Asignación Activa <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-search text-xs" aria-hidden="true"></i>
                        </div>
                        <input type="text"
                               x-model="busqueda"
                               @focus="desplegableAbierto = true"
                               @keydown.escape="desplegableAbierto = false"
                               placeholder="Escriba colaborador, código (EM00X), # de acta (ASIG-...), placa/etiqueta, serie o nombre del bien..."
                               class="block w-full pl-9 pr-4 py-2.5 text-xs rounded-lg border-gray-300 focus:border-brand-navy focus:ring-brand-navy shadow-xs placeholder-gray-400">
                    </div>

                    {{-- Desplegable de resultados instantáneos --}}
                    <div x-show="desplegableAbierto && busqueda.trim().length > 0"
                         class="absolute z-20 mt-1 w-full bg-white border border-gray-200 rounded-xl shadow-lg max-h-60 overflow-y-auto divide-y divide-gray-100">
                        <template x-for="item in asignacionesFiltradas" :key="item.id">
                            <div @click="seleccionarAsignacion(item)"
                                 role="button"
                                 tabindex="0"
                                 @keydown.enter.prevent="seleccionarAsignacion(item)"
                                 class="w-full text-left p-3.5 hover:bg-gray-50 transition-colors flex items-start justify-between gap-2 cursor-pointer">
                                <div class="flex items-start gap-3 min-w-0 flex-1">
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 font-bold text-xs mt-0.5"
                                         :class="item.tipo === 'dispositivo' ? 'bg-blue-50 text-blue-700 border border-blue-200' : (item.tipo === 'multiple' ? 'bg-purple-50 text-purple-700 border border-purple-200' : 'bg-amber-50 text-amber-700 border border-amber-200')">
                                        <i :class="item.tipo === 'dispositivo' ? 'fas fa-laptop' : (item.tipo === 'multiple' ? 'fas fa-boxes-stacked' : 'fas fa-chair')"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                                            <span class="text-xs font-bold text-gray-900 break-words" x-text="item.destinatario"></span>
                                            <span x-show="item.colaborador_codigo" class="text-[10px] font-mono font-bold bg-gray-100 text-gray-700 px-1.5 py-0.5 rounded shrink-0" x-text="item.colaborador_codigo"></span>
                                            <span x-show="item.acta_codigo" class="text-[10px] font-mono font-semibold bg-brand-navy-50 text-brand-navy px-1.5 py-0.5 rounded border border-brand-navy/10 shrink-0" x-text="item.acta_codigo"></span>
                                            <span x-show="item.fecha_asignacion && item.fecha_asignacion !== 'N/A'" class="text-[10px] text-gray-400 font-medium shrink-0" x-text="item.fecha_asignacion"></span>
                                            <span class="text-[10px] px-2 py-0.5 rounded-full font-medium shrink-0"
                                                  :class="item.es_area_comun ? 'bg-amber-50 text-amber-800' : 'bg-gray-100 text-gray-600'"
                                                  x-text="item.es_area_comun ? 'Área Común' : 'Colaborador'"></span>
                                        </div>
                                        <div class="text-[11px] text-gray-500 mt-0.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5">
                                            <span class="font-mono font-semibold text-brand-navy bg-gray-100 px-1.5 py-0.2 rounded border border-gray-200 shrink-0" x-text="item.bien_etiqueta"></span>
                                            <span class="font-medium text-gray-700 break-words" x-text="item.bien_nombre"></span>
                                            <span x-show="item.bienes && item.bienes.length > 1" class="text-[10px] text-purple-700 font-semibold shrink-0" x-text="'(' + resumenConteoTipos(item) + ')'"></span>
                                            <span class="text-gray-400 hidden sm:inline">&bull;</span>
                                            <span class="break-words" x-text="item.area"></span>
                                        </div>
                                        <template x-if="item.bienes && item.bienes.length > 1">
                                            <div class="mt-2">
                                                <div class="flex flex-wrap items-start gap-1.5">
                                                    <template x-for="b in bienesVisiblesEnDropdown(item)" :key="b.detalle_id">
                                                        <span class="inline-flex items-start gap-1.5 text-[10px] leading-snug px-2 py-1 rounded-md border max-w-full"
                                                              :class="coincideBienConBusqueda(b) ? 'bg-emerald-50 text-emerald-800 border-emerald-300 font-semibold ring-1 ring-emerald-200' : 'bg-gray-50 text-gray-600 border-gray-200'">
                                                            <i :class="b.tipo === 'dispositivo' ? 'fas fa-laptop text-[9px] text-blue-600 mt-0.5 shrink-0' : 'fas fa-chair text-[9px] text-amber-600 mt-0.5 shrink-0'" aria-hidden="true"></i>
                                                            <span class="break-words">
                                                                <span class="font-mono font-semibold text-brand-navy mr-1" x-text="b.etiqueta"></span><span x-text="b.nombre"></span>
                                                            </span>
                                                        </span>
                                                    </template>
                                                    <template x-if="item.bienes.length > 4">
                                                        <button type="button"
                                                                @click.stop="toggleExpandirDropdown(item.id)"
                                                                class="inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-1 rounded-md bg-purple-50 text-purple-700 hover:bg-purple-100 border border-purple-200 transition cursor-pointer shrink-0">
                                                            <span x-text="estaExpandidoDropdown(item.id) ? 'Ver menos' : ('+' + (item.bienes.length - bienesVisiblesEnDropdown(item).length) + ' más · Ver todos')"></span>
                                                            <i class="fas fa-chevron-down text-[8px] transition-transform duration-150"
                                                               :class="estaExpandidoDropdown(item.id) ? 'rotate-180' : ''" aria-hidden="true"></i>
                                                        </button>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                                <div class="text-right shrink-0 ml-2 sm:ml-4 mt-0.5">
                                    <span class="inline-block text-[11px] sm:text-xs font-semibold text-brand-navy bg-brand-navy-50 px-2 sm:px-2.5 py-1 rounded-md border border-brand-navy/10 hover:bg-brand-navy hover:text-white transition">
                                        <span class="hidden sm:inline">Seleccionar &rarr;</span>
                                        <span class="sm:hidden"><i class="fas fa-chevron-right text-[10px]"></i></span>
                                    </span>
                                </div>
                            </div>
                        </template>
                        <div x-show="asignacionesFiltradas.length === 0" class="p-6 text-center text-xs text-gray-500">
                            No se encontraron asignaciones activas que coincidan con la búsqueda.
                        </div>
                    </div>
                </div>

                {{-- Tarjeta de Asignación Seleccionada --}}
                <div x-show="asignacionSeleccionada" class="rounded-xl border border-gray-200 bg-gray-50/70 p-5">
                    <div class="flex items-start justify-between pb-4 border-b border-gray-200">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Custodio Asignado</span>
                            <h3 class="text-base font-bold text-gray-900 mt-0.5" x-text="asignacionSeleccionada?.destinatario"></h3>
                            <p class="text-xs text-gray-600 mt-0.5">
                                <span class="font-semibold">Área / Gerencia:</span> <span x-text="asignacionSeleccionada?.area"></span>
                                <span class="mx-1">&bull;</span>
                                <span class="font-semibold">Fecha de entrega:</span> <span x-text="asignacionSeleccionada?.fecha_asignacion"></span>
                            </p>
                        </div>
                        <span class="px-2.5 py-1 rounded-md text-xs font-bold uppercase tracking-wider"
                              :class="asignacionSeleccionada?.tipo === 'dispositivo' ? 'bg-blue-100 text-blue-800' : (asignacionSeleccionada?.tipo === 'multiple' ? 'bg-purple-100 text-purple-800' : 'bg-amber-100 text-amber-800')"
                              x-text="asignacionSeleccionada?.tipo_label"></span>
                    </div>

                    <div class="pt-3 flex items-center justify-between text-xs">
                        <span class="text-gray-600">
                            <strong>Bienes en custodia activa:</strong>
                            <span class="font-bold text-brand-navy" x-text="asignacionSeleccionada?.bienes ? asignacionSeleccionada.bienes.length : 0"></span>
                        </span>
                        <span class="text-gray-500 text-[11px]">
                            Acta origen: <strong class="text-brand-navy" x-text="'ACT-INV-#' + (asignacionSeleccionada?.id || '')"></strong>
                        </span>
                    </div>
                </div>
            </div>

            {{-- SECCIÓN 2: SELECCIÓN DE BIENES Y ESTADO FÍSICO GRANULAR --}}
            <div x-show="asignacionSeleccionada" class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-gray-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-brand-navy text-brand-gold flex items-center justify-center font-bold text-xs">
                            2
                        </span>
                        <div>
                            <h2 class="text-sm font-bold text-gray-800 uppercase tracking-wider">Bienes a Devolver en esta Acta</h2>
                            <p class="text-xs text-gray-500">Seleccione qué bienes se devuelven ahora y asigne su estado individual</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="seleccionarTodos()" class="text-xs font-semibold text-brand-navy hover:underline">
                            Seleccionar todos
                        </button>
                        <span class="text-gray-300">|</span>
                        <button type="button" @click="deseleccionarTodos()" class="text-xs font-semibold text-gray-500 hover:underline">
                            Deseleccionar
                        </button>
                    </div>
                </div>

                {{-- Tira de resumen de selección --}}
                <div class="p-3 bg-brand-navy-50/50 rounded-lg border border-brand-navy/20 flex items-center justify-between text-xs">
                    <span class="font-semibold text-brand-navy flex items-center gap-1.5">
                        <i class="fas fa-check-double text-brand-gold"></i>
                        <span>Bienes marcados para devolver: <strong x-text="bienesDevolver.length"></strong> de <span x-text="asignacionSeleccionada ? asignacionSeleccionada.bienes.length : 0"></span></span>
                    </span>
                    <span x-show="asignacionSeleccionada && bienesDevolver.length === 0"
                        class="text-[11px] font-bold text-gray-500 bg-gray-100 border border-gray-200 px-2 py-0.5 rounded-full">
                        Ninguno marcado
                    </span>
                    <span x-show="asignacionSeleccionada && bienesDevolver.length < asignacionSeleccionada.bienes.length && bienesDevolver.length > 0"
                        class="text-[11px] font-bold text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full">
                        Devolución Parcial
                    </span>
                    <span x-show="asignacionSeleccionada && bienesDevolver.length === asignacionSeleccionada.bienes.length && bienesDevolver.length > 0"
                        class="text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
                        Devolución Total
                    </span>
                </div>

                {{-- Lista de bienes en custodia con controles granulares --}}
                <div class="space-y-3">
                    <template x-for="(bien, bIdx) in (asignacionSeleccionada ? asignacionSeleccionada.bienes : [])" :key="bien.detalle_id">
                        <div class="p-4 rounded-xl border transition"
                            :class="bien.seleccionado ? 'border-brand-navy/40 bg-white shadow-2xs ring-1 ring-brand-navy/10' : 'border-gray-200 bg-gray-50/60 opacity-70'">

                            {{-- Cabecera del bien con checkbox --}}
                            <div class="flex items-start justify-between gap-3">
                                <label class="flex items-start gap-3 cursor-pointer select-none min-w-0 flex-1">
                                    <input type="checkbox"
                                        x-model="bien.seleccionado"
                                        class="mt-1 rounded text-brand-navy focus:ring-brand-navy h-4 w-4 border-gray-300 cursor-pointer">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                                            <span class="font-mono text-xs font-bold text-brand-navy bg-gray-100 px-2 py-0.5 rounded border border-gray-200" x-text="bien.etiqueta"></span>
                                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full"
                                                :class="bien.tipo === 'dispositivo' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-amber-50 text-amber-700 border border-amber-200'"
                                                x-text="bien.tipo === 'dispositivo' ? 'Dispositivo' : 'Mobiliario'"></span>
                                            <span class="text-[10px] font-medium text-gray-500 bg-gray-100 px-2 py-0.5 rounded" x-text="'Entregado: ' + bien.estado_entregado"></span>
                                        </div>
                                        <p class="text-xs font-bold text-gray-900 mt-1" x-text="bien.nombre"></p>
                                        <div class="flex flex-wrap gap-2 text-[11px] text-gray-500 mt-0.5 font-mono">
                                            <span x-show="bien.n_serie" x-text="'S/N: ' + bien.n_serie"></span>
                                            <span x-show="bien.marca" x-text="'Marca: ' + bien.marca"></span>
                                            <span x-show="bien.modelo" x-text="'Modelo: ' + bien.modelo"></span>
                                        </div>
                                        <div x-show="bien.especificaciones" class="text-[11px] text-slate-600 mt-1 flex items-start gap-1 font-sans">
                                            <i class="fas fa-microchip text-[10px] text-slate-400 mt-0.5 shrink-0" aria-hidden="true"></i>
                                            <span x-text="bien.especificaciones"></span>
                                        </div>
                                    </div>
                                </label>

                                <span x-show="!bien.seleccionado" class="text-[11px] font-semibold text-gray-400 bg-gray-100 px-2 py-0.5 rounded shrink-0">
                                    Permanece en custodia
                                </span>
                            </div>

                            {{-- Controles granulares cuando el bien está seleccionado --}}
                            <div x-show="bien.seleccionado" x-cloak class="mt-4 pt-4 border-t border-gray-100 grid grid-cols-1 md:grid-cols-2 gap-4">
                                {{-- Estado devuelto --}}
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                                        Estado Físico al Recibir <span class="text-red-500">*</span>
                                    </label>
                                    <select x-model="bien.estado_devuelto"
                                        class="block w-full py-2 px-3 text-xs rounded-lg border-gray-300 focus:border-brand-navy focus:ring-brand-navy shadow-xs">
                                        <template x-for="est in bien.estados_permitidos" :key="est">
                                            <option :value="est" x-text="est" :selected="bien.estado_devuelto === est"></option>
                                        </template>
                                    </select>

                                    {{-- Destino automático según estado --}}
                                    <div class="mt-2">
                                        <template x-if="bien.estado_devuelto === 'Usado / Segunda mano'">
                                            <div class="p-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] flex items-center gap-1.5">
                                                <i class="fas fa-warehouse text-emerald-600"></i>
                                                <span><strong>Destino: Bodega</strong> &bull; Disponible para futuras asignaciones</span>
                                            </div>
                                        </template>
                                        <template x-if="bien.estado_devuelto === 'En reparación / En revisión'">
                                            <div class="p-2 rounded-lg bg-purple-50 border border-purple-200 text-purple-800 text-[11px] flex items-center gap-1.5">
                                                <i class="fas fa-tools text-purple-600"></i>
                                                <span><strong>Destino: Taller</strong> &bull; Ingresa a mantenimiento técnico institucional</span>
                                            </div>
                                        </template>
                                        <template x-if="bien.estado_devuelto === 'Dañado / Defectuoso'">
                                            <div class="p-2 rounded-lg bg-red-50 border border-red-200 text-red-800 text-[11px] flex items-center gap-1.5">
                                                <i class="fas fa-arrow-circle-down text-red-600"></i>
                                                <span><strong>Destino: Archivo de Bajas</strong> &bull; <em>Dañado = Baja</em> automática</span>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                {{-- Observaciones particulares del bien --}}
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                                        <span x-show="bien.estado_devuelto === 'En reparación / En revisión'">
                                            Motivo / Falla Técnica para Taller <span class="text-red-500">*</span>
                                        </span>
                                        <span x-show="bien.estado_devuelto !== 'En reparación / En revisión'">
                                            Observaciones Particulares del Bien (Opcional)
                                        </span>
                                    </label>
                                    <textarea x-model="bien.observaciones"
                                        rows="2"
                                        :required="bien.estado_devuelto === 'En reparación / En revisión'"
                                        :placeholder="bien.estado_devuelto === 'En reparación / En revisión' ? 'Describa la falla o problema técnico que requiere reparación...' : 'Detalles de condición, cables incluidos, accesorios...'"
                                        class="block w-full py-2 px-3 text-xs rounded-lg border-gray-300 focus:border-brand-navy focus:ring-brand-navy shadow-xs placeholder-gray-400"></textarea>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- SECCIÓN 3: DATOS ADMINISTRATIVOS DEL ACTA --}}
            <div x-show="asignacionSeleccionada" class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-4">
                <div class="flex items-center gap-2 border-b border-gray-100 pb-3">
                    <span class="w-7 h-7 rounded-lg bg-brand-navy text-brand-gold flex items-center justify-center font-bold text-xs">
                        3
                    </span>
                    <h2 class="text-sm font-bold text-gray-800 uppercase tracking-wider">Datos Administrativos del Acta</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="fecha_devolucion" class="block text-xs font-semibold text-gray-700 mb-1">
                            Fecha de Devolución <span class="text-red-500">*</span>
                        </label>
                        <input type="date"
                               name="fecha_devolucion"
                               id="fecha_devolucion"
                               value="{{ old('fecha_devolucion', date('Y-m-d')) }}"
                               :min="asignacionSeleccionada ? asignacionSeleccionada.fecha_asignacion_raw : null"
                               max="{{ date('Y-m-d') }}"
                               required
                               class="block w-full py-2 px-3 text-xs rounded-lg border-gray-300 focus:border-brand-navy focus:ring-brand-navy shadow-xs">
                        <p x-show="asignacionSeleccionada?.fecha_asignacion_raw" class="text-[11px] text-gray-500 mt-1">
                            No puede ser anterior a la entrega (<span class="font-semibold text-brand-navy" x-text="asignacionSeleccionada?.fecha_asignacion"></span>) ni posterior a hoy.
                        </p>
                    </div>

                    <div>
                        <label for="recibido_por" class="block text-xs font-semibold text-gray-700 mb-1">
                            Recibido Por (Control de Bienes) <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                               name="recibido_por"
                               id="recibido_por"
                               value="{{ Auth::user()?->name ?? $recibidoPor }}"
                               readonly
                               tabindex="-1"
                               class="block w-full py-2 px-3 text-xs rounded-lg border-gray-300 bg-gray-100 text-gray-700 cursor-not-allowed select-none shadow-xs focus:ring-0 focus:border-gray-300">
                        <p class="text-[11px] text-gray-500 mt-1">
                            <i class="fas fa-lock text-gray-400 mr-0.5"></i> Bloqueado automáticamente al usuario en sesión.
                        </p>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="observaciones" class="block text-xs font-semibold text-gray-700 mb-1">
                            Observaciones Generales del Acta (Opcional)
                        </label>
                        <textarea name="observaciones"
                                  id="observaciones"
                                  rows="2"
                                  placeholder="Notas generales aplicables a la entrega de bienes..."
                                  class="block w-full py-2 px-3 text-xs rounded-lg border-gray-300 focus:border-brand-navy focus:ring-brand-navy shadow-xs placeholder-gray-400">{{ old('observaciones') }}</textarea>
                    </div>
                </div>

                {{-- Botones de pie --}}
                <div class="pt-4 border-t border-gray-100 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3">
                    <a href="{{ $cancelUrl }}"
                       class="inline-flex items-center justify-center px-4 py-2 border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 bg-white hover:bg-gray-50 transition w-full sm:w-auto">
                        Cancelar
                    </a>

                    <button type="submit" 
                            :disabled="!asignacionSeleccionada || bienesDevolver.length === 0"
                            :class="(!asignacionSeleccionada || bienesDevolver.length === 0) ? 'opacity-50 cursor-not-allowed bg-gray-400' : 'bg-brand-navy hover:bg-brand-navy-700'"
                            class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-lg text-xs font-semibold text-white shadow-sm focus:ring-2 focus:ring-brand-gold transition w-full sm:w-auto">
                        <i class="fas fa-check text-xs"></i>
                        Confirmar y Emitir Acta (<span x-text="bienesDevolver.length"></span>)
                    </button>
                </div>
            </div>
        </form>
    </div>

    <script>
        function devolucionForm() {
            return {
                asignaciones: @js($asignacionesData),
                asignacionSeleccionada: @js($preseleccionado),
                busqueda: '',
                desplegableAbierto: false,
                expandidosDropdown: {},

                init() {
                    if (this.asignacionSeleccionada && this.asignacionSeleccionada.bienes && (this.asignacionSeleccionada.bienes.length > 1 || this.asignacionSeleccionada.tipo === 'multiple')) {
                        this.asignacionSeleccionada.bienes.forEach(b => b.seleccionado = false);
                    }
                },

                get bienesDevolver() {
                    if (!this.asignacionSeleccionada || !this.asignacionSeleccionada.bienes) {
                        return [];
                    }
                    return this.asignacionSeleccionada.bienes.filter(b => b.seleccionado);
                },

                coincideBienConBusqueda(b) {
                    const q = this.busqueda.trim().toLowerCase();
                    if (!q || !b) return false;
                    return (b.etiqueta && b.etiqueta.toLowerCase().includes(q))
                        || (b.nombre && b.nombre.toLowerCase().includes(q))
                        || (b.n_serie && b.n_serie.toLowerCase().includes(q))
                        || (b.marca && b.marca.toLowerCase().includes(q))
                        || (b.modelo && b.modelo.toLowerCase().includes(q))
                        || (b.tipo_categoria && b.tipo_categoria.toLowerCase().includes(q))
                        || (b.tipo && b.tipo.toLowerCase().includes(q));
                },

                estaExpandidoDropdown(id) {
                    return !!this.expandidosDropdown[id];
                },

                toggleExpandirDropdown(id) {
                    this.expandidosDropdown[id] = !this.expandidosDropdown[id];
                },

                resumenConteoTipos(item) {
                    if (!item || !Array.isArray(item.bienes)) return '';
                    const disp = item.bienes.filter(b => b.tipo === 'dispositivo').length;
                    const mob = item.bienes.filter(b => b.tipo === 'mobiliario').length;
                    const partes = [];
                    if (disp > 0) partes.push(disp + (disp === 1 ? ' disp.' : ' disp.'));
                    if (mob > 0) partes.push(mob + (mob === 1 ? ' mob.' : ' mob.'));
                    return partes.join(' · ');
                },

                bienesVisiblesEnDropdown(item) {
                    if (!item || !Array.isArray(item.bienes)) return [];
                    if (this.estaExpandidoDropdown(item.id)) {
                        return item.bienes;
                    }
                    const coincidentes = item.bienes.filter(b => this.coincideBienConBusqueda(b));
                    const restantes = item.bienes.filter(b => !this.coincideBienConBusqueda(b));
                    return [...coincidentes, ...restantes].slice(0, 4);
                },

                get asignacionesFiltradas() {
                    const q = this.busqueda.trim().toLowerCase();
                    const qLimpia = q.replace(/[\s\-]+/g, '');
                    if (!q) return [];
                    return this.asignaciones.filter(a => {
                        const coincideNombre = a.destinatario && a.destinatario.toLowerCase().includes(q);
                        const coincideActa = a.acta_codigo && a.acta_codigo.toLowerCase().includes(q);
                        const coincideEtiqueta = a.bien_etiqueta && a.bien_etiqueta.toLowerCase().includes(q);
                        const coincideBien = a.bien_nombre && a.bien_nombre.toLowerCase().includes(q);
                        const coincideArea = a.area && a.area.toLowerCase().includes(q);
                        const coincideSerie = a.bien_serie && a.bien_serie.toLowerCase().includes(q);
                        const coincideCodigo = a.colaborador_codigo && a.colaborador_codigo.toLowerCase().includes(q);
                        const coincideIdentidad = a.colaborador_identidad && a.colaborador_identidad.includes(q);
                        const coincideIdentidadRaw = qLimpia.length >= 3 && a.colaborador_identidad_raw && a.colaborador_identidad_raw.includes(qLimpia);
                        const coincideAlgunBien = Array.isArray(a.bienes) && a.bienes.some(b => this.coincideBienConBusqueda(b));

                        return coincideNombre || coincideActa || coincideEtiqueta || coincideBien || coincideArea || coincideSerie || coincideCodigo || coincideIdentidad || coincideIdentidadRaw || coincideAlgunBien;
                    }).slice(0, 15);
                },

                seleccionarAsignacion(item) {
                    if (item && item.bienes && (item.bienes.length > 1 || item.tipo === 'multiple')) {
                        item.bienes.forEach(b => b.seleccionado = false);
                    }
                    this.asignacionSeleccionada = item;
                    this.busqueda = '';
                    this.desplegableAbierto = false;
                },

                limpiarAsignacion() {
                    this.asignacionSeleccionada = null;
                    this.busqueda = '';
                },

                seleccionarTodos() {
                    if (this.asignacionSeleccionada && this.asignacionSeleccionada.bienes) {
                        this.asignacionSeleccionada.bienes.forEach(b => b.seleccionado = true);
                    }
                },

                deseleccionarTodos() {
                    if (this.asignacionSeleccionada && this.asignacionSeleccionada.bienes) {
                        this.asignacionSeleccionada.bienes.forEach(b => b.seleccionado = false);
                    }
                },

                validarEnvio(e) {
                    if (!this.asignacionSeleccionada) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'warning',
                            title: 'Asignación requerida',
                            text: 'Debe buscar y seleccionar la asignación activa a devolver.',
                            confirmButtonColor: '#002855'
                        });
                        return false;
                    }

                    if (this.bienesDevolver.length === 0) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'warning',
                            title: 'Bienes no seleccionados',
                            text: 'Debe marcar la casilla de al menos un bien para incluir en esta acta de devolución.',
                            confirmButtonColor: '#002855'
                        });
                        return false;
                    }

                    for (const it of this.bienesDevolver) {
                        if (it.estado_devuelto === 'En reparación / En revisión' && (!it.observaciones || !it.observaciones.trim())) {
                            e.preventDefault();
                            Swal.fire({
                                icon: 'warning',
                                title: 'Motivo de taller requerido',
                                text: `Debe describir la falla técnica o motivo de reparación para el bien "${it.etiqueta}" que ingresará a taller.`,
                                confirmButtonColor: '#002855'
                            });
                            return false;
                        }
                    }

                    return true;
                }
            };
        }
    </script>
</x-app-layout>