<x-app-layout>
    <div class="py-6 max-w-3xl mx-auto">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-brand-navy">
                {{ ! empty($duplicarDe) ? 'Duplicar Mueble (Nuevo Registro)' : 'Registrar Nuevo Mueble' }}
            </h1>
            <p class="mt-1 text-sm text-gray-500">Completa los datos para incorporar un nuevo bien al inventario de mobiliario</p>
        </div>

        @if (! empty($duplicarDe))
            <div class="mb-5 rounded-xl border border-blue-200 bg-blue-50/80 px-4 py-3 text-xs text-blue-900 flex items-start gap-3 shadow-sm">
                <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-blue-100 text-blue-700 shrink-0 mt-0.5">
                    <i class="fas fa-copy text-xs" aria-hidden="true"></i>
                </span>
                <div class="leading-relaxed">
                    <p class="font-semibold text-blue-950">
                        Duplicando desde <span class="font-mono">{{ $duplicarDe->etiqueta }}</span> ({{ $duplicarDe->nombre }})
                    </p>
                    <p class="mt-0.5 text-blue-800/90">
                        Se precargaron el nombre y tipo. Al guardar se generará una <strong>nueva etiqueta institucional</strong> automáticamente; seleccioná la sede, estado físico y demás datos propios de esta unidad.
                    </p>
                </div>
            </div>
        @endif

        <form action="{{ route('mobiliario.store') }}" method="POST" enctype="multipart/form-data"
            x-data="{
                tipoMobSeleccionado: @js(! empty($duplicarDe) ? $duplicarDe->tipo : old('tipo', '')),
                especificacionesPorTipo: @js($especificacionesPorTipo ?? []),
                valoresDinamicos: @js(old('especificaciones', $duplicarDe?->especificaciones ?? [])),
                get especificacionesDinamicas() {
                    const t = (this.tipoMobSeleccionado || '').trim();
                    if (!t || !this.especificacionesPorTipo) return [];
                    return this.especificacionesPorTipo[t] || [];
                }
            }"
            class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 space-y-5">
            @csrf

            <!-- Nombre -->
            <div>
                <label for="nombre" class="block text-sm font-medium text-brand-navy">Nombre del Mueble</label>
                <input type="text" name="nombre" id="nombre" value="{{ old('nombre', $duplicarDe?->nombre) }}" required
                    placeholder="Ej. Escritorio ejecutivo en L"
                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-gold focus:ring-brand-gold @error('nombre') border-red-500 @enderror">
                @error('nombre')
                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tipo -->
            @if (! empty($duplicarDe))
                <div>
                    <label class="block text-sm font-medium text-brand-navy">Tipo de Mobiliario</label>
                    <div class="mt-1 flex items-center justify-between h-[38px] px-3 rounded-lg bg-gray-100 border border-gray-200 text-gray-700 text-sm cursor-not-allowed">
                        <span class="font-medium text-brand-navy">{{ $duplicarDe->tipo }}</span>
                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-gray-500 bg-white/80 border border-gray-200 px-2 py-0.5 rounded">
                            <i class="fas fa-lock text-[10px]" aria-hidden="true"></i> Fijo
                        </span>
                    </div>
                    <input type="hidden" name="tipo" value="{{ $duplicarDe->tipo }}">
                    <input type="hidden" name="duplicar_de" value="{{ $duplicarDe->id }}">
                    <p class="text-[11px] text-gray-400 mt-1">Al duplicar se mantiene el mismo tipo del mueble original.</p>
                </div>
            @else
                <div x-data="{
                    todosTipos: @js($tipos),
                    busqueda: @js(old('tipo', '')),
                abierto: false,
                get tiposFiltrados() {
                    const q = (this.busqueda || '').trim().toLowerCase();
                    if (!q) {
                        return this.todosTipos;
                    }
                    return this.todosTipos.filter(t => t.toLowerCase().includes(q));
                },
                get coincidenciaExacta() {
                    const q = (this.busqueda || '').trim().toLowerCase();
                    return this.todosTipos.find(t => t.toLowerCase() === q);
                },
                seleccionar(t) {
                    this.busqueda = t;
                    this.tipoMobSeleccionado = t;
                    this.abierto = false;
                },
                normalizarTexto(txt) {
                    if (!txt) return '';
                    const trim = txt.trim();
                    const match = this.todosTipos.find(t => t.toLowerCase() === trim.toLowerCase());
                    if (match) return match;
                    const menores = ['de', 'del', 'la', 'el', 'en', 'para', 'y', 'o', 'a'];
                    return trim.split(/\s+/).map((p, idx) => {
                        const low = p.toLowerCase();
                        if (idx > 0 && menores.includes(low)) return low;
                        return p.charAt(0).toUpperCase() + p.slice(1).toLowerCase();
                    }).join(' ');
                },
                onBlur() {
                    setTimeout(() => {
                        this.abierto = false;
                        if (this.busqueda) {
                            this.busqueda = this.normalizarTexto(this.busqueda);
                        }
                        this.tipoMobSeleccionado = this.busqueda;
                    }, 200);
                }
            }" class="relative">
                <label for="tipo" class="block text-sm font-medium text-brand-navy">Tipo de Mobiliario</label>
                <div class="relative mt-1">
                    <input type="text" name="tipo" id="tipo"
                        x-model="busqueda"
                        @focus="abierto = true"
                        @input="abierto = true"
                        @blur="onBlur()"
                        @keydown.escape="abierto = false"
                        autocomplete="off"
                        required
                        placeholder="Buscar o escribir tipo (ej. Escritorio, Silla, Podio...)"
                        class="block w-full rounded-lg border-gray-300 pr-10 shadow-sm focus:border-brand-gold focus:ring-brand-gold text-sm @error('tipo') border-red-500 @enderror">

                    <button type="button" @mousedown.prevent @click="abierto = !abierto" tabindex="-1"
                        class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-gray-400 hover:text-gray-600 focus:outline-none">
                        <i class="fas fa-chevron-down text-xs transition-transform duration-150" :class="abierto ? 'rotate-180' : ''" aria-hidden="true"></i>
                    </button>
                </div>

                <!-- Dropdown de tipos -->
                <div x-show="abierto" x-cloak
                    @mousedown.outside="abierto = false"
                    class="absolute z-30 mt-1 w-full bg-white rounded-lg shadow-lg border border-gray-200 max-h-60 overflow-y-auto text-sm divide-y divide-gray-100">

                    <div class="py-1">
                        <template x-for="t in tiposFiltrados" :key="t">
                            <button type="button"
                                @click="seleccionar(t)"
                                class="w-full text-left px-3 py-1.5 hover:bg-amber-50 hover:text-brand-navy flex items-center justify-between text-gray-700 transition-colors">
                                <span x-text="t"></span>
                                <span x-show="(busqueda || '').toLowerCase() === t.toLowerCase()" class="text-amber-600 font-bold text-xs">✓</span>
                            </button>
                        </template>
                        <template x-if="tiposFiltrados.length === 0">
                            <div class="px-3 py-2 text-xs text-gray-500 italic">
                                No se encontraron categorías con "<span x-text="busqueda"></span>".
                            </div>
                        </template>
                    </div>

                    <!-- Opción de agregar / crear tipo nuevo -->
                    <template x-if="(busqueda || '').trim() !== '' && !coincidenciaExacta">
                        <div class="p-1.5 bg-gray-50">
                            <button type="button"
                                @click="seleccionar(normalizarTexto(busqueda))"
                                class="w-full text-left px-2 py-1.5 rounded text-xs font-semibold text-brand-navy hover:bg-amber-100 flex items-center gap-1.5">
                                <i class="fas fa-plus-circle text-amber-600"></i>
                                <span>Crear categoría "<strong x-text="normalizarTexto(busqueda)"></strong>"</span>
                            </button>
                        </div>
                    </template>
                </div>
                    @error('tipo')
                        <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <!-- Sede / Ubicación -->
            <div>
                <label for="ubicacion" class="block text-sm font-medium text-brand-navy">Sede / Ubicación</label>
                <select name="ubicacion" id="ubicacion" required
                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-gold focus:ring-brand-gold @error('ubicacion') border-red-500 @enderror">
                    <option value="">-- Seleccionar sede --</option>
                    @foreach (\App\Models\Mobiliario::UBICACIONES as $ubicacion)
                        <option value="{{ $ubicacion }}" @selected(old('ubicacion') === $ubicacion)>
                            {{ $ubicacion }}
                        </option>
                    @endforeach
                </select>
                @error('ubicacion')
                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Estado -->
            <div>
                <label for="estado" class="block text-sm font-medium text-brand-navy">Estado Físico</label>
                <select name="estado" id="estado" required
                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-gold focus:ring-brand-gold @error('estado') border-red-500 @enderror">
                    <option value="">-- Seleccionar estado --</option>
                    @foreach (\App\Models\Mobiliario::ESTADOS_MANUALES as $estado)
                        <option value="{{ $estado }}" @selected(old('estado') === $estado)>{{ $estado }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500">
                    La disponibilidad se calculará automáticamente: los muebles en buen estado quedarán como <strong>Sin Asignar</strong>. Si seleccionás <strong>Dañado / Defectuoso</strong>, el mueble se registrará y pasará automáticamente al <strong>Archivo de Bajas</strong>.
                </p>
                @error('estado')
                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Uso común / No asignable -->
            <div class="rounded-lg bg-gray-50 p-3.5 border border-gray-200">
                <label for="es_area_comun" class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" name="es_area_comun" id="es_area_comun" value="1"
                        @checked(old('es_area_comun'))
                        class="mt-0.5 rounded border-gray-300 text-brand-navy focus:ring-brand-gold">
                    <span class="text-sm">
                        <span class="font-medium text-brand-navy block">Mueble de área común (No aplica para asignación individual)</span>
                        <span class="text-xs text-gray-500">Marcá esta opción si pertenece a un espacio compartido (ej. sala de sesiones, recepción o comedor).</span>
                    </span>
                </label>
            </div>

            <!-- Especificaciones dinámicas (solo visible si el tipo tiene campos configurados en Catálogos) -->
            <div x-show="especificacionesDinamicas.length > 0" x-cloak
                class="rounded-xl border border-brand-navy/15 bg-brand-navy-50/40 p-4 sm:p-5 space-y-3">
                <div class="flex items-center gap-2 pb-2 border-b border-brand-navy/10">
                    <span class="w-7 h-7 rounded-lg bg-brand-navy text-brand-gold flex items-center justify-center text-xs">
                        <i class="fas fa-sliders-h" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-brand-navy">Especificaciones del Mobiliario</h3>
                        <p class="text-xs text-gray-500">Campos configurados para esta categoría en Catálogos</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <template x-for="campo in especificacionesDinamicas" :key="campo.clave">
                        <div>
                            <label :for="'esp_mob_dyn_' + campo.clave"
                                class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1"
                                x-text="campo.etiqueta"></label>
                            <input type="text"
                                :name="'especificaciones[' + campo.clave + ']'"
                                :id="'esp_mob_dyn_' + campo.clave"
                                :value="(valoresDinamicos && valoresDinamicos[campo.clave]) ? valoresDinamicos[campo.clave] : ''"
                                :placeholder="campo.placeholder || ('Ingresar ' + campo.etiqueta)"
                                class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                        </div>
                    </template>
                </div>
            </div>

            <!-- Garantía y Factura -->
            <x-garantia-form-section :documentos-garantia="$documentosGarantia ?? []" />

            <!-- Asignación Inmediata (solo visible si el estado es Nuevo o Usado) -->
            <x-asignacion-inmediata-section
                :empleados="$empleadosAsignacion ?? []"
                :espacios-comunes="$espaciosComunes ?? []" />

            <!-- Fecha -->
            <div>
                <label for="fecha_registro" class="block text-sm font-medium text-brand-navy">Fecha de Registro</label>
                <input type="date" name="fecha_registro" id="fecha_registro"
                    value="{{ old('fecha_registro', date('Y-m-d')) }}" required
                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-gold focus:ring-brand-gold @error('fecha_registro') border-red-500 @enderror">
                @error('fecha_registro')
                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Botones -->
            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 pt-4 border-t border-gray-100">
                <a href="{{ route('mobiliario.index') }}"
                    class="text-sm font-medium text-gray-600 hover:text-brand-navy transition">
                    ← Volver al listado
                </a>
                <div class="flex flex-wrap items-center justify-end gap-2.5">
                    <button type="submit" name="accion_guardar" value="guardar_y_duplicar"
                        class="inline-flex items-center gap-2 border border-brand-navy/20 bg-brand-navy-50 text-brand-navy px-4 py-2.5 rounded-lg hover:bg-brand-navy hover:text-white font-semibold text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-gold focus:ring-offset-2 transition cursor-pointer"
                        title="Guarda este mueble y abre una nueva copia precargada para registrar el siguiente">
                        <i class="fas fa-copy text-xs" aria-hidden="true"></i>
                        <span>Guardar y duplicar otro</span>
                    </button>
                    <button type="submit" name="accion_guardar" value="guardar"
                        class="inline-flex items-center gap-2 bg-brand-gold text-brand-navy px-5 py-2.5 rounded-lg hover:bg-brand-gold-400 font-semibold text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-gold focus:ring-offset-2 transition cursor-pointer">
                        Guardar Mueble
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
