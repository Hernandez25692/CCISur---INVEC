<?php

namespace App\Http\Controllers;

use App\Models\CatalogoSistema;
use App\Models\Dispositivo;
use App\Models\DocumentoGarantia;
use App\Models\Mobiliario;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FacturaController extends Controller
{
    /**
     * Listado y consulta de facturas registradas (visible para todos los usuarios autenticados).
     */
    public function index(Request $request): View
    {
        $query = DocumentoGarantia::query()
            ->with([
                'creadoPor:id,name',
                'actualizadoPor:id,name',
                'dispositivos' => fn ($q) => $q->withTrashed()->select(['id', 'documento_garantia_id', 'garantia_fecha_vencimiento', 'etiqueta', 'nombre', 'deleted_at'])->orderBy('etiqueta'),
                'mobiliarios' => fn ($q) => $q->withTrashed()->select(['id', 'documento_garantia_id', 'garantia_fecha_vencimiento', 'etiqueta', 'nombre', 'deleted_at'])->orderBy('etiqueta'),
            ]);

        if ($request->filled('buscar')) {
            $termino = addcslashes(trim((string) $request->input('buscar')), '%_\\');
            $query->where(function (Builder $q) use ($termino): void {
                $q->where('codigo_factura', 'like', "%{$termino}%")
                    ->orWhere('proveedor', 'like', "%{$termino}%")
                    ->orWhereHas('dispositivos', fn (Builder $dq) => $dq->withTrashed()->where(function (Builder $sub) use ($termino): void {
                        $sub->where('etiqueta', 'like', "%{$termino}%")
                            ->orWhere('nombre', 'like', "%{$termino}%");
                    }))
                    ->orWhereHas('mobiliarios', fn (Builder $mq) => $mq->withTrashed()->where(function (Builder $sub) use ($termino): void {
                        $sub->where('etiqueta', 'like', "%{$termino}%")
                            ->orWhere('nombre', 'like', "%{$termino}%");
                    }));
            });
        }

        if ($request->filled('proveedor')) {
            $prov = addcslashes(trim((string) $request->input('proveedor')), '%_\\');
            $query->where('proveedor', 'like', "%{$prov}%");
        }

        if ($request->filled('vinculacion')) {
            match ((string) $request->input('vinculacion')) {
                'con_bienes' => $query->where(function (Builder $q): void {
                    $q->whereHas('dispositivos', fn (Builder $dq) => $dq->withTrashed())
                        ->orWhereHas('mobiliarios', fn (Builder $mq) => $mq->withTrashed());
                }),
                'sin_bienes' => $query
                    ->whereDoesntHave('dispositivos', fn (Builder $dq) => $dq->withTrashed())
                    ->whereDoesntHave('mobiliarios', fn (Builder $mq) => $mq->withTrashed()),
                default => null,
            };
        }

        $facturas = $query->latest('id')->paginate(15)->withQueryString();

        // Calcular resumen honesto de garantías por bien vinculado para la vista
        $facturas->getCollection()->transform(function (DocumentoGarantia $doc): DocumentoGarantia {
            $bienes = [];
            $vigentes = 0;
            $porVencer = 0;
            $vencidas = 0;

            foreach ($doc->dispositivos as $d) {
                $d->setRelation('documentoGarantia', $doc);
                $est = $d->estado_garantia;
                if ($est === 'vigente') {
                    $vigentes++;
                } elseif ($est === 'por_vencer') {
                    $porVencer++;
                } elseif ($est === 'vencida') {
                    $vencidas++;
                }

                $bienes[] = [
                    'tipo' => 'Dispositivo',
                    'etiqueta' => (string) $d->etiqueta,
                    'nombre' => (string) $d->nombre,
                    'vence' => $d->garantia_fecha_vencimiento_efectiva?->format('d/m/Y') ?? 'N/A',
                    'estado' => $est,
                    'etiqueta_estado' => $d->etiqueta_estado_garantia ?? 'N/A',
                    'url' => route('dispositivos.historial', $d->id),
                    'baja' => $d->trashed(),
                ];
            }

            foreach ($doc->mobiliarios as $m) {
                $m->setRelation('documentoGarantia', $doc);
                $est = $m->estado_garantia;
                if ($est === 'vigente') {
                    $vigentes++;
                } elseif ($est === 'por_vencer') {
                    $porVencer++;
                } elseif ($est === 'vencida') {
                    $vencidas++;
                }

                $bienes[] = [
                    'tipo' => 'Mobiliario',
                    'etiqueta' => (string) $m->etiqueta,
                    'nombre' => (string) $m->nombre,
                    'vence' => $m->garantia_fecha_vencimiento_efectiva?->format('d/m/Y') ?? 'N/A',
                    'estado' => $est,
                    'etiqueta_estado' => $m->etiqueta_estado_garantia ?? 'N/A',
                    'url' => route('mobiliario.historial', $m->id),
                    'baja' => $m->trashed(),
                ];
            }

            $doc->setAttribute('bienes_detalle', $bienes);
            $doc->setAttribute('total_bienes_resumen', count($bienes));
            $doc->setAttribute('vigentes_count', $vigentes);
            $doc->setAttribute('por_vencer_count', $porVencer);
            $doc->setAttribute('vencidas_count', $vencidas);

            return $doc;
        });

        // Proveedores históricos en facturas (para el filtro) y activos del catálogo (para crear/editar)
        $proveedoresFiltro = DocumentoGarantia::query()
            ->whereNotNull('proveedor')
            ->where('proveedor', '!=', '')
            ->distinct()
            ->orderBy('proveedor')
            ->pluck('proveedor')
            ->all();

        $proveedoresActivos = DocumentoGarantia::proveedoresDisponibles();

        $totalFacturas = DocumentoGarantia::count();
        $sinBienesCount = DocumentoGarantia::query()
            ->whereDoesntHave('dispositivos', fn (Builder $q) => $q->withTrashed())
            ->whereDoesntHave('mobiliarios', fn (Builder $q) => $q->withTrashed())
            ->count();

        $hayFiltros = $request->filled('buscar') || $request->filled('proveedor') || $request->filled('vinculacion');

        return view('facturas.index', compact(
            'facturas',
            'proveedoresFiltro',
            'proveedoresActivos',
            'totalFacturas',
            'sinBienesCount',
            'hayFiltros'
        ));
    }

    /**
     * Registrar una nueva factura directamente desde el módulo de Facturas (Admin / Superadmin).
     * La fecha de vencimiento de garantía se define individualmente al vincular cada bien.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('admin');

        $validated = $request->validate([
            'proveedor' => ['required', 'string', 'max:150'],
            'codigo_factura' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $codigo = DocumentoGarantia::normalizarCodigoFactura((string) $value);
                    if ($codigo !== '' && DocumentoGarantia::existeCodigoFactura($codigo)) {
                        $fail("Ya existe una factura registrada con el código «{$codigo}».");
                    }
                },
            ],
            'pdf' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:25600'],
        ], $this->mensajesValidacion());

        $proveedor = DocumentoGarantia::normalizarProveedor((string) $validated['proveedor']);
        $codigo = DocumentoGarantia::normalizarCodigoFactura((string) $validated['codigo_factura']);

        /** @var UploadedFile $archivo */
        $archivo = $request->file('pdf');
        $carpeta = 'garantias/'.now()->format('Y/m');
        $ruta = (string) $archivo->storeAs($carpeta, Str::uuid()->toString().'.pdf', 'local');

        DB::transaction(function () use ($proveedor, $codigo, $ruta, $archivo): void {
            DocumentoGarantia::create([
                'proveedor' => $proveedor,
                'codigo_factura' => $codigo,
                'fecha_vencimiento' => null,
                'ruta_pdf' => $ruta,
                'nombre_original_pdf' => Str::limit($archivo->getClientOriginalName(), 240, ''),
                'creado_por_user_id' => Auth::id(),
                'actualizado_por_user_id' => Auth::id(),
            ]);

            CatalogoSistema::registrarSiNoExiste(CatalogoSistema::GRUPO_PROVEEDOR, $proveedor);
        });

        return redirect()->route('facturas.index')
            ->with('success', "Factura «{$codigo}» ({$proveedor}) registrada correctamente.");
    }

    /**
     * Actualizar una factura existente (Admin / Superadmin).
     * Aplica proveedor, código y/o PDF a todos los bienes vinculados sin alterar sus fechas individuales de garantía.
     */
    public function update(Request $request, DocumentoGarantia $documento): RedirectResponse
    {
        Gate::authorize('admin');

        $validated = $request->validate([
            'proveedor' => ['required', 'string', 'max:150'],
            'codigo_factura' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail) use ($documento): void {
                    $codigo = DocumentoGarantia::normalizarCodigoFactura((string) $value);
                    if ($codigo !== '' && DocumentoGarantia::existeCodigoFactura($codigo, (int) $documento->id)) {
                        $fail("Ya existe otra factura registrada con el código «{$codigo}».");
                    }
                },
            ],
            'pdf' => ['nullable', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:25600'],
        ], $this->mensajesValidacion());

        $proveedor = DocumentoGarantia::normalizarProveedor((string) $validated['proveedor']);
        $codigo = DocumentoGarantia::normalizarCodigoFactura((string) $validated['codigo_factura']);
        $archivoNuevo = $request->file('pdf');

        DB::transaction(function () use ($documento, $proveedor, $codigo, $archivoNuevo): void {
            $doc = DocumentoGarantia::lockForUpdate()->findOrFail($documento->id);
            $rutaAnterior = $doc->ruta_pdf;

            if ($archivoNuevo instanceof UploadedFile) {
                $carpeta = 'garantias/'.now()->format('Y/m');
                $doc->ruta_pdf = (string) $archivoNuevo->storeAs($carpeta, Str::uuid()->toString().'.pdf', 'local');
                $doc->nombre_original_pdf = Str::limit($archivoNuevo->getClientOriginalName(), 240, '');
            }

            $doc->proveedor = $proveedor;
            $doc->codigo_factura = $codigo;
            $doc->actualizado_por_user_id = Auth::id();
            $doc->save();

            if ($archivoNuevo instanceof UploadedFile && $rutaAnterior && $rutaAnterior !== $doc->ruta_pdf) {
                DB::afterCommit(static function () use ($rutaAnterior): void {
                    if (Storage::disk('local')->exists($rutaAnterior)) {
                        Storage::disk('local')->delete($rutaAnterior);
                    }
                });
            }

            // Actualizar auditoría de última edición en bienes vinculados (conservando sus fechas individuales)
            $ahora = now();
            Dispositivo::withTrashed()
                ->where('documento_garantia_id', $doc->id)
                ->update([
                    'garantia_actualizada_por_user_id' => Auth::id(),
                    'garantia_actualizada_at' => $ahora,
                ]);
            Mobiliario::withTrashed()
                ->where('documento_garantia_id', $doc->id)
                ->update([
                    'garantia_actualizada_por_user_id' => Auth::id(),
                    'garantia_actualizada_at' => $ahora,
                ]);

            CatalogoSistema::registrarSiNoExiste(CatalogoSistema::GRUPO_PROVEEDOR, $proveedor);
        });

        return redirect()->route('facturas.index')
            ->with('success', "Factura «{$codigo}» actualizada correctamente.");
    }

    /**
     * Eliminar una factura únicamente si no tiene bienes vinculados (Admin / Superadmin).
     */
    public function destroy(DocumentoGarantia $documento): RedirectResponse
    {
        Gate::authorize('admin');

        return DB::transaction(function () use ($documento): RedirectResponse {
            $doc = DocumentoGarantia::lockForUpdate()->findOrFail($documento->id);
            $totalBienes = $doc->totalBienesVinculados();

            if ($totalBienes > 0) {
                return redirect()->route('facturas.index')
                    ->with('error', "No se puede eliminar la factura «{$doc->codigo_factura}» porque está vinculada a {$totalBienes} bien(es).");
            }

            $codigo = $doc->codigo_factura;
            $ruta = $doc->ruta_pdf;
            $doc->delete();

            if ($ruta) {
                DB::afterCommit(static function () use ($ruta): void {
                    if (Storage::disk('local')->exists($ruta)) {
                        Storage::disk('local')->delete($ruta);
                    }
                });
            }

            return redirect()->route('facturas.index')
                ->with('success', "Factura «{$codigo}» eliminada correctamente.");
        });
    }

    /**
     * @return array<string, string>
     */
    private function mensajesValidacion(): array
    {
        return [
            'proveedor.required' => 'El nombre del proveedor es obligatorio.',
            'codigo_factura.required' => 'El código o referencia de factura es obligatorio.',
            'pdf.required' => 'Debe adjuntar el archivo PDF de la factura.',
            'pdf.uploaded' => 'No se pudo subir el archivo PDF porque excede el límite configurado en el servidor. Verificá que pese menos de 25 MB.',
            'pdf.mimes' => 'El archivo adjunto debe ser un PDF.',
            'pdf.mimetypes' => 'El archivo adjunto debe ser un PDF válido.',
            'pdf.max' => 'El archivo PDF no puede superar los 25 MB.',
        ];
    }
}
