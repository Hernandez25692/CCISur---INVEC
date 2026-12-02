<x-app-layout>
    <div class="py-4 space-y-6">
        <!-- Encabezado -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-brand-navy">Catálogos del Sistema</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Administrá las listas seleccionables de los formularios y configurá especificaciones técnicas por tipo de bien.
                </p>
            </div>
            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-brand-navy-50 text-brand-navy text-xs font-semibold border border-brand-navy/15">
                <i class="fas fa-shield-alt text-brand-gold-600" aria-hidden="true"></i>
                <span>Acceso exclusivo Superadministrador</span>
            </div>
        </div>

        <!-- Cuadrícula de Tarjetas -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($tarjetas as $t)
                <a href="{{ route('catalogos.show', $t['clave']) }}"
                    class="group bg-white rounded-xl border border-gray-100 shadow-sm hover:shadow-md hover:border-brand-gold/60 transition-all p-5 flex flex-col justify-between gap-4">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <span class="inline-flex items-center justify-center w-11 h-11 rounded-xl border {{ $t['color_bg'] }} {{ $t['color_text'] }} {{ $t['color_border'] }} shrink-0 group-hover:scale-105 transition-transform">
                                <i class="fas {{ $t['icono'] }} text-lg" aria-hidden="true"></i>
                            </span>
                            <div class="flex items-center gap-1.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-brand-navy-50 text-brand-navy">
                                    {{ $t['activos'] }} {{ $t['activos'] === 1 ? 'activo' : 'activos' }}
                                </span>
                                @if ($t['total'] > $t['activos'])
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-gray-100 text-gray-500">
                                        {{ $t['total'] - $t['activos'] }} inact.
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div>
                            <h2 class="text-base font-bold text-brand-navy group-hover:text-brand-gold-700 transition-colors">
                                {{ $t['titulo'] }}
                            </h2>
                            <p class="mt-1 text-xs text-gray-500 leading-relaxed">
                                {{ $t['descripcion'] }}
                            </p>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-gray-100 flex items-center justify-between text-xs font-semibold text-brand-navy">
                        <span class="inline-flex items-center gap-1.5">
                            @if (! empty($t['soporta_especificaciones']))
                                <i class="fas fa-microchip text-[11px] text-brand-gold-600" aria-hidden="true"></i>
                                <span>Con especificaciones configurables</span>
                            @else
                                <i class="fas fa-list-ul text-[11px] text-brand-gold-600" aria-hidden="true"></i>
                                <span>Administrar opciones</span>
                            @endif
                        </span>
                        <span class="inline-flex items-center gap-1 text-brand-gold-700 group-hover:translate-x-0.5 transition-transform">
                            Abrir
                            <i class="fas fa-arrow-right text-[10px]" aria-hidden="true"></i>
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</x-app-layout>
