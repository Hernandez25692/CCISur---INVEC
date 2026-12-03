<?php

namespace App\Support;

use App\Models\CatalogoSistema;
use App\Models\DocumentoGarantia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GarantiaBienService
{
    /**
     * Reglas de validación de garantía según modo (crear vs editar, nueva vs reutilizar).
     *
     * @return array<string, mixed>
     */
    public static function reglasValidacion(Request $request, ?Model $bienActual = null): array
    {
        $reglas = [
            'tiene_garantia' => ['nullable', 'boolean'],
            'garantia_modo' => ['nullable', 'string', 'in:nueva,existente'],
            'alcance_edicion_garantia' => ['nullable', 'string', 'in:lote,individual'],
        ];

        if (! $request->boolean('tiene_garantia')) {
            return $reglas;
        }

        $modo = (string) $request->input('garantia_modo', 'nueva');

        if ($modo === 'existente') {
            $reglas['documento_garantia_id'] = ['required', 'integer', 'exists:documentos_garantia,id'];
            $reglas['garantia_fecha_vencimiento'] = ['required', 'date'];

            return $reglas;
        }

        // Modo "nueva" (alta de factura o edición de la factura actual)
        $yaTienePdf = $bienActual && $bienActual->documento_garantia_id !== null;
        $alcance = (string) $request->input('alcance_edicion_garantia', 'lote');
        $docActual = $yaTienePdf ? DocumentoGarantia::find($bienActual->documento_garantia_id) : null;
        $esSeparacionIndividual = $docActual !== null
            && $alcance === 'individual'
            && $docActual->totalBienesVinculados() > 1;

        // El PDF es obligatorio al crear, al editar un bien sin garantía previa, o al separar un bien a factura individual.
        $pdfObligatorio = ! $yaTienePdf || $esSeparacionIndividual;
        $ignorarDocId = ($docActual !== null && ! $esSeparacionIndividual) ? (int) $docActual->id : null;

        $reglas['garantia_proveedor'] = ['required', 'string', 'max:150'];
        $reglas['garantia_codigo_factura'] = [
            'required',
            'string',
            'max:100',
            function (string $attribute, mixed $value, \Closure $fail) use ($ignorarDocId, $esSeparacionIndividual, $docActual): void {
                $codigo = DocumentoGarantia::normalizarCodigoFactura((string) $value);
                if ($codigo === '') {
                    return;
                }

                if ($esSeparacionIndividual && $docActual && mb_strtolower($docActual->codigo_factura, 'UTF-8') === mb_strtolower($codigo, 'UTF-8')) {
                    $fail('Para separar este bien a una factura individual, debés ingresar un código de factura diferente al de la factura compartida.');

                    return;
                }

                if (DocumentoGarantia::existeCodigoFactura($codigo, $ignorarDocId)) {
                    $fail("Ya existe una factura registrada con el código «{$codigo}». Si corresponde a la misma compra, usá «Reutilizar factura ya registrada».");
                }
            },
        ];
        $reglas['garantia_fecha_vencimiento'] = ['required', 'date'];
        $reglas['garantia_pdf'] = array_values(array_filter([
            $pdfObligatorio ? 'required' : 'nullable',
            'file',
            'mimes:pdf',
            'mimetypes:application/pdf',
            'max:25600',
        ]));

        return $reglas;
    }

    /**
     * Mensajes de validación amigables en español.
     *
     * @return array<string, string>
     */
    public static function mensajesValidacion(): array
    {
        return [
            'documento_garantia_id.required' => 'Debe seleccionar una factura/garantía existente de la lista.',
            'documento_garantia_id.exists' => 'La factura/garantía seleccionada ya no existe.',
            'garantia_proveedor.required' => 'El nombre del proveedor es obligatorio cuando el bien tiene garantía.',
            'garantia_codigo_factura.required' => 'El código o referencia de factura es obligatorio cuando el bien tiene garantía.',
            'garantia_fecha_vencimiento.required' => 'La fecha de vencimiento de la garantía para este bien es obligatoria.',
            'garantia_fecha_vencimiento.date' => 'La fecha de vencimiento de la garantía no es válida.',
            'garantia_pdf.required' => 'Debe adjuntar el comprobante o factura en formato PDF.',
            'garantia_pdf.uploaded' => 'No se pudo subir el archivo PDF porque excede el límite configurado en el servidor. Verificá que el archivo pese menos de 25 MB.',
            'garantia_pdf.mimes' => 'El comprobante de garantía debe ser un archivo PDF.',
            'garantia_pdf.mimetypes' => 'El archivo adjunto debe ser un PDF válido.',
            'garantia_pdf.max' => 'El archivo PDF de garantía no puede superar los 25 MB.',
        ];
    }

    /**
     * Procesa la garantía al crear un nuevo bien y retorna los atributos a guardar en el bien.
     *
     * @return array<string, mixed>
     */
    public static function procesarParaCreacion(Request $request, ?int $userId): array
    {
        if (! $request->boolean('tiene_garantia')) {
            return [];
        }

        $ahora = now();
        $modo = (string) $request->input('garantia_modo', 'nueva');
        $fechaVenc = (string) $request->input('garantia_fecha_vencimiento');

        if ($modo === 'existente') {
            $docId = (int) $request->input('documento_garantia_id');
            $doc = DocumentoGarantia::findOrFail($docId);

            return [
                'documento_garantia_id' => $doc->id,
                'garantia_fecha_vencimiento' => $fechaVenc !== '' ? $fechaVenc : $doc->fecha_vencimiento?->format('Y-m-d'),
                'garantia_registrada_por_user_id' => $userId,
                'garantia_registrada_at' => $ahora,
                'garantia_actualizada_por_user_id' => $userId,
                'garantia_actualizada_at' => $ahora,
            ];
        }

        $proveedor = DocumentoGarantia::normalizarProveedor((string) $request->input('garantia_proveedor'));
        $codigo = DocumentoGarantia::normalizarCodigoFactura((string) $request->input('garantia_codigo_factura'));
        self::asegurarCodigoUnico($codigo, null);

        $archivo = $request->file('garantia_pdf');
        $ruta = self::guardarPdfEnDisco($archivo);

        $doc = DocumentoGarantia::create([
            'proveedor' => $proveedor,
            'codigo_factura' => $codigo,
            'fecha_vencimiento' => $fechaVenc,
            'ruta_pdf' => $ruta,
            'nombre_original_pdf' => Str::limit($archivo->getClientOriginalName(), 240, ''),
            'creado_por_user_id' => $userId,
            'actualizado_por_user_id' => $userId,
        ]);

        CatalogoSistema::registrarSiNoExiste(CatalogoSistema::GRUPO_PROVEEDOR, $proveedor);

        return [
            'documento_garantia_id' => $doc->id,
            'garantia_fecha_vencimiento' => $fechaVenc,
            'garantia_registrada_por_user_id' => $userId,
            'garantia_registrada_at' => $ahora,
            'garantia_actualizada_por_user_id' => $userId,
            'garantia_actualizada_at' => $ahora,
        ];
    }

    /**
     * Procesa los cambios de garantía al editar un bien existente (fecha individual + lote vs individual).
     *
     * @return array{atributos: array<string, mixed>, doc_anterior_revisar: ?DocumentoGarantia}
     */
    public static function procesarParaActualizacion(Request $request, Model $bien, ?int $userId): array
    {
        $ahora = now();
        $docActual = $bien->documento_garantia_id
            ? DocumentoGarantia::find($bien->documento_garantia_id)
            : null;

        // Caso 1: Desmarcó la garantía -> desvincular únicamente este bien y limpiar fecha y atribución
        if (! $request->boolean('tiene_garantia')) {
            if (! $docActual) {
                return ['atributos' => [], 'doc_anterior_revisar' => null];
            }

            return [
                'atributos' => [
                    'documento_garantia_id' => null,
                    'garantia_fecha_vencimiento' => null,
                    'garantia_registrada_por_user_id' => null,
                    'garantia_registrada_at' => null,
                    'garantia_actualizada_por_user_id' => $userId,
                    'garantia_actualizada_at' => $ahora,
                ],
                'doc_anterior_revisar' => $docActual,
            ];
        }

        $modo = (string) $request->input('garantia_modo', 'nueva');
        $fechaVenc = (string) $request->input('garantia_fecha_vencimiento');
        $fechaActualBien = $bien->garantia_fecha_vencimiento_efectiva?->format('Y-m-d') ?? '';

        // Caso 2: Reutilizar otra factura existente (o conservar la misma actualizando fecha del bien)
        if ($modo === 'existente') {
            $nuevoDocId = (int) $request->input('documento_garantia_id');
            $docDestino = DocumentoGarantia::findOrFail($nuevoDocId);
            $fechaFinal = $fechaVenc !== '' ? $fechaVenc : ($docDestino->fecha_vencimiento?->format('Y-m-d') ?? '');

            if ($docActual && $docActual->id === $nuevoDocId) {
                if ($fechaFinal === '' || $fechaFinal === $fechaActualBien) {
                    return ['atributos' => [], 'doc_anterior_revisar' => null];
                }

                return [
                    'atributos' => [
                        'garantia_fecha_vencimiento' => $fechaFinal,
                        'garantia_actualizada_por_user_id' => $userId,
                        'garantia_actualizada_at' => $ahora,
                    ],
                    'doc_anterior_revisar' => null,
                ];
            }

            return [
                'atributos' => [
                    'documento_garantia_id' => $docDestino->id,
                    'garantia_fecha_vencimiento' => $fechaFinal,
                    'garantia_registrada_por_user_id' => $userId,
                    'garantia_registrada_at' => $ahora,
                    'garantia_actualizada_por_user_id' => $userId,
                    'garantia_actualizada_at' => $ahora,
                ],
                'doc_anterior_revisar' => $docActual,
            ];
        }

        // Caso 3: Modo "nueva" (alta de garantía a un bien que no tenía, o edición de la actual)
        $proveedor = DocumentoGarantia::normalizarProveedor((string) $request->input('garantia_proveedor'));
        $codigo = DocumentoGarantia::normalizarCodigoFactura((string) $request->input('garantia_codigo_factura'));
        $archivoNuevo = $request->file('garantia_pdf');

        // Subcaso 3A: El bien NO tenía garantía previamente -> crear nuevo DocumentoGarantia
        if (! $docActual) {
            self::asegurarCodigoUnico($codigo, null);
            $ruta = self::guardarPdfEnDisco($archivoNuevo);
            $doc = DocumentoGarantia::create([
                'proveedor' => $proveedor,
                'codigo_factura' => $codigo,
                'fecha_vencimiento' => $fechaVenc,
                'ruta_pdf' => $ruta,
                'nombre_original_pdf' => Str::limit($archivoNuevo->getClientOriginalName(), 240, ''),
                'creado_por_user_id' => $userId,
                'actualizado_por_user_id' => $userId,
            ]);

            CatalogoSistema::registrarSiNoExiste(CatalogoSistema::GRUPO_PROVEEDOR, $proveedor);

            return [
                'atributos' => [
                    'documento_garantia_id' => $doc->id,
                    'garantia_fecha_vencimiento' => $fechaVenc,
                    'garantia_registrada_por_user_id' => $userId,
                    'garantia_registrada_at' => $ahora,
                    'garantia_actualizada_por_user_id' => $userId,
                    'garantia_actualizada_at' => $ahora,
                ],
                'doc_anterior_revisar' => null,
            ];
        }

        // Separar cambios propios de la factura vs cambio de fecha individual del bien
        $huboCambioFactura = $docActual->proveedor !== $proveedor
            || mb_strtolower($docActual->codigo_factura, 'UTF-8') !== mb_strtolower($codigo, 'UTF-8')
            || $archivoNuevo !== null;
        $huboCambioFecha = $fechaActualBien !== $fechaVenc;

        if (! $huboCambioFactura && ! $huboCambioFecha) {
            return ['atributos' => [], 'doc_anterior_revisar' => null];
        }

        $totalVinculados = $docActual->totalBienesVinculados();

        // Subcaso 3B-0: Solo cambió la fecha de vencimiento de este bien -> actualizar solo este bien (sin tocar el grupo)
        if (! $huboCambioFactura && $huboCambioFecha) {
            if ($totalVinculados <= 1) {
                $docActual->fecha_vencimiento = $fechaVenc;
                $docActual->actualizado_por_user_id = $userId;
                $docActual->save();
            }

            return [
                'atributos' => [
                    'garantia_fecha_vencimiento' => $fechaVenc,
                    'garantia_actualizada_por_user_id' => $userId,
                    'garantia_actualizada_at' => $ahora,
                ],
                'doc_anterior_revisar' => null,
            ];
        }

        $alcance = (string) $request->input('alcance_edicion_garantia', 'lote');

        // Subcaso 3B: Factura compartida y usuario eligió "individual" -> exige código único y PDF nuevo
        if ($totalVinculados > 1 && $alcance === 'individual') {
            if (mb_strtolower($docActual->codigo_factura, 'UTF-8') === mb_strtolower($codigo, 'UTF-8')) {
                throw ValidationException::withMessages([
                    'garantia_codigo_factura' => 'Para separar este bien a una factura individual, debés ingresar un código de factura diferente al de la factura compartida.',
                ]);
            }

            self::asegurarCodigoUnico($codigo, null);
            $ruta = self::guardarPdfEnDisco($archivoNuevo);

            $docIndividual = DocumentoGarantia::create([
                'proveedor' => $proveedor,
                'codigo_factura' => $codigo,
                'fecha_vencimiento' => $fechaVenc,
                'ruta_pdf' => $ruta,
                'nombre_original_pdf' => Str::limit($archivoNuevo->getClientOriginalName(), 240, ''),
                'creado_por_user_id' => $userId,
                'actualizado_por_user_id' => $userId,
            ]);

            CatalogoSistema::registrarSiNoExiste(CatalogoSistema::GRUPO_PROVEEDOR, $proveedor);

            return [
                'atributos' => [
                    'documento_garantia_id' => $docIndividual->id,
                    'garantia_fecha_vencimiento' => $fechaVenc,
                    'garantia_registrada_por_user_id' => $userId,
                    'garantia_registrada_at' => $ahora,
                    'garantia_actualizada_por_user_id' => $userId,
                    'garantia_actualizada_at' => $ahora,
                ],
                'doc_anterior_revisar' => null,
            ];
        }

        // Subcaso 3C: Actualizar el DocumentoGarantia actual (único o todo el lote)
        self::asegurarCodigoUnico($codigo, (int) $docActual->id);

        $rutaAnterior = $docActual->ruta_pdf;
        if ($archivoNuevo instanceof UploadedFile) {
            $docActual->ruta_pdf = self::guardarPdfEnDisco($archivoNuevo);
            $docActual->nombre_original_pdf = Str::limit($archivoNuevo->getClientOriginalName(), 240, '');
        }

        $docActual->proveedor = $proveedor;
        $docActual->codigo_factura = $codigo;
        if ($totalVinculados <= 1) {
            $docActual->fecha_vencimiento = $fechaVenc;
        }
        $docActual->actualizado_por_user_id = $userId;
        $docActual->save();

        CatalogoSistema::registrarSiNoExiste(CatalogoSistema::GRUPO_PROVEEDOR, $proveedor);

        // Limpiar el PDF reemplazado del disco únicamente después del commit (evita pérdida ante rollback)
        if ($archivoNuevo instanceof UploadedFile && $rutaAnterior && $rutaAnterior !== $docActual->ruta_pdf) {
            DB::afterCommit(static function () use ($rutaAnterior): void {
                if (Storage::disk('local')->exists($rutaAnterior)) {
                    Storage::disk('local')->delete($rutaAnterior);
                }
            });
        }

        // Actualizar auditoría de última edición en todos los bienes del lote si aplica (respetando fechas individuales)
        if ($totalVinculados > 1) {
            \App\Models\Dispositivo::withTrashed()
                ->where('documento_garantia_id', $docActual->id)
                ->update([
                    'garantia_actualizada_por_user_id' => $userId,
                    'garantia_actualizada_at' => $ahora,
                ]);
            \App\Models\Mobiliario::withTrashed()
                ->where('documento_garantia_id', $docActual->id)
                ->update([
                    'garantia_actualizada_por_user_id' => $userId,
                    'garantia_actualizada_at' => $ahora,
                ]);
        }

        return [
            'atributos' => [
                'garantia_fecha_vencimiento' => $fechaVenc,
                'garantia_actualizada_por_user_id' => $userId,
                'garantia_actualizada_at' => $ahora,
            ],
            'doc_anterior_revisar' => null,
        ];
    }

    private static function asegurarCodigoUnico(string $codigo, ?int $ignorarId): void
    {
        if (DocumentoGarantia::existeCodigoFactura($codigo, $ignorarId)) {
            throw ValidationException::withMessages([
                'garantia_codigo_factura' => "Ya existe una factura registrada con el código «{$codigo}». Si corresponde a la misma compra, usá «Reutilizar factura ya registrada».",
            ]);
        }
    }

    private static function guardarPdfEnDisco(?UploadedFile $archivo): string
    {
        if (! $archivo instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'garantia_pdf' => 'Debe adjuntar el comprobante o factura en formato PDF.',
            ]);
        }

        $carpeta = 'garantias/'.now()->format('Y/m');
        $nombreSeguro = Str::uuid()->toString().'.pdf';

        return (string) $archivo->storeAs($carpeta, $nombreSeguro, 'local');
    }
}
