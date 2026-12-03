<?php

namespace App\Http\Controllers;

use App\Models\DocumentoGarantia;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GarantiaDocumentoController extends Controller
{
    /**
     * Sirve el PDF privado de factura/garantía únicamente a usuarios autenticados.
     */
    public function verPdf(DocumentoGarantia $documento): StreamedResponse
    {
        if (! $documento->ruta_pdf || ! Storage::disk('local')->exists($documento->ruta_pdf)) {
            abort(404, 'El archivo PDF de garantía no se encuentra disponible.');
        }

        $nombreSeguro = preg_replace('/[^A-Za-z0-9._\- ]/', '_', (string) ($documento->nombre_original_pdf ?: 'garantia.pdf'));
        if (! str_ends_with(strtolower($nombreSeguro), '.pdf')) {
            $nombreSeguro .= '.pdf';
        }

        return Storage::disk('local')->response($documento->ruta_pdf, $nombreSeguro, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
