<x-app-layout>
    <div class="py-6 space-y-6 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8"
        x-data="asignacionForm({
            initialTipo: @js(old('tipo', $tipo)),
            initialIdReferencia: @js(old('id_referencia', $id_referencia ? (int) $id_referencia : null)),
            initialDestino: @js(old('destino', $destinoSugerido ?? 'empleado')),
            initialEmpleadoId: @js(old('empleado_id', '')),
            initialArea: @js(old('area', '')),
            empleados: @js($empleados),
            categoriasDispositivos: @js($categoriasDispositivos),
            categoriasMobiliario: @js($categoriasMobiliario),
            dispositivosDisponibles: @js($dispositivosDisponibles),
            mobiliarioDisponible: @js($mobiliarioDisponible),
            espaciosComunes: @js($espaciosComunes ?? [])
        })">

        {{-- Encabezado --}}
        <div>
            <nav class="flex items-center gap-2 text-xs text-gray-500 mb-1" aria-label="Breadcrumb">
                <a href="{{ route('dashboard') }}" class="hover:text-brand-navy">Inicio</a>
                <span>/</span>
                <a href="{{ route('asignaciones.index') }}" class="hover:text-brand-navy">Asignaciones</a>
                <span>/</span>
                <span class="text-brand-navy font-semibold">Nueva Asignación</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-brand-navy tracking-tight">Nueva Asignación de Inventario</h1>
            <p class="text-sm text-gray-500 mt-0.5">Asigne equipos o mobiliario a colaboradores o dependencias institucionales</p>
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

        <form action="{{ route('asignaciones.store') }}" method="POST" class="space-y-6" @submit="validarEnvio($event)">
            @csrf

            {{-- Inputs ocultos para sincronizar estado con Laravel --}}
            <input type="hidden" name="destino" :value="destino">
            <input type="hidden" name="empleado_id" :value="empleadoId">
            <input type="hidden" name="area" :value="area">
            <input type="hidden" name="tipo" :value="itemsSeleccionados.length > 0 ? itemsSeleccionados[0].tipo : tipo">
            <input type="hidden" name="id_referencia" :value="itemsSeleccionados.length > 0 ? itemsSeleccionados[0].id : ''">

            {{-- Inputs ocultos de la colección de bienes seleccionados --}}
            <template x-for="(it, idx) in itemsSeleccionados" :key="it.uid">
                <div>
                    <input type="hidden" :name="'items[' + idx + '][tipo]'" :value="it.tipo">
                    <input type="hidden" :name="'items[' + idx + '][id]'" :value="it.id">
                </div>
            </template>

            {{-- SECCIÓN 1: DESTINATARIO (Colaborador vs Área Común) --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-5">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-brand-navy text-brand-gold flex items-center justify-center font-bold text-xs">
                            1
                        </span>
                        <h2 class="text-base font-bold text-brand-navy">Destino de la Asignación</h2>
                    </div>
                    <span class="text-xs text-gray-400">¿A quién o a qué espacio se entrega?</span>
                </div>

                {{-- Selector Segmentado: Colaborador vs Área Común --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <button type="button"
                        @click="setDestino('empleado')"
                        :class="destino === 'empleado' ? 'border-brand-navy bg-brand-navy-50/50 ring-2 ring-brand-navy/20 text-brand-navy' : 'border-gray-200 bg-white hover:border-gray-300 text-gray-700'"
                        class="p-4 rounded-xl border text-left flex items-start gap-3 transition">
                        <div class="w-10 h-10 rounded-lg bg-white border border-gray-200 flex items-center justify-center text-brand-navy text-lg shrink-0 shadow-2xs">
                            <i class="fas fa-user-tie" aria-hidden="true"></i>
                        </div>
                        <div>
                            <p class="text-sm font-bold">Colaborador / Empleado</p>
                            <p class="text-xs text-gray-500 mt-0.5">Asignación personal para custodia individual de un empleado.</p>
                        </div>
                    </button>

                    <button type="button"
                        @click="setDestino('area_comun')"
                        :class="destino === 'area_comun' ? 'border-brand-navy bg-brand-navy-50/50 ring-2 ring-brand-navy/20 text-brand-navy' : 'border-gray-200 bg-white hover:border-gray-300 text-gray-700'"
                        class="p-4 rounded-xl border text-left flex items-start gap-3 transition">
                        <div class="w-10 h-10 rounded-lg bg-white border border-gray-200 flex items-center justify-center text-brand-gold-700 text-lg shrink-0 shadow-2xs">
                            <i class="fas fa-building" aria-hidden="true"></i>
                        </div>
                        <div>
                            <p class="text-sm font-bold">Espacio / Área Común</p>
                            <p class="text-xs text-gray-500 mt-0.5">Para routers, salas de juntas, proyectores o recepción sin responsable único.</p>
                        </div>
                    </button>
                </div>

                {{-- CASO A: Búsqueda reactiva instantánea de Colaborador --}}
                <div x-show="destino === 'empleado'" x-cloak class="space-y-4">
                    <div x-show="!empleadoSeleccionado" class="space-y-2">
                        <label class="block text-xs font-semibold text-gray-700">
                            Buscar Colaborador <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                <i class="fas fa-search text-xs" aria-hidden="true"></i>
                            </div>
                            <input type="text"
                                x-model="busquedaEmpleado"
                                placeholder="Escriba el nombre, código (EM001) o número de identidad (DNI)..."
                                class="block w-full pl-9 pr-3 py-2.5 text-xs rounded-lg border-gray-300 focus:border-brand-navy focus:ring-brand-navy shadow-xs placeholder-gray-400">
                        </div>

                        {{-- Lista de coincidencias instantáneas en memoria (solo visible al escribir) --}}
                        <div x-show="busquedaEmpleado.trim().length > 0" class="border border-gray-200 rounded-xl overflow-hidden shadow-xs bg-white max-h-60 overflow-y-auto divide-y divide-gray-100 mt-1">
                            <template x-for="emp in empleadosFiltrados" :key="emp.id">
                                <button type="button"
                                    @click="seleccionarEmpleado(emp)"
                                    class="w-full text-left px-4 py-2.5 hover:bg-brand-navy-50/50 flex items-center justify-between transition group">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-brand-navy text-brand-gold flex items-center justify-center font-bold text-xs shrink-0">
                                            <span x-text="emp.nombre_completo.charAt(0).toUpperCase()"></span>
                                        </div>
                                        <div>
                                            <p class="text-xs font-bold text-gray-900 group-hover:text-brand-navy" x-text="emp.nombre_completo"></p>
                                            <p class="text-[11px] text-gray-500">
                                                <span class="font-mono font-semibold text-brand-navy" x-text="emp.codigo"></span> &bull;
                                                <span x-text="emp.identidad || 'Sin DNI'"></span> &bull;
                                                <span class="text-gray-400" x-text="emp.gerencia"></span> &bull;
                                                <span class="font-semibold text-brand-navy" x-text="'Sede ' + (emp.ubicacion || 'Choluteca')"></span>
                                            </p>
                                        </div>
                                    </div>
                                    <span class="text-[11px] font-semibold text-brand-navy group-hover:text-brand-gold-700">Seleccionar →</span>
                                </button>
                            </template>
                            <div x-show="empleadosFiltrados.length === 0" class="py-6 text-center text-gray-400 text-xs">
                                <i class="fas fa-user-slash text-base mb-1" aria-hidden="true"></i>
                                <p>No se encontraron colaboradores que coincidan con la búsqueda.</p>
                            </div>
                        </div>
                        <p x-show="busquedaEmpleado.trim().length === 0" class="text-[11px] text-gray-400 mt-1">
                            <i class="fas fa-info-circle text-[10px] mr-1"></i> Escriba para buscar por nombre, código correlativo o número de identidad.
                        </p>
                    </div>

                    {{-- Ficha del empleado seleccionado --}}
                    <div x-show="empleadoSeleccionado" x-cloak class="p-4 rounded-xl border border-brand-navy/30 bg-brand-navy-50/40 flex items-center justify-between">
                        <div class="flex items-center gap-3.5">
                            <div class="w-11 h-11 rounded-xl bg-brand-navy text-brand-gold flex items-center justify-center font-bold text-base shadow-xs">
                                <span x-text="empleadoSeleccionado ? empleadoSeleccionado.nombre_completo.charAt(0).toUpperCase() : ''"></span>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-brand-navy text-white" x-text="empleadoSeleccionado ? empleadoSeleccionado.codigo : ''"></span>
                                    <h3 class="text-sm font-bold text-brand-navy" x-text="empleadoSeleccionado ? empleadoSeleccionado.nombre_completo : ''"></h3>
                                </div>
                                <p class="text-xs text-gray-600 mt-0.5">
                                    <strong>DNI:</strong> <span x-text="empleadoSeleccionado ? (empleadoSeleccionado.identidad || 'N/A') : ''"></span> &bull;
                                    <strong>Sede:</strong> <span class="font-semibold text-brand-navy" x-text="empleadoSeleccionado ? ('Sede ' + (empleadoSeleccionado.ubicacion || 'Choluteca')) : ''"></span> &bull;
                                    <strong>Área / Gerencia:</strong> <span class="font-semibold text-brand-navy" x-text="empleadoSeleccionado ? (empleadoSeleccionado.gerencia || 'N/A') : ''"></span>
                                </p>
                            </div>
                        </div>
                        <button type="button" @click="deseleccionarEmpleado()" class="text-xs text-red-600 hover:text-red-800 font-semibold px-3 py-1.5 rounded-lg hover:bg-white/80 transition">
                            <i class="fas fa-times mr-1" aria-hidden="true"></i> Cambiar
                        </button>
                    </div>
                </div>

                {{-- CASO B: Área Común / Espacio --}}
                <div x-show="destino === 'area_comun'" x-cloak class="space-y-4">
                    {{-- Selector de Sede Institucional para Área Común --}}
                    <div class="space-y-2">
                        <label class="block text-xs font-semibold text-gray-700">
                            Sede Institucional del Espacio Común <span class="text-red-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                            @foreach (\App\Models\Empleado::UBICACIONES as $sedeOpt)
                                <button type="button"
                                    @click="setSedeAreaComun(@js($sedeOpt))"
                                    :class="sedeAreaComun === @js($sedeOpt) ? 'border-brand-navy bg-brand-navy text-white font-bold shadow-xs' : 'border-gray-200 bg-gray-50 text-gray-700 hover:bg-gray-100'"
                                    class="px-3 py-2 text-xs rounded-lg border text-center inline-flex items-center justify-center gap-1.5 transition cursor-pointer">
                                    <i class="fas fa-location-dot text-[10px]" :class="sedeAreaComun === @js($sedeOpt) ? 'text-brand-gold' : 'text-gray-400'" aria-hidden="true"></i>
                                    <span>Sede {{ $sedeOpt }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <label class="block text-xs font-semibold text-gray-700">
                                Espacio / Área Común <span class="text-red-500">*</span>
                            </label>
                            <span class="text-[11px] text-gray-400" x-text="espaciosComunesSugeridos.length + ' registrados'"></span>
                        </div>

                        {{-- Buscador inteligente de espacios comunes --}}
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                <i class="fas fa-search text-xs" aria-hidden="true"></i>
                            </div>
                            <input type="text"
                                x-model="busquedaEspacioComun"
                                @keydown.enter.prevent="if (puedeCrearNuevoEspacio) crearYSeleccionarEspacio()"
                                placeholder="Buscar espacio común o escribir uno nuevo si no existe..."
                                class="block w-full pl-9 pr-8 py-2 text-xs rounded-lg border-gray-300 focus:border-brand-navy focus:ring-brand-navy shadow-xs placeholder-gray-400">
                            <button type="button"
                                x-show="busquedaEspacioComun.trim().length > 0"
                                @click="busquedaEspacioComun = ''"
                                class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer"
                                title="Limpiar búsqueda">
                                <i class="fas fa-times text-xs" aria-hidden="true"></i>
                            </button>
                        </div>

                        {{-- Cuadrícula de espacios comunes con scroll interno --}}
                        <div class="max-h-44 overflow-y-auto p-1 rounded-xl border border-gray-200 bg-gray-50/40">
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                <template x-for="espacio in espaciosComunesFiltrados" :key="espacio">
                                    <button type="button"
                                        @click="seleccionarEspacioComun(espacio)"
                                        :class="area === espacio ? 'bg-brand-navy text-white font-bold border-brand-navy shadow-xs' : 'bg-white text-gray-700 hover:bg-gray-100 border-gray-200'"
                                        class="px-3 py-2 text-xs rounded-lg border text-center transition cursor-pointer flex items-center justify-center gap-1.5">
                                        <i x-show="area === espacio" class="fas fa-check text-[10px] text-brand-gold shrink-0" aria-hidden="true"></i>
                                        <span class="truncate" x-text="espacio" :title="espacio"></span>
                                    </button>
                                </template>
                            </div>

                            {{-- Opción dinámica para crear nuevo espacio si no coincide con ninguno existente --}}
                            <div x-show="puedeCrearNuevoEspacio" x-cloak class="mt-2 pt-2 border-t border-gray-200">
                                <button type="button"
                                    @click="crearYSeleccionarEspacio()"
                                    class="w-full px-3 py-2 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-semibold flex items-center justify-center gap-2 transition cursor-pointer">
                                    <i class="fas fa-plus-circle text-emerald-600" aria-hidden="true"></i>
                                    <span>Agregar y seleccionar nuevo espacio: "<strong x-text="busquedaEspacioComun.trim()"></strong>"</span>
                                </button>
                            </div>

                            <div x-show="espaciosComunesFiltrados.length === 0 && !puedeCrearNuevoEspacio" class="py-4 text-center text-xs text-gray-400">
                                No se encontraron espacios comunes.
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Campo Área o Departamento (SOLO LECTURA: viene del colaborador o del catálogo inteligente) --}}
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="area" class="block text-xs font-semibold text-gray-700">
                            Área o Dependencia Institucional <span class="text-red-500">*</span>
                        </label>
                        <span x-show="destino === 'empleado'" class="text-[11px] text-gray-400 font-medium">
                            <i class="fas fa-lock text-[10px] mr-1" aria-hidden="true"></i> Obtenida automáticamente del colaborador
                        </span>
                        <span x-show="destino === 'area_comun'" x-cloak class="text-[11px] text-gray-400 font-medium">
                            <i class="fas fa-check-circle text-[10px] text-emerald-600 mr-1" aria-hidden="true"></i> Seleccionada del catálogo de espacios comunes
                        </span>
                    </div>
                    <input type="text"
                        name="area"
                        id="area"
                        x-model="area"
                        required
                        readonly
                        placeholder="Seleccione un colaborador o espacio común arriba..."
                        class="block w-full py-2 px-3 text-xs rounded-lg shadow-xs bg-gray-100 text-gray-700 font-medium cursor-not-allowed border-gray-200">
                </div>
            </div>

            {{-- SECCIÓN 2: SELECCIÓN DEL BIEN POR CATEGORÍA Y BUSCADOR --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-5">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-brand-navy text-brand-gold flex items-center justify-center font-bold text-xs">
                            2
                        </span>
                        <h2 class="text-base font-bold text-brand-navy">Bienes a Asignar en esta Acta</h2>
                    </div>
                    <span class="text-xs text-gray-400">Puedes agregar uno o varios bienes (equipos y/o muebles)</span>
                </div>

                {{-- Resumen de Bienes Agregados a esta Asignación --}}
                <div class="rounded-xl border border-brand-navy/30 bg-brand-navy-50/30 p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-brand-navy uppercase tracking-wider flex items-center gap-1.5">
                            <i class="fas fa-list-check text-brand-gold"></i>
                            Bienes seleccionados para el acta (<span x-text="itemsSeleccionados.length"></span>)
                        </span>
                        <span x-show="itemsSeleccionados.length > 0" x-cloak
                            class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-full">
                            Listos para incluir en el acta
                        </span>
                    </div>

                    {{-- Lista de bienes agregados --}}
                    <div x-show="itemsSeleccionados.length > 0" x-cloak class="divide-y divide-gray-200 bg-white rounded-lg border border-gray-200 overflow-hidden shadow-2xs">
                        <template x-for="(it, idx) in itemsSeleccionados" :key="it.uid">
                            <div class="p-3 flex items-center justify-between gap-3 hover:bg-gray-50/70 transition">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-xs font-bold shrink-0"
                                        :class="it.tipo === 'dispositivo' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800'">
                                        <i :class="it.tipo === 'dispositivo' ? 'fas fa-laptop' : 'fas fa-chair'"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-mono text-xs font-bold text-brand-navy bg-gray-100 px-2 py-0.5 rounded border border-gray-200" x-text="it.etiqueta"></span>
                                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full"
                                                :class="it.tipo === 'dispositivo' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-amber-50 text-amber-700 border border-amber-200'"
                                                x-text="it.tipo === 'dispositivo' ? 'Dispositivo' : 'Mobiliario'"></span>
                                            <span class="text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded-full" x-text="it.estado"></span>
                                        </div>
                                        <p class="text-xs font-bold text-gray-900 mt-0.5 truncate" x-text="it.nombre"></p>
                                        <p class="text-[11px] text-gray-500 font-mono" x-show="it.n_serie" x-text="'S/N: ' + it.n_serie"></p>
                                        <p class="text-[11px] text-slate-500 truncate" x-show="it.especificaciones" x-text="it.especificaciones"></p>
                                    </div>
                                </div>

                                <button type="button" @click="quitarItem(it.uid)"
                                    title="Quitar este bien de la asignación"
                                    class="p-1.5 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition shrink-0 cursor-pointer">
                                    <i class="fas fa-trash-alt text-xs"></i>
                                </button>
                            </div>
                        </template>
                    </div>

                    {{-- Estado vacío de la canasta --}}
                    <div x-show="itemsSeleccionados.length === 0" class="py-6 text-center text-gray-400 text-xs bg-white rounded-lg border border-dashed border-gray-300">
                        <i class="fas fa-inbox text-2xl mb-1 text-gray-300 block"></i>
                        Aún no has agregado ningún bien. Busca y selecciona los equipos o muebles abajo para agregarlos a esta acta.
                    </div>
                </div>

                {{-- Catálogo de Bienes Disponibles --}}
                <div class="space-y-4 pt-3 border-t border-gray-100">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-700 uppercase tracking-wider">Catálogo de Bienes Disponibles</span>
                        {{-- Selector Tipo de Bien (Dispositivo vs Mobiliario) --}}
                        <div class="flex items-center gap-2">
                            <button type="button"
                                @click="setTipo('dispositivo')"
                                :class="tipo === 'dispositivo' ? 'bg-brand-navy text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer">
                                <i class="fas fa-laptop text-[11px]"></i> Dispositivos
                            </button>
                            <button type="button"
                                @click="setTipo('mobiliario')"
                                :class="tipo === 'mobiliario' ? 'bg-brand-navy text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer">
                                <i class="fas fa-chair text-[11px]"></i> Mobiliario
                            </button>
                        </div>
                    </div>

                    {{-- Pestañas completas de Categorías Institucionales --}}
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-600">Filtrar por Categoría:</label>
                        <div class="flex flex-wrap gap-1.5 max-h-32 overflow-y-auto p-1 bg-gray-50/60 rounded-xl border border-gray-200">
                            <button type="button"
                                @click="categoria = ''"
                                :class="categoria === '' ? 'bg-brand-navy text-white font-semibold' : 'bg-white text-gray-700 hover:bg-gray-100 border border-gray-200'"
                                class="px-2.5 py-1 rounded-lg text-xs transition">
                                Todas
                            </button>
                            <template x-for="cat in categoriasActuales" :key="cat">
                                <button type="button"
                                    @click="categoria = cat"
                                    :class="categoria === cat ? 'bg-brand-navy text-white font-semibold' : 'bg-white text-gray-700 hover:bg-gray-100 border border-gray-200'"
                                    class="px-2.5 py-1 rounded-lg text-xs transition capitalize"
                                    x-text="cat">
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Aviso de Sede activa (Colaborador o Área Común) --}}
                    <div x-show="(destino === 'empleado' && empleadoSeleccionado) || (destino === 'area_comun' && sedeAreaComun)" class="p-2.5 rounded-lg bg-blue-50/80 border border-blue-200 text-xs text-blue-900 flex flex-wrap items-center justify-between gap-2">
                        <span class="flex items-center gap-1.5 font-medium">
                            <i class="fas fa-location-dot text-brand-navy"></i>
                            <span>Bienes disponibles en <strong class="text-brand-navy">Sede <span x-text="destino === 'empleado' ? (empleadoSeleccionado ? empleadoSeleccionado.ubicacion : '') : sedeAreaComun"></span></strong></span>
                        </span>
                        <div class="flex items-center gap-2">
                            <div x-show="destino === 'area_comun'" class="inline-flex rounded-lg border border-blue-200 bg-white p-0.5 text-[11px]">
                                <button type="button"
                                    @click="soloAreaComun = false"
                                    :class="!soloAreaComun ? 'bg-brand-navy text-white font-semibold' : 'text-gray-600 hover:text-brand-navy'"
                                    class="px-2 py-0.5 rounded-md transition cursor-pointer">
                                    Todos
                                </button>
                                <button type="button"
                                    @click="soloAreaComun = true"
                                    :class="soloAreaComun ? 'bg-amber-600 text-white font-semibold' : 'text-gray-600 hover:text-amber-700'"
                                    class="px-2 py-0.5 rounded-md transition cursor-pointer">
                                    Solo Área Común
                                </button>
                            </div>
                            <span class="text-[11px] font-bold text-brand-navy bg-white px-2 py-0.5 rounded border border-blue-200 shadow-2xs" x-text="itemsFiltrados.length + (itemsFiltrados.length === 1 ? ' bien' : ' bienes')"></span>
                        </div>
                    </div>

                    {{-- Buscador del bien --}}
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-search text-xs" aria-hidden="true"></i>
                        </div>
                        <input type="text"
                            x-model="busquedaItem"
                            placeholder="Buscar por nombre del bien, número de serie o correlativo..."
                            class="block w-full pl-9 pr-3 py-2 text-xs rounded-lg border-gray-300 focus:border-brand-navy focus:ring-brand-navy shadow-xs placeholder-gray-400">
                    </div>

                    {{-- Cuadrícula de bienes disponibles filtrados en memoria --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-h-72 overflow-y-auto p-1">
                        <template x-for="item in itemsFiltrados" :key="item.id">
                            <div class="p-3.5 rounded-xl border border-gray-200 hover:border-brand-navy hover:shadow-xs transition bg-white flex flex-col justify-between"
                                :class="estaAgregado(item) ? 'ring-1 ring-emerald-500 bg-emerald-50/20' : ''">
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-mono text-[11px] font-bold text-brand-navy bg-gray-100 px-2 py-0.5 rounded border border-gray-200" x-text="item.etiqueta"></span>
                                            <span class="text-[10px] px-2 py-0.5 rounded-full font-semibold bg-blue-50 text-brand-navy border border-blue-200 inline-flex items-center gap-1">
                                                <i class="fas fa-location-dot text-[9px]" aria-hidden="true"></i>
                                                <span x-text="'Sede ' + (item.ubicacion || 'Choluteca')"></span>
                                            </span>
                                            <template x-if="item.es_area_comun">
                                                <span class="text-[10px] px-2 py-0.5 rounded-full font-semibold bg-amber-50 text-amber-800 border border-amber-200 inline-flex items-center gap-1">
                                                    <i class="fas fa-building text-[9px]" aria-hidden="true"></i> Área Común
                                                </span>
                                            </template>
                                        </div>
                                        <span class="text-[10px] px-2 py-0.5 rounded-full font-semibold bg-emerald-50 text-emerald-700" x-text="item.estado"></span>
                                    </div>
                                    <p class="text-xs font-bold text-gray-900 mt-2" x-text="item.nombre"></p>
                                    <p class="text-[11px] text-gray-500 mt-0.5" x-show="item.n_serie">
                                        <strong>S/N:</strong> <span class="font-mono" x-text="item.n_serie"></span>
                                    </p>
                                    <p class="text-[11px] text-gray-500" x-show="item.marca">
                                        <span x-text="item.marca"></span> <span x-show="item.modelo" x-text="'/ ' + item.modelo"></span>
                                    </p>
                                    <p class="text-[11px] text-slate-500 mt-1 flex items-start gap-1 font-sans" x-show="item.especificaciones">
                                        <i class="fas fa-microchip text-[10px] text-slate-400 mt-0.5 shrink-0" aria-hidden="true"></i>
                                        <span x-text="item.especificaciones"></span>
                                    </p>
                                </div>
                                <div class="mt-3 pt-2 border-t border-gray-100 flex justify-end">
                                    <template x-if="estaAgregado(item)">
                                        <span class="inline-flex items-center gap-1 px-3 py-1 bg-emerald-100 text-emerald-800 text-[11px] font-bold rounded-lg border border-emerald-300">
                                            <i class="fas fa-check text-[10px]"></i> Agregado al acta
                                        </span>
                                    </template>
                                    <template x-if="!estaAgregado(item)">
                                        <button type="button"
                                            @click="agregarItem(item)"
                                            class="px-3 py-1 bg-brand-navy hover:bg-brand-navy-800 text-white text-[11px] font-semibold rounded-lg shadow-2xs transition cursor-pointer">
                                            + Agregar al acta
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <div x-show="itemsFiltrados.length === 0" class="col-span-full py-8 text-center text-gray-400">
                            <i class="fas fa-boxes text-2xl mb-1" aria-hidden="true"></i>
                            <template x-if="destino === 'empleado' && !empleadoSeleccionado">
                                <p class="text-xs font-semibold text-gray-500">Seleccione primero a un colaborador en el Paso 1 para cargar los bienes de su sede.</p>
                            </template>
                            <template x-if="destino === 'empleado' && empleadoSeleccionado">
                                <p class="text-xs font-semibold text-gray-500">No hay bienes disponibles en Sede <span x-text="empleadoSeleccionado.ubicacion"></span> para esta categoría o búsqueda.</p>
                            </template>
                            <template x-if="destino === 'area_comun' && !sedeAreaComun">
                                <p class="text-xs font-semibold text-gray-500">Seleccione primero la sede institucional del espacio común en el Paso 1 para cargar los bienes disponibles.</p>
                            </template>
                            <template x-if="destino === 'area_comun' && sedeAreaComun">
                                <p class="text-xs font-semibold text-gray-500">No hay bienes disponibles en Sede <span x-text="sedeAreaComun"></span> para esta categoría o búsqueda.</p>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            {{-- SECCIÓN 3: FECHA, RESPONSABLE DE ENTREGA Y OBSERVACIONES --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-brand-navy text-brand-gold flex items-center justify-center font-bold text-xs">
                            3
                        </span>
                        <h2 class="text-base font-bold text-brand-navy">Datos Administrativos y Acta</h2>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- Fecha de Entrega --}}
                    <div>
                        <label for="fecha_entrega" class="block text-xs font-semibold text-gray-700 mb-1">
                            Fecha de Entrega <span class="text-red-500">*</span>
                        </label>
                        <input type="date"
                            name="fecha_entrega"
                            id="fecha_entrega"
                            value="{{ old('fecha_entrega', date('Y-m-d')) }}"
                            required
                            class="block w-full py-2 px-3 text-xs rounded-lg border-gray-300 focus:border-brand-navy focus:ring-brand-navy shadow-xs">
                    </div>

                    {{-- Entregado por --}}
                    <div>
                        <label for="entregado_por" class="block text-xs font-semibold text-gray-700 mb-1">
                            Entregado por (Responsable CCISur) <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                            name="entregado_por"
                            id="entregado_por"
                            value="{{ Auth::user()?->name }}"
                            readonly
                            tabindex="-1"
                            class="block w-full py-2 px-3 text-xs rounded-lg border-gray-300 bg-gray-100 text-gray-700 cursor-not-allowed select-none shadow-xs focus:ring-0 focus:border-gray-300">
                        <p class="text-[11px] text-gray-500 mt-1">
                            <i class="fas fa-lock text-gray-400 mr-0.5"></i> Bloqueado automáticamente al usuario en sesión.
                        </p>
                    </div>

                    {{-- Observaciones --}}
                    <div class="sm:col-span-2">
                        <label for="observaciones" class="block text-xs font-semibold text-gray-700 mb-1">
                            Observaciones o Notas Particulares (Opcional)
                        </label>
                        <textarea name="observaciones"
                            id="observaciones"
                            rows="3"
                            placeholder="Detalles sobre accesorios incluidos (cargador, funda), condiciones especiales o motivo de la entrega..."
                            class="block w-full py-2 px-3 text-xs rounded-lg border-gray-300 focus:border-brand-navy focus:ring-brand-navy shadow-xs">{{ old('observaciones') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Botones de pie --}}
            <div class="flex items-center justify-between pt-2">
                <a href="{{ route('asignaciones.index') }}"
                    class="inline-flex items-center text-xs font-semibold text-gray-600 hover:text-brand-navy transition">
                    <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Volver al listado
                </a>
                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 px-6 py-2.5 bg-brand-navy hover:bg-brand-navy-800 text-white rounded-lg text-xs font-semibold uppercase tracking-wider shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-gold transition">
                    <i class="fas fa-file-signature text-brand-gold" aria-hidden="true"></i>
                    Generar Asignación y Acta
                </button>
            </div>
        </form>
    </div>

    {{-- Script Alpine.js totalmente reactivo en cliente (Sin XSS y sin latencia) --}}
    <script>
        function asignacionForm(config) {
            return {
                itemsSeleccionados: [],
                tipo: config.initialTipo || 'dispositivo',
                idReferencia: config.initialIdReferencia || '',
                destino: config.initialDestino || 'empleado',
                sedeAreaComun: '',
                soloAreaComun: false,
                empleadoId: config.initialEmpleadoId || '',
                empleadoSeleccionado: null,
                busquedaEmpleado: '',
                busquedaEspacioComun: '',
                area: config.initialArea || '',
                categoria: '',
                busquedaItem: '',
                empleados: config.empleados || [],
                categoriasDispositivos: config.categoriasDispositivos || [],
                categoriasMobiliario: config.categoriasMobiliario || [],
                dispositivosDisponibles: config.dispositivosDisponibles || [],
                mobiliarioDisponible: config.mobiliarioDisponible || [],
                espaciosComunesSugeridos: (config.espaciosComunes && config.espaciosComunes.length > 0)
                    ? [...config.espaciosComunes]
                    : [
                        'Sala de Juntas Principal',
                        'Recepción y Lobby',
                        'Salón de Eventos CCISur',
                        'Área de Cómputo / Servidores',
                        'Presidencia',
                        'Dirección Ejecutiva',
                        'Pasillos y Áreas Generales'
                    ],

                normalizarTexto(str) {
                    return (str || '')
                        .toString()
                        .normalize('NFD')
                        .replace(/[\u0300-\u036f]/g, '')
                        .replace(/\s+/g, ' ')
                        .trim()
                        .toLowerCase();
                },

                get espaciosComunesFiltrados() {
                    const q = this.normalizarTexto(this.busquedaEspacioComun);
                    if (!q) {
                        return this.espaciosComunesSugeridos;
                    }
                    return this.espaciosComunesSugeridos.filter(e => this.normalizarTexto(e).includes(q));
                },

                get puedeCrearNuevoEspacio() {
                    const limpio = (this.busquedaEspacioComun || '').replace(/\s+/g, ' ').trim();
                    if (limpio.length < 2) {
                        return false;
                    }
                    const clave = this.normalizarTexto(limpio);
                    return !this.espaciosComunesSugeridos.some(e => this.normalizarTexto(e) === clave);
                },

                seleccionarEspacioComun(espacio) {
                    this.area = espacio;
                    this.busquedaEspacioComun = '';
                },

                crearYSeleccionarEspacio() {
                    const limpio = (this.busquedaEspacioComun || '').replace(/\s+/g, ' ').trim();
                    if (limpio.length < 2) {
                        return;
                    }
                    const clave = this.normalizarTexto(limpio);
                    const existente = this.espaciosComunesSugeridos.find(e => this.normalizarTexto(e) === clave);
                    if (existente) {
                        this.seleccionarEspacioComun(existente);
                        return;
                    }
                    this.espaciosComunesSugeridos.push(limpio);
                    this.area = limpio;
                    this.busquedaEspacioComun = '';
                },

                init() {
                    // Si viene un empleado preseleccionado por old()
                    if (this.empleadoId) {
                        const foundEmp = this.empleados.find(e => e.id == this.empleadoId);
                        if (foundEmp) {
                            this.empleadoSeleccionado = foundEmp;
                            this.area = foundEmp.gerencia || this.area;
                        }
                    }

                    // Si viene un bien preseleccionado por URL
                    if (this.idReferencia) {
                        const items = this.tipo === 'dispositivo' ? this.dispositivosDisponibles : this.mobiliarioDisponible;
                        const found = items.find(i => i.id == this.idReferencia);
                        if (found) {
                            if (this.destino === 'area_comun' && found.ubicacion) {
                                this.sedeAreaComun = found.ubicacion;
                            }
                            this.agregarItem(found);
                        }
                    }
                },

                setSedeAreaComun(nuevaSede) {
                    if (this.sedeAreaComun === nuevaSede) {
                        return;
                    }
                    const incompatibles = this.itemsSeleccionados.filter(i => i.ubicacion && i.ubicacion !== nuevaSede);
                    if (incompatibles.length > 0) {
                        this.itemsSeleccionados = this.itemsSeleccionados.filter(i => !i.ubicacion || i.ubicacion === nuevaSede);
                    }
                    this.sedeAreaComun = nuevaSede;
                },

                get categoriasActuales() {
                    return this.tipo === 'dispositivo' ? this.categoriasDispositivos : this.categoriasMobiliario;
                },

                agregarItem(item) {
                    const uid = this.tipo + '_' + item.id;
                    if (this.itemsSeleccionados.some(i => i.uid === uid)) {
                        return;
                    }

                    // Validar compatibilidad con colaborador
                    if (this.destino === 'empleado') {
                        if (!this.empleadoSeleccionado) {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'info',
                                    title: 'Seleccione primero al colaborador',
                                    text: 'Para asegurar la concordancia de sede institucional, seleccione al colaborador en el Paso 1 antes de agregar bienes.',
                                    confirmButtonColor: '#002855'
                                });
                            }
                            return;
                        }

                        if (item.ubicacion && this.empleadoSeleccionado.ubicacion && item.ubicacion !== this.empleadoSeleccionado.ubicacion) {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Sedes no coincidentes',
                                    text: `El bien pertenece a Sede ${item.ubicacion} y el colaborador pertenece a Sede ${this.empleadoSeleccionado.ubicacion}. No se pueden combinar bienes de distintas sedes.`,
                                    confirmButtonColor: '#002855'
                                });
                            }
                            return;
                        }

                        if (item.es_area_comun) {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Bien exclusivo de área común',
                                    text: 'Este bien está catalogado para uso exclusivo en áreas comunes o infraestructura institucional.',
                                    confirmButtonColor: '#002855'
                                });
                            }
                            return;
                        }
                    }

                    // Si es área común, validar consistencia de sede entre bienes
                    if (this.destino === 'area_comun' && this.itemsSeleccionados.length > 0) {
                        const primerItem = this.itemsSeleccionados[0];
                        if (primerItem.ubicacion && item.ubicacion && primerItem.ubicacion !== item.ubicacion) {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Sedes diferentes',
                                    text: `Ya tiene bienes de Sede ${primerItem.ubicacion} en esta acta. No se pueden mezclar bienes de Sede ${item.ubicacion} en una misma entrega.`,
                                    confirmButtonColor: '#002855'
                                });
                            }
                            return;
                        }
                    }

                    this.itemsSeleccionados.push({
                        uid: uid,
                        tipo: this.tipo,
                        id: item.id,
                        nombre: item.nombre,
                        etiqueta: item.etiqueta,
                        estado: item.estado,
                        n_serie: item.n_serie || null,
                        marca: item.marca || null,
                        modelo: item.modelo || null,
                        ubicacion: item.ubicacion,
                        es_area_comun: item.es_area_comun || false,
                        especificaciones: item.especificaciones || null
                    });
                },

                quitarItem(uid) {
                    this.itemsSeleccionados = this.itemsSeleccionados.filter(i => i.uid !== uid);
                },

                estaAgregado(item) {
                    const uid = this.tipo + '_' + item.id;
                    return this.itemsSeleccionados.some(i => i.uid === uid);
                },

                get empleadosFiltrados() {
                    const q = this.busquedaEmpleado.trim().toLowerCase();
                    if (!q) {
                        return [];
                    }
                    const qLimpia = q.replace(/[\s\-]+/g, '');

                    return this.empleados.filter(e => {
                        // Si ya hay un bien seleccionado (ej. preseleccionado por URL), restringir a colaboradores de su misma sede
                        if (this.itemSeleccionado && this.itemSeleccionado.ubicacion && e.ubicacion) {
                            if (e.ubicacion !== this.itemSeleccionado.ubicacion) {
                                return false;
                            }
                        }

                        const nombre = (e.nombre_completo || '').toLowerCase();
                        const identidad = (e.identidad || '').toLowerCase();
                        const identidadRaw = (e.identidad_raw || '').toLowerCase();
                        const codigo = (e.codigo || '').toLowerCase();
                        const gerencia = (e.gerencia || '').toLowerCase();
                        const ubicacion = (e.ubicacion || '').toLowerCase();

                        return nombre.includes(q)
                            || identidad.includes(q)
                            || (qLimpia.length > 0 && identidadRaw.includes(qLimpia))
                            || codigo.includes(q)
                            || gerencia.includes(q)
                            || ubicacion.includes(q);
                    }).slice(0, 20);
                },

                get itemsFiltrados() {
                    const items = this.tipo === 'dispositivo' ? this.dispositivosDisponibles : this.mobiliarioDisponible;
                    const cat = this.categoria.trim().toLowerCase();
                    const q = this.busquedaItem.trim().toLowerCase();

                    // Si es a un colaborador pero aún no se ha seleccionado, no listar para exigir contexto de sede
                    if (this.destino === 'empleado' && !this.empleadoSeleccionado) {
                        return [];
                    }

                    // Si es a un área común pero aún no se ha seleccionado la sede, no listar para exigir contexto de sede
                    if (this.destino === 'area_comun' && !this.sedeAreaComun) {
                        return [];
                    }

                    const filtrados = items.filter(item => {
                        // Si la asignación es a un empleado individual, excluir bienes exclusivos de infraestructura / área común
                        if (this.destino === 'empleado' && item.es_area_comun) {
                            return false;
                        }

                        // Si hay un empleado seleccionado, mostrar ÚNICAMENTE bienes de su misma sede física
                        if (this.destino === 'empleado' && this.empleadoSeleccionado && this.empleadoSeleccionado.ubicacion) {
                            if (item.ubicacion !== this.empleadoSeleccionado.ubicacion) {
                                return false;
                            }
                        }

                        // Si es área común, mostrar ÚNICAMENTE bienes de la sede seleccionada
                        if (this.destino === 'area_comun' && this.sedeAreaComun) {
                            if (item.ubicacion !== this.sedeAreaComun) {
                                return false;
                            }
                            if (this.soloAreaComun && !item.es_area_comun) {
                                return false;
                            }
                        }

                        if (cat && (item.tipo || '').toLowerCase() !== cat) {
                            return false;
                        }
                        if (q) {
                            const nombre = (item.nombre || '').toLowerCase();
                            const etiqueta = (item.etiqueta || '').toLowerCase();
                            const serie = (item.n_serie || '').toLowerCase();
                            const marca = (item.marca || '').toLowerCase();
                            const modelo = (item.modelo || '').toLowerCase();
                            const specs = (item.especificaciones || '').toLowerCase();
                            return nombre.includes(q) || etiqueta.includes(q) || serie.includes(q) || marca.includes(q) || modelo.includes(q) || specs.includes(q);
                        }
                        return true;
                    });

                    // En Área Común, priorizar visualmente arriba los bienes catalogados como Área Común
                    if (this.destino === 'area_comun') {
                        return [...filtrados].sort((a, b) => Number(Boolean(b.es_area_comun)) - Number(Boolean(a.es_area_comun)));
                    }

                    return filtrados;
                },

                setDestino(nuevoDestino) {
                    this.destino = nuevoDestino;
                    if (nuevoDestino === 'empleado') {
                        // Si había bienes exclusivos de área común en la canasta, quitarlos con aviso
                        const tienenAreaComun = this.itemsSeleccionados.some(i => i.es_area_comun);
                        if (tienenAreaComun) {
                            this.itemsSeleccionados = this.itemsSeleccionados.filter(i => !i.es_area_comun);
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'info',
                                    title: 'Bienes de Área Común Removidos',
                                    text: 'Se han removido de la lista los bienes exclusivos para áreas comunes o infraestructura, ya que la asignación es a un colaborador individual.',
                                    confirmButtonColor: '#002855'
                                });
                            }
                        }
                        this.empleadoId = '';
                        this.empleadoSeleccionado = null;
                        this.busquedaEmpleado = '';
                        this.area = '';
                    } else if (nuevoDestino === 'area_comun') {
                        this.empleadoId = '';
                        this.empleadoSeleccionado = null;
                        this.busquedaEmpleado = '';
                        this.area = '';
                        if (!this.sedeAreaComun && this.itemsSeleccionados.length > 0 && this.itemsSeleccionados[0].ubicacion) {
                            this.sedeAreaComun = this.itemsSeleccionados[0].ubicacion;
                        }
                    } else if (this.empleadoSeleccionado) {
                        this.area = this.empleadoSeleccionado.gerencia || '';
                    }
                },

                setTipo(nuevoTipo) {
                    this.tipo = nuevoTipo;
                    this.categoria = '';
                },

                seleccionarEmpleado(emp) {
                    this.empleadoSeleccionado = emp;
                    this.empleadoId = emp.id;
                    this.busquedaEmpleado = '';
                    this.area = emp.gerencia || '';

                    // Si ya había bienes de otra sede en la canasta, alertar y removerlos
                    const incompatibles = this.itemsSeleccionados.filter(i => i.ubicacion && emp.ubicacion && i.ubicacion !== emp.ubicacion);
                    if (incompatibles.length > 0) {
                        this.itemsSeleccionados = this.itemsSeleccionados.filter(i => !i.ubicacion || !emp.ubicacion || i.ubicacion === emp.ubicacion);
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Sedes no coincidentes',
                                text: `Se removieron ${incompatibles.length} bien(es) que pertenecían a una sede diferente a la del colaborador seleccionado (Sede ${emp.ubicacion}).`,
                                confirmButtonColor: '#002855'
                            });
                        }
                    }
                },

                deseleccionarEmpleado() {
                    this.empleadoSeleccionado = null;
                    this.empleadoId = '';
                    this.area = '';
                    // Al deseleccionar el colaborador, vaciar también la canasta para evitar inconsistencia de sede
                    if (this.destino === 'empleado' && this.itemsSeleccionados.length > 0) {
                        this.itemsSeleccionados = [];
                    }
                },

                validarEnvio(e) {
                    if (this.destino === 'empleado' && !this.empleadoId) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'warning',
                            title: 'Colaborador Requerido',
                            text: 'Debe buscar y seleccionar al colaborador que recibirá los bienes.',
                            confirmButtonColor: '#002855'
                        });
                        return false;
                    }
                    if (this.itemsSeleccionados.length === 0) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'warning',
                            title: 'Bienes Requeridos',
                            text: 'Debe agregar al menos un dispositivo o mobiliario a esta acta de asignación.',
                            confirmButtonColor: '#002855'
                        });
                        return false;
                    }
                    if (this.destino === 'empleado' && this.empleadoSeleccionado) {
                        const algunIncompatible = this.itemsSeleccionados.find(i => i.ubicacion && this.empleadoSeleccionado.ubicacion && i.ubicacion !== this.empleadoSeleccionado.ubicacion);
                        if (algunIncompatible) {
                            e.preventDefault();
                            Swal.fire({
                                icon: 'error',
                                title: 'Sedes no coincidentes',
                                text: `El bien ${algunIncompatible.etiqueta} pertenece a Sede ${algunIncompatible.ubicacion} y el colaborador pertenece a Sede ${this.empleadoSeleccionado.ubicacion}. Deben ser de la misma sede.`,
                                confirmButtonColor: '#002855'
                            });
                            return false;
                        }
                    }
                    if (!this.area.trim()) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'warning',
                            title: 'Área Requerida',
                            text: 'El área institucional de destino es obligatoria.',
                            confirmButtonColor: '#002855'
                        });
                        return false;
                    }
                    return true;
                }
            };
        }
    </script>
</x-app-layout>
