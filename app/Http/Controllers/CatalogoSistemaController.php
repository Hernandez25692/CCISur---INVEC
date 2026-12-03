<?php

namespace App\Http\Controllers;

use App\Models\Asignacion;
use App\Models\CatalogoSistema;
use App\Models\Dispositivo;
use App\Models\DocumentoGarantia;
use App\Models\Mobiliario;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CatalogoSistemaController extends Controller
{
    /**
     * Pantalla principal de Catálogos del Sistema (tarjetas por categoría).
     */
    public function index(): View
    {
        Gate::authorize('superadmin');

        $conteos = CatalogoSistema::query()
            ->selectRaw('grupo, COUNT(*) as total, SUM(CASE WHEN activo = 1 THEN 1 ELSE 0 END) as activos')
            ->groupBy('grupo')
            ->get()
            ->keyBy('grupo');

        $tarjetas = [];
        foreach (CatalogoSistema::GRUPOS as $clave => $meta) {
            $fila = $conteos->get($clave);
            $tarjetas[$clave] = array_merge($meta, [
                'clave' => $clave,
                'total' => (int) ($fila->total ?? 0),
                'activos' => (int) ($fila->activos ?? 0),
            ]);
        }

        return view('catalogos.index', compact('tarjetas'));
    }

    /**
     * Listado y administración de un grupo específico del catálogo.
     */
    public function show(Request $request, string $grupo): View
    {
        Gate::authorize('superadmin');

        if (! CatalogoSistema::esGrupoValido($grupo)) {
            abort(404);
        }

        $config = CatalogoSistema::GRUPOS[$grupo];
        $query = CatalogoSistema::query()->where('grupo', $grupo);

        if ($request->filled('buscar')) {
            $termino = addcslashes(trim((string) $request->input('buscar')), '%_\\');
            $query->where('nombre', 'like', "%{$termino}%");
        }

        if ($request->input('estado') === 'activos') {
            $query->where('activo', true);
        } elseif ($request->input('estado') === 'inactivos') {
            $query->where('activo', false);
        }

        $items = $query->orderByDesc('activo')->orderBy('nombre')->get();

        // Adjuntar conteo real de usos por ítem para proteger integridad histórica
        foreach ($items as $item) {
            $item->usos_count = $item->contarUsos();
        }

        $totalGrupo = CatalogoSistema::where('grupo', $grupo)->count();
        $activosGrupo = CatalogoSistema::where('grupo', $grupo)->where('activo', true)->count();

        return view('catalogos.show', compact('grupo', 'config', 'items', 'totalGrupo', 'activosGrupo'));
    }

    /**
     * Crear un nuevo registro en el catálogo indicado.
     */
    public function store(Request $request, string $grupo): RedirectResponse
    {
        Gate::authorize('superadmin');

        if (! CatalogoSistema::esGrupoValido($grupo)) {
            abort(404);
        }

        $config = CatalogoSistema::GRUPOS[$grupo];

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'min:2', 'max:150'],
            'serie_opcional' => ['nullable', 'boolean'],
            'especificaciones' => ['nullable', 'array', 'max:20'],
            'especificaciones.*.etiqueta' => ['nullable', 'string', 'max:80'],
            'especificaciones.*.placeholder' => ['nullable', 'string', 'max:120'],
        ], [
            'nombre.required' => 'El nombre del elemento es obligatorio.',
            'nombre.min' => 'El nombre debe tener al menos 2 caracteres.',
        ]);

        $nombre = $this->formatearNombrePorGrupo($grupo, (string) $validated['nombre']);
        $clave = CatalogoSistema::normalizarClave($nombre);

        $existe = CatalogoSistema::where('grupo', $grupo)
            ->where('clave_normalizada', $clave)
            ->exists();

        if ($existe) {
            return redirect()->back()
                ->withErrors(['nombre' => "Ya existe «{$nombre}» en {$config['titulo']}."])
                ->withInput();
        }

        $meta = $this->construirMeta($request, $config);

        CatalogoSistema::create([
            'grupo' => $grupo,
            'nombre' => $nombre,
            'clave_normalizada' => $clave,
            'activo' => true,
            'meta' => $meta,
        ]);

        return redirect()->route('catalogos.show', $grupo)
            ->with('success', "{$config['singular']} «{$nombre}» agregado correctamente.");
    }

    /**
     * Actualizar un registro del catálogo (nombre si tiene 0 usos + especificaciones/serie_opcional siempre).
     */
    public function update(Request $request, CatalogoSistema $catalogo): RedirectResponse
    {
        Gate::authorize('superadmin');

        $grupo = $catalogo->grupo;
        $config = CatalogoSistema::GRUPOS[$grupo] ?? abort(404);

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'min:2', 'max:150'],
            'serie_opcional' => ['nullable', 'boolean'],
            'especificaciones' => ['nullable', 'array', 'max:20'],
            'especificaciones.*.clave' => ['nullable', 'string', 'max:60'],
            'especificaciones.*.etiqueta' => ['nullable', 'string', 'max:80'],
            'especificaciones.*.placeholder' => ['nullable', 'string', 'max:120'],
        ]);

        $usos = $catalogo->contarUsos();
        $nuevoNombre = $this->formatearNombrePorGrupo($grupo, (string) $validated['nombre']);
        $nuevaClave = CatalogoSistema::normalizarClave($nuevoNombre);

        if ($usos > 0 && $nuevaClave !== $catalogo->clave_normalizada) {
            return redirect()->back()
                ->with('error', "No se puede renombrar «{$catalogo->nombre}» porque está siendo utilizado por {$usos} registro(s). Podés editar sus especificaciones o desactivarlo.");
        }

        if ($nuevaClave !== $catalogo->clave_normalizada) {
            $duplicado = CatalogoSistema::where('grupo', $grupo)
                ->where('clave_normalizada', $nuevaClave)
                ->where('id', '!=', $catalogo->id)
                ->exists();

            if ($duplicado) {
                return redirect()->back()
                    ->with('error', "Ya existe otro registro llamado «{$nuevoNombre}» en {$config['titulo']}.");
            }

            $catalogo->nombre = $nuevoNombre;
            $catalogo->clave_normalizada = $nuevaClave;
        }

        $catalogo->meta = $this->construirMeta($request, $config);
        $catalogo->save();

        return redirect()->route('catalogos.show', $grupo)
            ->with('success', "{$config['singular']} «{$catalogo->nombre}» actualizado correctamente.");
    }

    /**
     * Activar o desactivar un elemento del catálogo.
     */
    public function toggleActivo(CatalogoSistema $catalogo): RedirectResponse
    {
        Gate::authorize('superadmin');

        $catalogo->activo = ! $catalogo->activo;
        $catalogo->save();

        $estadoTexto = $catalogo->activo ? 'activado' : 'desactivado';

        return redirect()->route('catalogos.show', $catalogo->grupo)
            ->with('success', "«{$catalogo->nombre}» fue {$estadoTexto} correctamente.");
    }

    /**
     * Eliminar un elemento del catálogo solo si no tiene usos en el sistema.
     */
    public function destroy(CatalogoSistema $catalogo): RedirectResponse
    {
        Gate::authorize('superadmin');

        $usos = $catalogo->contarUsos();
        if ($usos > 0) {
            return redirect()->route('catalogos.show', $catalogo->grupo)
                ->with('error', "No se puede eliminar «{$catalogo->nombre}» porque está asociado a {$usos} registro(s). Desactivalo si ya no querés mostrarlo en nuevos formularios.");
        }

        $grupo = $catalogo->grupo;
        $nombre = $catalogo->nombre;
        $catalogo->delete();

        return redirect()->route('catalogos.show', $grupo)
            ->with('success', "«{$nombre}» eliminado correctamente del catálogo.");
    }

    private function formatearNombrePorGrupo(string $grupo, string $raw): string
    {
        $limpio = CatalogoSistema::normalizarNombre($raw);

        return match ($grupo) {
            CatalogoSistema::GRUPO_TIPO_DISPOSITIVO => Dispositivo::normalizarTipo($limpio),
            CatalogoSistema::GRUPO_TIPO_MOBILIARIO => Mobiliario::normalizarTipo($limpio),
            CatalogoSistema::GRUPO_MARCA => Dispositivo::normalizarMarca($limpio),
            CatalogoSistema::GRUPO_ESPACIO_COMUN => Asignacion::normalizarAreaComun($limpio),
            CatalogoSistema::GRUPO_PROVEEDOR => DocumentoGarantia::normalizarProveedor($limpio),
            default => $limpio,
        };
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>|null
     */
    private function construirMeta(Request $request, array $config): ?array
    {
        $soportaSpecs = ! empty($config['soporta_especificaciones']);
        $soportaSerie = ! empty($config['soporta_serie_opcional']);

        if (! $soportaSpecs && ! $soportaSerie) {
            return null;
        }

        $meta = [];

        if ($soportaSerie) {
            $meta['serie_opcional'] = $request->boolean('serie_opcional');
        }

        if ($soportaSpecs) {
            $clavesReservadas = [
                'procesador', 'ram', 'ram_otro', 'almacenamiento', 'almacenamiento_otro',
                'sistema_operativo', 'sistema_operativo_otro', 'puertos_red', 'puertos_red_otro',
                'velocidad_red', 'velocidad_red_otro', 'poe', 'poe_otro', 'gestion_red',
                'tamano_pantalla', 'tamano_pantalla_otro', 'conectores_pantalla',
                'tecnologia_impresion', 'tecnologia_impresion_otro',
                'conectividad_impresion', 'conectividad_impresion_otro',
                'capacidad_ups', 'capacidad_ups_otro', 'notas_tecnicas',
            ];

            $specs = [];
            $clavesUsadas = [];

            foreach ((array) $request->input('especificaciones', []) as $fila) {
                $etiqueta = CatalogoSistema::normalizarNombre((string) ($fila['etiqueta'] ?? ''));
                if ($etiqueta === '') {
                    continue;
                }

                $claveExistente = trim((string) ($fila['clave'] ?? ''));
                $clave = $claveExistente !== ''
                    ? preg_replace('/[^a-z0-9_]/', '', strtolower($claveExistente))
                    : CatalogoSistema::generarClaveEspecificacion($etiqueta);

                if ($clave === '' || in_array($clave, $clavesReservadas, true)) {
                    $clave = 'custom_'.CatalogoSistema::generarClaveEspecificacion($etiqueta);
                }

                if (isset($clavesUsadas[$clave])) {
                    continue;
                }
                $clavesUsadas[$clave] = true;

                $specs[] = [
                    'clave' => $clave,
                    'etiqueta' => $etiqueta,
                    'placeholder' => CatalogoSistema::normalizarNombre((string) ($fila['placeholder'] ?? '')),
                ];
            }

            $meta['especificaciones'] = $specs;
        }

        return $meta;
    }
}
