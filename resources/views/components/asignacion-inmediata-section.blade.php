@props([
    'empleados' => [],
    'espaciosComunes' => [],
])

@php
    $oldAsignar = (bool) old('asignar_inmediatamente', false);
    $oldDestino = old('asignacion_destino', 'empleado');
    $oldEmpleadoId = old('asignacion_empleado_id');
    $oldArea = (string) old('asignacion_area', '');
    $oldFechaEntrega = old('asignacion_fecha_entrega', date('Y-m-d'));
    $oldObservaciones = (string) old('asignacion_observaciones', '');

    $espaciosLista = is_array($espaciosComunes) ? array_values($espaciosComunes) : [];
    $areaSelectInicial = '';
    $areaOtroInicial = '';
    if ($oldArea !== '') {
        if (in_array($oldArea, $espaciosLista, true)) {
            $areaSelectInicial = $oldArea;
        } else {
            $areaSelectInicial = '__otro__';
            $areaOtroInicial = $oldArea;
        }
    }
@endphp

<div
    x-data="{
        empleados: @js($empleados),
        espaciosComunes: @js($espaciosLista),
        estadosAsignables: @js(\App\Services\AsignacionInmediataService::ESTADOS_ASIGNABLES),
        estadoActual: '',
        ubicacionActual: '',
        asignar: @js($oldAsignar),
        destino: @js($oldDestino === 'area_comun' ? 'area_comun' : 'empleado'),
        busquedaEmpleado: '',
        desplegableAbierto: false,
        empleadoSeleccionado: null,
        avisoCambioSede: '',
        areaSelect: @js($areaSelectInicial),
        areaOtro: @js($areaOtroInicial),

        init() {
            const estadoEl = document.getElementById('estado');
            const ubicacionEl = document.getElementById('ubicacion');

            const leerEstado = () => {
                this.estadoActual = estadoEl ? estadoEl.value : '';
                if (!this.estadoEsAsignable) {
                    this.asignar = false;
                    this.desplegableAbierto = false;
                }
            };

            const leerUbicacion = () => {
                const nuevaSede = ubicacionEl ? ubicacionEl.value : '';
                this.ubicacionActual = nuevaSede;
                if (this.empleadoSeleccionado && nuevaSede && this.empleadoSeleccionado.ubicacion !== nuevaSede) {
                    this.avisoCambioSede = 'Se limpió el colaborador porque pertenece a la Sede ' + this.empleadoSeleccionado.ubicacion + ' y cambiaste la sede del bien a ' + nuevaSede + '.';
                    this.empleadoSeleccionado = null;
                }
            };

            leerEstado();
            leerUbicacion();

            if (estadoEl) {
                estadoEl.addEventListener('change', leerEstado);
            }
            if (ubicacionEl) {
                ubicacionEl.addEventListener('change', leerUbicacion);
            }

            const oldEmpId = @js($oldEmpleadoId ? (int) $oldEmpleadoId : null);
            if (oldEmpId) {
                this.empleadoSeleccionado = this.empleados.find(e => e.id === oldEmpId) || null;
            }

            this.$watch('asignar', () => this.sincronizarCheckboxAreaComun());
            this.$watch('destino', () => {
                this.avisoCambioSede = '';
                this.sincronizarCheckboxAreaComun();
            });
            this.sincronizarCheckboxAreaComun();
        },

        get estadoEsAsignable() {
            return this.estadosAsignables.includes(this.estadoActual);
        },

        get areaComunFinal() {
            return this.areaSelect === '__otro__' ? this.areaOtro.trim() : this.areaSelect;
        },

        sincronizarCheckboxAreaComun() {
            const chk = document.getElementById('es_area_comun');
            if (!chk || !this.asignar || !this.estadoEsAsignable) return;
            chk.checked = (this.destino === 'area_comun');
        },

        get empleadosFiltrados() {
            const q = this.busquedaEmpleado.trim().toLowerCase();
            const qLimpia = q.replace(/[\s\-]+/g, '');
            let lista = this.empleados;

            if (this.ubicacionActual) {
                lista = lista.filter(e => e.ubicacion === this.ubicacionActual);
            }

            if (!q) {
                return lista.slice(0, 12);
            }

            return lista.filter(e => {
                const nom = e.nombre_completo && e.nombre_completo.toLowerCase().includes(q);
                const cod = e.codigo && e.codigo.toLowerCase().includes(q);
                const dni = e.identidad && e.identidad.toLowerCase().includes(q);
                const dniRaw = qLimpia.length >= 3 && e.identidad_raw && e.identidad_raw.includes(qLimpia);
                const ger = e.gerencia && e.gerencia.toLowerCase().includes(q);
                return nom || cod || dni || dniRaw || ger;
            }).slice(0, 15);
        },

        seleccionarEmpleado(emp) {
            this.empleadoSeleccionado = emp;
            this.busquedaEmpleado = '';
            this.desplegableAbierto = false;
            this.avisoCambioSede = '';
        },

        limpiarEmpleado() {
            this.empleadoSeleccionado = null;
            this.busquedaEmpleado = '';
        }
    }"
    x-show="estadoEsAsignable"
    x-cloak
    x-transition
    class="rounded-xl border border-emerald-200/90 bg-emerald-50/30 p-4 sm:p-5 space-y-4"
