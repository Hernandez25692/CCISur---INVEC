<?php

namespace App\Http\Controllers;

use App\Models\Dispositivo;
use App\Models\Empleado;
use App\Models\Mobiliario;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class EtiquetaController extends Controller
{
    /**
     * Muestra la pantalla de selección y filtrado para impresión de etiquetas.
     */
    public function index(Request $request): View
    {
        Gate::authorize('admin');

        $tipoBien = $request->input('tipo_bien', 'todos'); // todos, dispositivo, mobiliario
        $condicion = $request->input('condicion', 'todos'); // todos, activos, bajas
        $ubicacion = $request->input('ubicacion');
        $categoria = trim((string) $request->input('categoria', ''));
        $fechaDesde = $request->input('fecha_desde');
        $fechaHasta = $request->input('fecha_hasta');
        $buscar = trim((string) $request->input('buscar', ''));
        $orden = $request->input('orden', 'recientes'); // recientes, antiguos, codigo

        // Validación lógica de rango de fechas: si 'desde' es mayor que 'hasta', invertimos coherentemente
        if ($fechaDesde && $fechaHasta && $fechaDesde > $fechaHasta) {
            [$fechaDesde, $fechaHasta] = [$fechaHasta, $fechaDesde];
        }

        $dispositivos = collect();
        $mobiliarios = collect();

        if ($tipoBien === 'todos' || $tipoBien === 'dispositivo') {
            $queryDisp = Dispositivo::withTrashed();

            if ($condicion === 'activos') {
                $queryDisp->whereNull('deleted_at')->where('estado', '!=', Dispositivo::ESTADO_EN_REPARACION);
            } elseif ($condicion === 'taller') {
                $queryDisp->whereNull('deleted_at')->where('estado', Dispositivo::ESTADO_EN_REPARACION);
            } elseif ($condicion === 'bajas') {
                $queryDisp->onlyTrashed();
            }

            if ($buscar !== '') {
                $buscarSafe = addcslashes($buscar, '%_\\');
                $queryDisp->where(function (Builder $q) use ($buscarSafe) {
                    $q->where('etiqueta', 'like', "%{$buscarSafe}%")
                        ->orWhere('nombre', 'like', "%{$buscarSafe}%")
                        ->orWhere('marca', 'like', "%{$buscarSafe}%")
                        ->orWhere('modelo', 'like', "%{$buscarSafe}%")
                        ->orWhere('n_serie', 'like', "%{$buscarSafe}%");
                });
            }

            if ($ubicacion) {
                $queryDisp->where('ubicacion', $ubicacion);
            }

            if ($categoria !== '') {
                $catSafe = addcslashes($categoria, '%_\\');
                $queryDisp->where('tipo', 'like', "%{$catSafe}%");
            }

            if ($fechaDesde) {
                $queryDisp->whereDate('fecha_registro', '>=', $fechaDesde);
            }

            if ($fechaHasta) {
                $queryDisp->whereDate('fecha_registro', '<=', $fechaHasta);
            }

            $dispositivos = $queryDisp->latest('id')->get();
        }

        if ($tipoBien === 'todos' || $tipoBien === 'mobiliario') {
            $queryMob = Mobiliario::withTrashed();

            if ($condicion === 'activos') {
                $queryMob->whereNull('deleted_at')->where('estado', '!=', Mobiliario::ESTADO_EN_REPARACION);
            } elseif ($condicion === 'taller') {
                $queryMob->whereNull('deleted_at')->where('estado', Mobiliario::ESTADO_EN_REPARACION);
            } elseif ($condicion === 'bajas') {
                $queryMob->onlyTrashed();
            }

            if ($buscar !== '') {
                $buscarSafe = addcslashes($buscar, '%_\\');
                $queryMob->where(function (Builder $q) use ($buscarSafe) {
                    $q->where('etiqueta', 'like', "%{$buscarSafe}%")
                        ->orWhere('nombre', 'like', "%{$buscarSafe}%")
                        ->orWhere('tipo', 'like', "%{$buscarSafe}%");
                });
            }

            if ($ubicacion) {
                $queryMob->where('ubicacion', $ubicacion);
            }

            if ($categoria !== '') {
                $catSafe = addcslashes($categoria, '%_\\');
                $queryMob->where('tipo', 'like', "%{$catSafe}%");
            }

            if ($fechaDesde) {
                $queryMob->whereDate('fecha_registro', '>=', $fechaDesde);
            }

            if ($fechaHasta) {
                $queryMob->whereDate('fecha_registro', '<=', $fechaHasta);
            }

            $mobiliarios = $queryMob->latest('id')->get();
        }

        // Combinar en una sola colección para la lista
        $items = collect();

        foreach ($dispositivos as $disp) {
            $items->push([
                'uid' => 'dispositivo_'.$disp->id,
                'tipo_modelo' => 'dispositivo',
                'id' => $disp->id,
                'etiqueta' => $disp->etiqueta,
                'nombre' => $disp->nombre,
                'subtitulo' => $disp->marca.' '.$disp->modelo,
                'n_serie' => $disp->n_serie,
                'ubicacion' => $disp->ubicacion,
                'tipo' => $disp->tipo,
                'estado' => $disp->estado,
                'estado_corto' => $disp->estado_corto,
                'es_baja' => ! is_null($disp->deleted_at),
                'deleted_at' => $disp->deleted_at?->format('d/m/Y'),
                'fecha_registro' => $disp->fecha_registro?->format('d/m/Y'),
                'sort_fecha' => $disp->fecha_registro ? $disp->fecha_registro->format('Y-m-d') : '1970-01-01',
                'sort_id' => $disp->id,
            ]);
        }

        foreach ($mobiliarios as $mob) {
            $items->push([
                'uid' => 'mobiliario_'.$mob->id,
                'tipo_modelo' => 'mobiliario',
                'id' => $mob->id,
                'etiqueta' => $mob->etiqueta,
                'nombre' => $mob->nombre,
                'subtitulo' => 'Mobiliario — '.$mob->tipo,
                'n_serie' => null,
                'ubicacion' => $mob->ubicacion,
                'tipo' => $mob->tipo,
                'estado' => $mob->estado,
                'estado_corto' => $mob->estado_corto,
                'es_baja' => ! is_null($mob->deleted_at),
                'deleted_at' => $mob->deleted_at?->format('d/m/Y'),
                'fecha_registro' => $mob->fecha_registro?->format('d/m/Y'),
                'sort_fecha' => $mob->fecha_registro ? $mob->fecha_registro->format('Y-m-d') : '1970-01-01',
                'sort_id' => $mob->id,
            ]);
        }

        // Ordenamiento por Fecha de Registro real y luego por ID
        $items = match ($orden) {
            'antiguos' => $items->sortBy(fn ($item) => [$item['sort_fecha'], $item['sort_id']])->values(),
            'codigo' => $items->sortBy('etiqueta')->values(),
            default => $items->sortByDesc(fn ($item) => [$item['sort_fecha'], $item['sort_id']])->values(),
        };

        // Paginación fija de 24 bienes por página (exactamente 1 hoja física de etiquetas Carta)
        $page = (int) $request->input('page', 1);
        $perPage = 24;

        $paginatedItems = new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $ubicaciones = Empleado::UBICACIONES;

        // Categorías únicas combinadas para el filtro
        try {
            $catDisp = Dispositivo::whereNotNull('tipo')->where('tipo', '!=', '')->distinct()->pluck('tipo');
            $catMob = Mobiliario::whereNotNull('tipo')->where('tipo', '!=', '')->distinct()->pluck('tipo');
            $categorias = $catDisp->concat($catMob)->unique()->sort()->values();
        } catch (\Throwable) {
            $categorias = collect();
        }

        return view('etiquetas.index', compact(
            'paginatedItems',
            'ubicaciones',
            'categorias',
            'tipoBien',
            'condicion',
            'ubicacion',
            'categoria',
            'fechaDesde',
            'fechaHasta',
            'buscar',
            'orden'
        ));
    }

    /**
     * Genera el documento PDF en formato pliego tamaño Carta (24 etiquetas por hoja: 3x8).
     */
    public function generarPdf(Request $request): Response
    {
        Gate::authorize('admin');

        $seleccionados = $request->input('items', []);

        if (empty($seleccionados)) {
            return redirect()->route('etiquetas.index')
                ->with('error', 'Debes seleccionar al menos un bien para generar el pliego de etiquetas.');
        }

        $etiquetas = collect();

        foreach ($seleccionados as $itemStr) {
            $partes = explode('_', $itemStr, 2);
            if (count($partes) !== 2) {
                continue;
            }

            [$tipo, $id] = $partes;
            $id = (int) $id;

            if ($tipo === 'dispositivo') {
                $bien = Dispositivo::withTrashed()->find($id);
                if ($bien) {
                    $etiquetas->push([
                        'tipo_modelo' => 'dispositivo',
                        'etiqueta' => $bien->etiqueta,
                        'nombre' => $bien->nombre,
                        'marca_modelo' => trim($bien->marca.' '.$bien->modelo),
                        'n_serie' => $bien->n_serie,
                        'ubicacion' => $bien->ubicacion,
                        'categoria' => $bien->tipo,
                    ]);
                }
            } elseif ($tipo === 'mobiliario') {
                $bien = Mobiliario::withTrashed()->find($id);
                if ($bien) {
                    $etiquetas->push([
                        'tipo_modelo' => 'mobiliario',
                        'etiqueta' => $bien->etiqueta,
                        'nombre' => $bien->nombre,
                        'marca_modelo' => 'Mobiliario institucional',
                        'n_serie' => null,
                        'ubicacion' => $bien->ubicacion,
                        'categoria' => $bien->tipo,
                    ]);
                }
            }
        }

        if ($etiquetas->isEmpty()) {
            return redirect()->route('etiquetas.index')
                ->with('error', 'No se encontraron bienes válidos con los elementos seleccionados.');
        }

        $logoBase64 = $this->obtenerLogoBase64();

        // Agrupar en páginas de 24 etiquetas (cuadrícula 3x8)
        $paginas = $etiquetas->chunk(24);

        $pdf = Pdf::loadView('etiquetas.pdf', [
            'paginas' => $paginas,
            'logoBase64' => $logoBase64,
        ]);

        $pdf->setPaper('letter', 'portrait');

        return $pdf->stream('etiquetas_inventario_'.date('Ymd_His').'.pdf');
    }

    /**
     * Genera una etiqueta individual o pliego de una sola referencia.
     */
    public function individual(string $tipo, int $id): Response
    {
        Gate::authorize('admin');

        if (! in_array($tipo, ['dispositivo', 'mobiliario'], true)) {
            abort(404);
        }

        $etiquetas = collect();

        if ($tipo === 'dispositivo') {
            $bien = Dispositivo::withTrashed()->findOrFail($id);
            $etiquetas->push([
                'tipo_modelo' => 'dispositivo',
                'etiqueta' => $bien->etiqueta,
                'nombre' => $bien->nombre,
                'marca_modelo' => trim($bien->marca.' '.$bien->modelo),
                'n_serie' => $bien->n_serie,
                'ubicacion' => $bien->ubicacion,
                'categoria' => $bien->tipo,
            ]);
        } else {
            $bien = Mobiliario::withTrashed()->findOrFail($id);
            $etiquetas->push([
                'tipo_modelo' => 'mobiliario',
                'etiqueta' => $bien->etiqueta,
                'nombre' => $bien->nombre,
                'marca_modelo' => 'Mobiliario institucional',
                'n_serie' => null,
                'ubicacion' => $bien->ubicacion,
                'categoria' => $bien->tipo,
            ]);
        }

        $logoBase64 = $this->obtenerLogoBase64();

        $paginas = $etiquetas->chunk(24);

        $pdf = Pdf::loadView('etiquetas.pdf', [
            'paginas' => $paginas,
            'logoBase64' => $logoBase64,
        ]);

        $pdf->setPaper('letter', 'portrait');

        return $pdf->stream('etiqueta_'.$bien->etiqueta.'.pdf');
    }

    /**
     * Obtiene la imagen del logo institucional codificada en Base64 con fallback automático.
     */
    private function obtenerLogoBase64(): ?string
    {
        $logoPath = public_path('Logo/logo_devo.png');
        if (! file_exists($logoPath)) {
            $logoPath = public_path('Logo/logo_pdf.png');
        }

        return file_exists($logoPath)
            ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath))
            : null;
    }
}
