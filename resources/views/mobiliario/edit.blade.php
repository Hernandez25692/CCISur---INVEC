<x-app-layout>
    <div class="py-6 max-w-3xl mx-auto">
        @php
            $volverAHistorial = request('from') === 'historial' || str_contains(url()->previous(), "/mobiliario/{$mobiliario->id}/historial");
            $cancelarUrl = $volverAHistorial ? route('mobiliario.historial', $mobiliario->id) : route('mobiliario.index');
        @endphp

        <div class="mb-6">
            <a href="{{ $cancelarUrl }}"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-navy hover:text-brand-gold-700 transition mb-2">
                <i class="fas fa-arrow-left text-[10px]" aria-hidden="true"></i>
                {{ $volverAHistorial ? 'Volver a Hoja de Vida' : 'Volver a Inventario de Mobiliario' }}
            </a>
            <h1 class="text-2xl font-bold text-brand-navy">Editar Mueble</h1>
            <p class="mt-1 text-sm text-gray-500">Actualiza la información o estado del bien seleccionado</p>
        </div>

        <form action="{{ route('mobiliario.update', $mobiliario->id) }}" method="POST" enctype="multipart/form-data"
            class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 space-y-5">
            @csrf
            @method('PUT')

            @if ($volverAHistorial)
                <input type="hidden" name="from" value="historial">
            @endif

            <!-- Nombre -->
            <div>
                <label for="nombre" class="block text-sm font-medium text-brand-navy">Nombre del Mueble</label>
                <input type="text" name="nombre" id="nombre" value="{{ old('nombre', $mobiliario->nombre) }}" required
                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-gold focus:ring-brand-gold @error('nombre') border-red-500 @enderror">
                @error('nombre')
                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Etiqueta y Disponibilidad actual (solo lectura) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="etiqueta" class="block text-sm font-medium text-brand-navy">Etiqueta de Inventario</label>
                    <input type="text" id="etiqueta" value="{{ $mobiliario->etiqueta }}" readonly
                        class="w-full mt-1 border-gray-200 rounded-lg shadow-sm bg-gray-100 text-gray-600 font-mono text-sm cursor-not-allowed">
                </div>

                <div>
                    <span class="block text-sm font-medium text-brand-navy">Disponibilidad Actual</span>
                    <div class="mt-1 flex items-center h-[38px] px-3 rounded-lg bg-gray-50 border border-gray-200">
                        <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium rounded-full ring-1 ring-inset {{ $mobiliario->clase_disponibilidad }}">
                            {{ $mobiliario->disponibilidad_real }}
                        </span>
                        <span class="ml-2 text-xs text-gray-500">(Automática)</span>
                    </div>
                </div>
            </div>

            <!-- Tipo (fijo tras el registro) -->
            <div>
                <label class="block text-sm font-medium text-brand-navy">Tipo de Mobiliario</label>
                <div class="mt-1 flex items-center justify-between h-[38px] px-3 rounded-lg bg-gray-100 border border-gray-200 text-gray-700 text-sm cursor-not-allowed">
                    <span class="font-medium text-brand-navy">{{ $mobiliario->tipo }}</span>
                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-gray-500 bg-white/80 border border-gray-200 px-2 py-0.5 rounded">
                        <i class="fas fa-lock text-[10px]" aria-hidden="true"></i> Fijo
                    </span>
                </div>
                <input type="hidden" name="tipo" value="{{ $mobiliario->tipo }}">
                <p class="text-[11px] text-gray-400 mt-1">El tipo de mobiliario no se puede modificar tras su registro.</p>
            </div>

            <!-- Sede / Ubicación -->
            @if ($mobiliario->estaAsignado())
                <div class="rounded-lg bg-amber-50/70 border border-amber-200 p-4 space-y-2">
                    <div class="flex items-start gap-2.5">
                        <i class="fas fa-lock text-amber-600 mt-0.5" aria-hidden="true"></i>
                        <div class="text-xs text-amber-900">
                            <p class="font-semibold">Sede protegida mientras el mueble está asignado</p>
                            <p class="mt-0.5 text-amber-800">
                                Este bien se encuentra actualmente en custodia activa de un colaborador. Para transferirlo a otra sede, registre primero el acta de devolución correspondiente.
                            </p>
                        </div>
                    </div>
                    <div>
                        <label for="ubicacion_bloqueada" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                            Sede Actual
                        </label>
                        <input type="hidden" name="ubicacion" value="{{ $mobiliario->ubicacion }}">
                        <input type="text" id="ubicacion_bloqueada" value="Sede {{ $mobiliario->ubicacion }}" readonly
                            class="w-full border-amber-200 rounded-lg bg-white/80 text-gray-700 text-sm cursor-not-allowed">
                    </div>
                </div>
            @else
                <div>
                    <label for="ubicacion" class="block text-sm font-medium text-brand-navy">Sede / Ubicación</label>
                    <select name="ubicacion" id="ubicacion" required
                        class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-gold focus:ring-brand-gold @error('ubicacion') border-red-500 @enderror">
                        <option value="">-- Seleccionar sede --</option>
                        @foreach (\App\Models\Mobiliario::UBICACIONES as $ubicacion)
                            <option value="{{ $ubicacion }}" @selected(old('ubicacion', $mobiliario->ubicacion) === $ubicacion)>
                                {{ $ubicacion }}
                            </option>
                        @endforeach
                    </select>
                    @error('ubicacion')
                        <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <!-- Estado Físico -->
            @if ($mobiliario->estaAsignado())
                <div class="rounded-lg bg-amber-50/70 border border-amber-200 p-4 space-y-2">
                    <div class="flex items-start gap-2.5">
                        <i class="fas fa-lock text-amber-600 mt-0.5" aria-hidden="true"></i>
                        <div class="text-xs text-amber-900">
                            <p class="font-semibold">Estado físico protegido mientras el mueble está asignado</p>
                            <p class="mt-0.5 text-amber-800">
                                Este bien se encuentra asignado a un colaborador. Para cambiar su estado físico (por daño, revisión o desgaste) o liberarlo, registrá primero su devolución.
                            </p>
                        </div>
                    </div>
                    <div>
                        <label for="estado_bloqueado" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                            Estado Físico Actual
                        </label>
                        <input type="hidden" name="estado" value="{{ $mobiliario->estado }}">
                        <input type="text" id="estado_bloqueado" value="{{ $mobiliario->estado }}" readonly
                            class="w-full border-amber-200 rounded-lg bg-white/80 text-gray-700 text-sm cursor-not-allowed">
                    </div>
                </div>
            @else
                <div>
                    @php
                        $puedeConservarNuevo = $mobiliario->estado === \App\Models\Mobiliario::ESTADO_NUEVO
                            && ! $mobiliario->asignaciones()->exists()
                            && ! $mobiliario->mantenimientos()->exists();
                    @endphp
                    <label for="estado" class="block text-sm font-medium text-brand-navy">Estado Físico</label>
                    <select name="estado" id="estado" required
                        class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-gold focus:ring-brand-gold @error('estado') border-red-500 @enderror">
                        @foreach (\App\Models\Mobiliario::ESTADOS_MANUALES as $estado)
                            @if ($estado === \App\Models\Mobiliario::ESTADO_NUEVO && ! $puedeConservarNuevo)
                                @continue
                            @endif
                            <option value="{{ $estado }}" @selected(old('estado', $mobiliario->estado) === $estado)>
                                {{ $estado }}
                            </option>
                        @endforeach
                    </select>
                    @if (! $puedeConservarNuevo)
                        <p class="mt-1 text-xs text-amber-700">
                            <i class="fas fa-info-circle mr-1" aria-hidden="true"></i>El estado <strong>Nuevo</strong> solo aplica a bienes de primer ingreso que no han tenido custodios ni reparaciones en taller.
                        </p>
                    @endif
                    <p class="mt-1 text-xs text-gray-500">
                        Si seleccionás <strong>Dañado / Defectuoso</strong>, el mueble pasará directamente al <strong>Archivo de Bajas</strong>.
                    </p>
                    @error('estado')
                        <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Uso común / No asignable -->
                <div class="rounded-lg bg-gray-50 p-3.5 border border-gray-200">
                    <label for="es_area_comun" class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" name="es_area_comun" id="es_area_comun" value="1"
                            @checked(old('_token') !== null ? old('es_area_comun') : ($mobiliario->disponibilidad === \App\Models\Mobiliario::DISPONIBILIDAD_NO_APLICA && \App\Models\Mobiliario::esEstadoAsignable((string) $mobiliario->estado)))
                            class="mt-0.5 rounded border-gray-300 text-brand-navy focus:ring-brand-gold">
                        <span class="text-sm">
                            <span class="font-medium text-brand-navy block">Mueble de área común (No aplica para asignación individual)</span>
                            <span class="text-xs text-gray-500">Marcá esta opción si pertenece a un espacio compartido (ej. sala de sesiones, recepción o comedor).</span>
                        </span>
                    </label>
                </div>
            @endif

            @php
                $specsMobTipo = ($especificacionesPorTipo ?? [])[$mobiliario->tipo] ?? [];
                $espMobActual = old('especificaciones', $mobiliario->especificaciones ?? []);
            @endphp
            @if (! empty($specsMobTipo))
                <div class="rounded-xl border border-brand-navy/15 bg-brand-navy-50/40 p-4 sm:p-5 space-y-3">
                    <div class="flex items-center gap-2 pb-2 border-b border-brand-navy/10">
                        <span class="w-7 h-7 rounded-lg bg-brand-navy text-brand-gold flex items-center justify-center text-xs">
                            <i class="fas fa-sliders-h" aria-hidden="true"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-brand-navy">Especificaciones del Mobiliario</h3>
                            <p class="text-xs text-gray-500">Campos configurados para la categoría {{ $mobiliario->tipo }}</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach ($specsMobTipo as $campo)
                            <div>
                                <label for="esp_mob_{{ $campo['clave'] }}" class="block text-xs font-semibold text-brand-navy uppercase tracking-wider mb-1">
                                    {{ $campo['etiqueta'] }}
                                </label>
                                <input type="text"
                                    name="especificaciones[{{ $campo['clave'] }}]"
                                    id="esp_mob_{{ $campo['clave'] }}"
                                    value="{{ is_array($espMobActual) ? ($espMobActual[$campo['clave']] ?? '') : '' }}"
                                    placeholder="{{ $campo['placeholder'] ?: 'Ingresar '.$campo['etiqueta'] }}"
                                    class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold">
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Garantía y Factura -->
            <x-garantia-form-section :documentos-garantia="$documentosGarantia ?? []" :bien="$mobiliario" />

            <!-- Fecha de Registro -->
            <div>
                <label for="fecha_registro" class="block text-sm font-medium text-brand-navy">Fecha de Registro</label>
                <input type="date" name="fecha_registro" id="fecha_registro"
                    value="{{ old('fecha_registro', $mobiliario->fecha_registro?->format('Y-m-d')) }}" required
                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-gold focus:ring-brand-gold @error('fecha_registro') border-red-500 @enderror">
                @error('fecha_registro')
                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-between items-center pt-4 border-t border-gray-100">
                <a href="{{ $cancelarUrl }}"
                    class="text-sm font-medium text-gray-600 hover:text-brand-navy transition">
                    ← Cancelar
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-2 bg-brand-gold text-brand-navy px-5 py-2.5 rounded-lg hover:bg-brand-gold-400 font-semibold text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-gold focus:ring-offset-2 transition">
                    Actualizar Mueble
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