>
    <!-- Switch principal -->
    <div class="flex items-start justify-between gap-3">
        <label for="asignar_inmediatamente" class="flex items-start gap-3 cursor-pointer flex-1">
            <input type="checkbox"
                name="asignar_inmediatamente"
                id="asignar_inmediatamente"
                value="1"
                x-model="asignar"
                :disabled="!estadoEsAsignable"
                class="mt-0.5 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 w-4 h-4 cursor-pointer">
            <span class="text-sm">
                <span class="font-bold text-brand-navy flex items-center gap-1.5 flex-wrap">
                    <span>Asignar inmediatamente al guardar</span>
                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200">Opcional</span>
                </span>
                <span class="text-xs text-gray-600 block mt-0.5">
                    Genera automáticamente el acta oficial de entrega (colaborador o área común) en el mismo paso.
                </span>
            </span>
        </label>
    </div>

    <!-- Contenido expandible cuando el switch está activo -->
    <div x-show="asignar && estadoEsAsignable" x-cloak x-transition class="pt-3 border-t border-emerald-200/70 space-y-4">
        <!-- Selector de Destino: Colaborador vs Área Común -->
        <div>
            <span class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-2">Destino de la Asignación</span>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <label class="flex items-center gap-2.5 p-3 rounded-lg border cursor-pointer transition"
                    :class="destino === 'empleado' ? 'bg-white border-brand-navy ring-1 ring-brand-navy/20 shadow-xs' : 'bg-white/60 border-gray-200 hover:bg-white'">
                    <input type="radio"
                        name="asignacion_destino"
                        value="empleado"
                        x-model="destino"
                        :disabled="!asignar || !estadoEsAsignable"
                        class="text-brand-navy focus:ring-brand-gold">
                    <span class="w-7 h-7 rounded-md bg-brand-navy-50 text-brand-navy flex items-center justify-center shrink-0">
                        <i class="fas fa-user-tie text-xs" aria-hidden="true"></i>
                    </span>
                    <span class="text-xs">
                        <span class="font-bold text-brand-navy block">A un Colaborador</span>
                        <span class="text-[11px] text-gray-500">Custodia individual</span>
                    </span>
                </label>

                <label class="flex items-center gap-2.5 p-3 rounded-lg border cursor-pointer transition"
                    :class="destino === 'area_comun' ? 'bg-white border-amber-500 ring-1 ring-amber-400/30 shadow-xs' : 'bg-white/60 border-gray-200 hover:bg-white'">
                    <input type="radio"
                        name="asignacion_destino"
                        value="area_comun"
                        x-model="destino"
                        :disabled="!asignar || !estadoEsAsignable"
                        class="text-amber-600 focus:ring-amber-500">
                    <span class="w-7 h-7 rounded-md bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
                        <i class="fas fa-building text-xs" aria-hidden="true"></i>
                    </span>
                    <span class="text-xs">
                        <span class="font-bold text-brand-navy block">A un Área Común</span>
                        <span class="text-[11px] text-gray-500">Uso compartido / espacio físico</span>
                    </span>
                </label>
            </div>
            @error('asignacion_destino')
                <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Bloque: Buscador de Colaborador -->
        <div x-show="destino === 'empleado'" x-cloak class="space-y-2">
            <input type="hidden"
                name="asignacion_empleado_id"
                :value="empleadoSeleccionado ? empleadoSeleccionado.id : ''"
                :disabled="!asignar || !estadoEsAsignable || destino !== 'empleado'">

            <div class="flex flex-wrap items-center justify-between gap-2">
                <label for="buscar_empleado_inmediato" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider">
                    Colaborador Responsable <span class="text-red-500">*</span>
                </label>
                <span x-show="ubicacionActual"
                    class="inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded-full bg-brand-navy-50 text-brand-navy border border-brand-navy/15">
                    <i class="fas fa-map-marker-alt text-[9px]" aria-hidden="true"></i>
                    Sede <span x-text="ubicacionActual"></span>
                </span>
            </div>

            <div x-show="avisoCambioSede" x-cloak class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 flex items-center gap-2">
                <i class="fas fa-exclamation-triangle text-amber-600 shrink-0" aria-hidden="true"></i>
                <span x-text="avisoCambioSede"></span>
            </div>

            <!-- Colaborador ya seleccionado -->
            <div x-show="empleadoSeleccionado" x-cloak
                class="flex items-center justify-between gap-3 p-3 rounded-lg bg-white border border-emerald-300 shadow-xs">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-brand-navy text-brand-gold flex items-center justify-center font-bold text-xs shrink-0"
                        x-text="empleadoSeleccionado ? empleadoSeleccionado.nombre_completo.charAt(0).toUpperCase() : ''"></div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-xs font-bold text-brand-navy break-words" x-text="empleadoSeleccionado ? empleadoSeleccionado.nombre_completo : ''"></span>
                            <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded bg-gray-100 text-gray-700" x-text="empleadoSeleccionado ? empleadoSeleccionado.codigo : ''"></span>
                        </div>
                        <p class="text-[11px] text-gray-500 break-words mt-0.5">
                            <span class="font-mono" x-text="empleadoSeleccionado ? empleadoSeleccionado.identidad : ''"></span>
                            &bull; <span x-text="empleadoSeleccionado ? empleadoSeleccionado.gerencia : ''"></span>
                            &bull; Sede <span x-text="empleadoSeleccionado ? empleadoSeleccionado.ubicacion : ''"></span>
                        </p>
                    </div>
                </div>
                <button type="button" @click="limpiarEmpleado()"
                    class="text-xs font-semibold text-red-600 hover:text-red-800 hover:underline shrink-0 cursor-pointer">
                    Cambiar
                </button>
            </div>

            <!-- Input buscador -->
            <div x-show="!empleadoSeleccionado" @click.away="desplegableAbierto = false" class="relative">
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-xs" aria-hidden="true"></i>
                    </div>
                    <input type="text"
                        id="buscar_empleado_inmediato"
                        x-model="busquedaEmpleado"
                        @focus="desplegableAbierto = true"
                        @keydown.escape="desplegableAbierto = false"
                        placeholder="Buscar por nombre, código (EM00X) o identidad (DNI)..."
                        autocomplete="off"
                        class="block w-full pl-9 pr-4 py-2.5 text-sm rounded-lg border-gray-300 bg-white focus:border-brand-gold focus:ring-brand-gold shadow-xs placeholder-gray-400">
                </div>

                <div x-show="desplegableAbierto" x-cloak
                    class="absolute z-20 mt-1 w-full bg-white border border-gray-200 rounded-xl shadow-lg max-h-56 overflow-y-auto divide-y divide-gray-100">
                    <template x-for="emp in empleadosFiltrados" :key="emp.id">
                        <button type="button"
                            @click="seleccionarEmpleado(emp)"
                            class="w-full text-left px-3.5 py-2.5 hover:bg-emerald-50/60 transition flex items-center justify-between gap-2 cursor-pointer">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="text-xs font-bold text-gray-900 break-words" x-text="emp.nombre_completo"></span>
                                    <span class="text-[10px] font-mono font-bold bg-gray-100 text-gray-700 px-1.5 py-0.5 rounded shrink-0" x-text="emp.codigo"></span>
                                </div>
                                <div class="text-[11px] text-gray-500 mt-0.5 break-words">
                                    <span class="font-mono" x-text="emp.identidad"></span>
                                    &bull; <span x-text="emp.gerencia"></span>
                                    &bull; Sede <span x-text="emp.ubicacion"></span>
                                </div>
                            </div>
                            <span class="text-[11px] font-semibold text-brand-navy bg-brand-navy-50 px-2 py-1 rounded-md shrink-0">Elegir</span>
                        </button>
                    </template>
                    <div x-show="empleadosFiltrados.length === 0" class="px-4 py-4 text-center text-xs text-gray-500">
                        <span x-show="ubicacionActual">No se encontraron colaboradores activos en Sede <strong x-text="ubicacionActual"></strong> con esa búsqueda.</span>
                        <span x-show="!ubicacionActual">No se encontraron colaboradores activos con esa búsqueda.</span>
                    </div>
                </div>
            </div>

            @error('asignacion_empleado_id')
                <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Bloque: Selector de Área Común -->
        <div x-show="destino === 'area_comun'" x-cloak class="space-y-2">
            <input type="hidden"
                name="asignacion_area"
                :value="areaComunFinal"
                :disabled="!asignar || !estadoEsAsignable || destino !== 'area_comun'">

            <label for="asignacion_area_select" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider">
                Espacio / Área Común de Destino <span class="text-red-500">*</span>
            </label>
            <select id="asignacion_area_select"
                x-model="areaSelect"
                :disabled="!asignar || !estadoEsAsignable || destino !== 'area_comun'"
                class="block w-full rounded-lg border-gray-300 bg-white text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                <option value="">-- Seleccionar espacio común --</option>
                <template x-for="esp in espaciosComunes" :key="esp">
                    <option :value="esp" x-text="esp"></option>
                </template>
                <option value="__otro__">+ Otro / Registrar nuevo espacio común...</option>
            </select>

            <div x-show="areaSelect === '__otro__'" x-cloak>
                <input type="text"
                    x-model="areaOtro"
                    placeholder="Ej. Recepción Principal, Sala de Juntas, Comedor..."
                    class="block w-full rounded-lg border-amber-300 bg-white text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
            </div>

            <p class="text-[11px] text-amber-800/90">
                Al elegir Área Común, el bien también se marcará automáticamente como bien de área común.
            </p>

            @error('asignacion_area')
                <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Fecha de entrega y Observaciones -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="asignacion_fecha_entrega" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                    Fecha de Entrega <span class="text-red-500">*</span>
                </label>
                <input type="date"
                    name="asignacion_fecha_entrega"
                    id="asignacion_fecha_entrega"
                    value="{{ $oldFechaEntrega }}"
                    :disabled="!asignar || !estadoEsAsignable"
                    :required="asignar && estadoEsAsignable"
                    class="block w-full rounded-lg border-gray-300 bg-white text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                @error('asignacion_fecha_entrega')
                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="asignacion_observaciones" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                    Observaciones de Entrega <span class="text-[11px] font-normal text-gray-500 lowercase">(opcional)</span>
                </label>
                <input type="text"
                    name="asignacion_observaciones"
                    id="asignacion_observaciones"
                    value="{{ $oldObservaciones }}"
                    :disabled="!asignar || !estadoEsAsignable"
                    placeholder="Ej. Entregado con cargador original y maletín..."
                    class="block w-full rounded-lg border-gray-300 bg-white text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                @error('asignacion_observaciones')
                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>
</div>
