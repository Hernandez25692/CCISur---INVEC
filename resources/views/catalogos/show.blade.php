<x-app-layout>
    <div class="py-4 space-y-6"
        x-data="{
            modalAbierto: false,
            modo: 'crear',
            actionUrl: @js(route('catalogos.store', $grupo)),
            soportaSpecs: @js((bool) ($config['soporta_especificaciones'] ?? false)),
            soportaSerieOpcional: @js((bool) ($config['soporta_serie_opcional'] ?? false)),
            formNombre: '',
            formSerieOpcional: false,
            formUsos: 0,
            formSpecsBase: [],
            formSpecs: [],
            abrirCrear() {
                this.modo = 'crear';
                this.actionUrl = @js(route('catalogos.store', $grupo));
                this.formNombre = '';
                this.formSerieOpcional = false;
                this.formUsos = 0;
                this.formSpecsBase = [];
                this.formSpecs = [];
                this.modalAbierto = true;
            },
            abrirEditar(item) {
                this.modo = 'editar';
                this.actionUrl = item.update_url;
                this.formNombre = item.nombre;
                this.formSerieOpcional = Boolean(item.serie_opcional);
                this.formUsos = Number(item.usos || 0);
                this.formSpecsBase = Array.isArray(item.especificaciones_base) ? item.especificaciones_base : [];
                this.formSpecs = Array.isArray(item.especificaciones)
                    ? item.especificaciones.map(s => ({
                        clave: s.clave || '',
                        etiqueta: s.etiqueta || '',
                        placeholder: s.placeholder || '',
                    }))
                    : [];
                this.modalAbierto = true;
            },
            agregarSpec() {
                if (this.formSpecs.length >= 20) return;
                this.formSpecs.push({ clave: '', etiqueta: '', placeholder: '' });
            },
            quitarSpec(idx) {
                this.formSpecs.splice(idx, 1);
            }
        }"
        @keydown.escape.window="modalAbierto = false">

        <!-- Encabezado -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <a href="{{ route('catalogos.index') }}"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-navy hover:text-brand-gold-700 transition mb-2">
                    <i class="fas fa-arrow-left text-[10px]" aria-hidden="true"></i>
                    Volver a Catálogos del Sistema
                </a>
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl border {{ $config['color_bg'] }} {{ $config['color_text'] }} {{ $config['color_border'] }}">
                        <i class="fas {{ $config['icono'] }} text-base" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-bold text-brand-navy">{{ $config['titulo'] }}</h1>
                        <p class="text-sm text-gray-500">{{ $config['descripcion'] }}</p>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-gray-100 text-gray-700 text-xs font-semibold">
                    <span>Activos: <strong>{{ $activosGrupo }}</strong> / {{ $totalGrupo }}</span>
                </div>
                <button type="button" @click="abrirCrear()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-brand-gold text-brand-navy text-sm font-semibold shadow-sm hover:bg-brand-gold-400 focus:outline-none focus:ring-2 focus:ring-brand-gold focus:ring-offset-2 transition cursor-pointer">
                    <i class="fas fa-plus text-xs" aria-hidden="true"></i>
                    <span>Nuevo {{ $config['singular'] }}</span>
                </button>
            </div>
        </div>

        <!-- Filtros -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
            <form method="GET" action="{{ route('catalogos.show', $grupo) }}" class="flex flex-col sm:flex-row gap-3">
                <div class="flex-1">
                    <input type="text" name="buscar" value="{{ request('buscar') }}"
                        placeholder="Buscar en {{ mb_strtolower($config['titulo']) }}..."
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                </div>
                <div class="sm:w-44">
                    <select name="estado"
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                        <option value="">Todos los estados</option>
                        <option value="activos" @selected(request('estado') === 'activos')>Solo activos</option>
                        <option value="inactivos" @selected(request('estado') === 'inactivos')>Solo inactivos</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-brand-navy text-white text-sm font-semibold hover:bg-brand-navy-700 transition cursor-pointer">
                        <i class="fas fa-search text-xs" aria-hidden="true"></i>
                        <span>Filtrar</span>
                    </button>
                    @if (request()->filled('buscar') || request()->filled('estado'))
                        <a href="{{ route('catalogos.show', $grupo) }}"
                            class="inline-flex items-center px-3.5 py-2 rounded-lg border border-gray-300 text-gray-700 text-sm font-medium hover:bg-gray-50 transition">
                            Limpiar
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabla de elementos -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            @if ($items->isEmpty())
                <div class="px-6 py-12 text-center">
                    <i class="fas {{ $config['icono'] }} text-3xl text-gray-300 mb-2" aria-hidden="true"></i>
                    <h3 class="text-sm font-semibold text-brand-navy">No se encontraron elementos</h3>
                    <p class="mt-1 text-xs text-gray-500">Probá limpiando los filtros o agregá un nuevo registro.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-800 text-white">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Nombre</th>
                                @if (! empty($config['soporta_especificaciones']))
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Especificaciones configuradas</th>
                                @endif
                                <th scope="col" class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider">Registros en uso</th>
                                <th scope="col" class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider">Estado</th>
                                <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100">
                            @foreach ($items as $item)
                                @php
                                    $specs = $item->especificaciones_config;
                                    $specsBase = \App\Models\CatalogoSistema::especificacionesBaseDeTipo($grupo, $item->nombre);
                                    $serieOpc = ! empty($item->meta['serie_opcional']);
                                    $payloadJs = [
                                        'id' => $item->id,
                                        'nombre' => $item->nombre,
                                        'usos' => (int) ($item->usos_count ?? 0),
                                        'serie_opcional' => $serieOpc,
                                        'especificaciones_base' => $specsBase,
                                        'especificaciones' => $specs,
                                        'update_url' => route('catalogos.update', $item->id),
                                    ];
                                @endphp
                                <tr class="even:bg-gray-50/50 hover:bg-amber-50/40 transition-colors {{ ! $item->activo ? 'opacity-65' : '' }}">
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-brand-navy">{{ $item->nombre }}</div>
                                        @if (! empty($config['soporta_serie_opcional']) && $serieOpc)
                                            <span class="inline-flex items-center gap-1 mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-medium bg-gray-100 text-gray-600">
                                                <i class="fas fa-barcode text-[9px]" aria-hidden="true"></i>
                                                N° de serie opcional
                                            </span>
                                        @endif
                                    </td>

                                    @if (! empty($config['soporta_especificaciones']))
                                        <td class="px-4 py-3">
                                            @if (! empty($specsBase) || ! empty($specs))
                                                <div class="flex flex-wrap gap-1.5">
                                                    @foreach ($specsBase as $sb)
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium bg-gray-100 text-gray-700 border border-gray-200"
                                                            title="Especificación base incluida en el sistema">
                                                            <i class="fas fa-lock text-[9px] text-gray-400" aria-hidden="true"></i>
                                                            {{ $sb }}
                                                        </span>
                                                    @endforeach
                                                    @foreach ($specs as $sp)
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-brand-navy-50 text-brand-navy border border-brand-navy/15"
                                                            title="Especificación personalizada">
                                                            {{ $sp['etiqueta'] }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @else
                                                <span class="text-xs text-gray-400 italic">Sin campos configurados</span>
                                            @endif
                                        </td>
                                    @endif

                                    <td class="px-4 py-3 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ ($item->usos_count ?? 0) > 0 ? 'bg-blue-50 text-blue-700' : 'bg-gray-100 text-gray-500' }}">
                                            {{ $item->usos_count ?? 0 }}
                                        </span>
                                    </td>

                                    <td class="px-4 py-3 text-center whitespace-nowrap">
                                        @if ($item->activo)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                Activo
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-600 ring-1 ring-inset ring-gray-400/30">
                                                <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                                                Inactivo
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <button type="button"
                                                @click="abrirEditar(@js($payloadJs))"
                                                class="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 rounded-lg bg-brand-navy-50 text-brand-navy text-xs font-semibold hover:bg-brand-navy hover:text-white transition cursor-pointer"
                                                title="Editar{{ ! empty($config['soporta_especificaciones']) ? ' y configurar especificaciones' : '' }}">
                                                <i class="fas fa-pen text-[11px]" aria-hidden="true"></i>
                                                <span>Editar</span>
                                            </button>

                                            <form action="{{ route('catalogos.toggle-activo', $item->id) }}" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                    style="min-width: 6.25rem;"
                                                    class="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer {{ $item->activo ? 'bg-amber-50 text-amber-800 hover:bg-amber-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}"
                                                    title="{{ $item->activo ? 'Desactivar (deja de mostrarse en nuevos formularios)' : 'Reactivar en formularios' }}">
                                                    <i class="fas {{ $item->activo ? 'fa-eye-slash' : 'fa-eye' }} text-[11px]" aria-hidden="true"></i>
                                                    <span>{{ $item->activo ? 'Desactivar' : 'Activar' }}</span>
                                                </button>
                                            </form>

                                            @if (($item->usos_count ?? 0) === 0)
                                                <form action="{{ route('catalogos.destroy', $item->id) }}" method="POST" class="inline"
                                                    data-swal-delete
                                                    data-swal-nombre="{{ $item->nombre }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                        class="inline-flex items-center justify-center w-8 h-7 rounded-lg bg-red-50 text-red-700 text-xs font-semibold hover:bg-red-600 hover:text-white transition cursor-pointer"
                                                        title="Eliminar permanentemente (sin registros asociados)">
                                                        <i class="fas fa-trash text-[11px]" aria-hidden="true"></i>
                                                    </button>
                                                </form>
                                            @else
                                                <span class="inline-flex items-center justify-center w-8 h-7 rounded-lg bg-gray-100 text-gray-400 text-xs cursor-not-allowed"
                                                    title="En uso por {{ $item->usos_count }} registro(s): no se puede eliminar, podés desactivarlo">
                                                    <i class="fas fa-lock text-[11px]" aria-hidden="true"></i>
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Modal Crear / Editar -->
        <template x-teleport="body">
            <div x-show="modalAbierto" x-cloak
                role="dialog"
                aria-modal="true"
                aria-labelledby="catalogoModalTitulo"
                style="margin-top: 0; backdrop-filter: blur(2px);"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/50"
                @mousedown.self="modalAbierto = false">
            <div class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-5 py-4 bg-brand-navy text-white flex items-center justify-between">
                    <h2 id="catalogoModalTitulo" class="text-base font-bold" x-text="modo === 'crear' ? 'Nuevo {{ $config['singular'] }}' : 'Editar {{ $config['singular'] }}'"></h2>
                    <button type="button" @click="modalAbierto = false" class="text-white/70 hover:text-white transition cursor-pointer">
                        <i class="fas fa-times" aria-hidden="true"></i>
                    </button>
                </div>

                <form :action="actionUrl" method="POST" class="flex-1 overflow-y-auto p-5 space-y-4">
                    @csrf
                    <template x-if="modo === 'editar'">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <!-- Nombre -->
                    <div>
                        <label for="catalogo_nombre" class="block text-sm font-medium text-brand-navy">
                            Nombre <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="nombre" id="catalogo_nombre" x-model="formNombre"
                            :readonly="modo === 'editar' && formUsos > 0"
                            required
                            placeholder="{{ $config['placeholder'] }}"
                            class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold"
                            :class="(modo === 'editar' && formUsos > 0) ? 'bg-gray-100 text-gray-600 cursor-not-allowed' : ''">
                        <p x-show="modo === 'editar' && formUsos > 0" class="mt-1 text-[11px] text-amber-700">
                            <i class="fas fa-lock text-[10px] mr-0.5" aria-hidden="true"></i>
                            Este nombre tiene <strong x-text="formUsos"></strong> registro(s) asociado(s), por lo que no puede renombrarse para proteger el historial.
                        </p>
                    </div>

                    <!-- Serie opcional (solo Tipos de Dispositivo) -->
                    <template x-if="soportaSerieOpcional">
                        <div class="rounded-lg bg-gray-50 p-3 border border-gray-200">
                            <label class="flex items-start gap-2.5 cursor-pointer text-xs">
                                <input type="checkbox" name="serie_opcional" value="1" x-model="formSerieOpcional"
                                    class="mt-0.5 rounded border-gray-300 text-brand-navy focus:ring-brand-gold">
                                <span>
                                    <span class="font-semibold text-brand-navy block">Número de serie opcional</span>
                                    <span class="text-gray-500">Marcá esta opción para accesorios o equipos que normalmente no traen número de serie.</span>
                                </span>
                            </label>
                        </div>
                    </template>

                    <!-- Editor dinámico de especificaciones (Tipos de Dispositivo y Mobiliario) -->
                    <template x-if="soportaSpecs">
                        <div class="rounded-xl border border-brand-navy/15 bg-brand-navy-50/40 p-4 space-y-3">
                            <!-- Especificaciones base que ya trae integradas este tipo -->
                            <template x-if="formSpecsBase.length > 0">
                                <div class="bg-white rounded-lg border border-gray-200 p-3 space-y-1.5">
                                    <p class="text-[11px] font-bold text-gray-600 uppercase tracking-wider flex items-center gap-1.5">
                                        <i class="fas fa-lock text-[10px] text-gray-400" aria-hidden="true"></i>
                                        <span>Especificaciones base incluidas en el sistema</span>
                                    </p>
                                    <div class="flex flex-wrap gap-1.5">
                                        <template x-for="sb in formSpecsBase" :key="sb">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-gray-100 text-gray-700 border border-gray-200"
                                                x-text="sb"></span>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-xs font-bold text-brand-navy uppercase tracking-wider"
                                        x-text="formSpecsBase.length > 0 ? 'Especificaciones adicionales' : 'Especificaciones técnicas / campos propios'">
                                    </h3>
                                    <p class="text-[11px] text-gray-500 mt-0.5">
                                        Aparecerán automáticamente al crear, editar o duplicar bienes de este tipo.
                                    </p>
                                </div>
                                <button type="button" @click="agregarSpec()"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-brand-navy text-white text-xs font-semibold hover:bg-brand-navy-700 transition cursor-pointer shrink-0">
                                    <i class="fas fa-plus text-[10px]" aria-hidden="true"></i>
                                    <span>Agregar</span>
                                </button>
                            </div>

                            <template x-if="formSpecs.length === 0">
                                <p class="text-xs text-gray-400 italic py-2 text-center bg-white/70 rounded-lg border border-dashed border-gray-200">
                                    Sin campos personalizados todavía. Usá "+ Agregar" para definir especificaciones (ej. IMEI, Almacenamiento, Tarjeta Gráfica...).
                                </p>
                            </template>

                            <div class="space-y-2.5">
                                <template x-for="(sp, idx) in formSpecs" :key="idx">
                                    <div class="bg-white p-2.5 rounded-lg border border-gray-200 flex items-start gap-2">
                                        <input type="hidden" :name="`especificaciones[${idx}][clave]`" :value="sp.clave">
                                        <div class="flex-1 grid grid-cols-1 sm:grid-cols-2 gap-2">
                                            <div>
                                                <label class="block text-[10px] font-semibold text-gray-500 uppercase mb-0.5">Nombre del campo</label>
                                                <input type="text" :name="`especificaciones[${idx}][etiqueta]`" x-model="sp.etiqueta"
                                                    required
                                                    placeholder="Ej. IMEI, Tarjeta Gráfica..."
                                                    class="block w-full rounded-md border-gray-300 text-xs shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-semibold text-gray-500 uppercase mb-0.5">Ejemplo / Ayuda (opcional)</label>
                                                <input type="text" :name="`especificaciones[${idx}][placeholder]`" x-model="sp.placeholder"
                                                    placeholder="Ej. 128 GB, RTX 3050..."
                                                    class="block w-full rounded-md border-gray-300 text-xs shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                                            </div>
                                        </div>
                                        <button type="button" @click="quitarSpec(idx)"
                                            class="mt-4 p-1.5 rounded-md text-red-500 hover:bg-red-50 transition cursor-pointer shrink-0"
                                            title="Quitar especificación">
                                            <i class="fas fa-trash-alt text-xs" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2.5">
                        <button type="button" @click="modalAbierto = false"
                            class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 text-sm font-medium hover:bg-gray-50 transition cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2 rounded-lg bg-brand-gold text-brand-navy text-sm font-semibold shadow-sm hover:bg-brand-gold-400 transition cursor-pointer">
                            <i class="fas fa-save text-xs" aria-hidden="true"></i>
                            <span x-text="modo === 'crear' ? 'Guardar' : 'Guardar cambios'"></span>
                        </button>
                    </div>
                </form>
            </div>
            </div>
        </template>
    </div>
</x-app-layout>
