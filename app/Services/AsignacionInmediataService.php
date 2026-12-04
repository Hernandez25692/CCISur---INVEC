<?php

namespace App\Services;

use App\Models\Asignacion;
use App\Models\AsignacionDetalle;
use App\Models\CatalogoSistema;
use App\Models\Dispositivo;
use App\Models\Empleado;
use App\Models\Mobiliario;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AsignacionInmediataService
{
    public const SESSION_KEY_ACTAS_RECIENTES = 'actas_asignacion_recientes';

    public const ESTADOS_ASIGNABLES = [
        Dispositivo::ESTADO_NUEVO,
        Dispositivo::ESTADO_USADO,
    ];

    /**
     * Datos compartidos para el formulario de creación/duplicación de bienes.
     *
     * @return array{empleadosAsignacion: \Illuminate\Support\Collection<int, array<string, mixed>>, espaciosComunes: array<int, string>}
     */
    public static function datosParaFormulario(): array
    {
        $empleadosAsignacion = Empleado::orderBy('nombre_completo')
            ->get(['id', 'codigo', 'nombre_completo', 'identidad', 'gerencia', 'ubicacion'])
            ->map(fn (Empleado $emp): array => [
                'id' => (int) $emp->id,
                'codigo' => (string) $emp->codigo,
                'nombre_completo' => (string) $emp->nombre_completo,
                'identidad' => (string) $emp->identidad_formateada,
                'identidad_raw' => (string) Empleado::normalizarIdentidad($emp->identidad),
                'gerencia' => (string) $emp->gerencia,
                'ubicacion' => (string) $emp->ubicacion,
            ]);

        return [
            'empleadosAsignacion' => $empleadosAsignacion,
            'espaciosComunes' => Asignacion::espaciosComunesDisponibles(),
        ];
    }

    /**
     * Reglas de validación para la sección opcional de asignación inmediata.
     *
     * @return array<string, mixed>
     */
    public static function reglasValidacion(Request $request): array
    {
        $activa = $request->boolean('asignar_inmediatamente');
        $destino = (string) $request->input('asignacion_destino', 'empleado');

        return [
            'asignar_inmediatamente' => ['nullable', 'boolean'],
            'asignacion_destino' => [
                Rule::requiredIf($activa),
                'nullable',
                'string',
                Rule::in(['empleado', 'area_comun']),
            ],
            'asignacion_empleado_id' => [
                Rule::requiredIf($activa && $destino === 'empleado'),
                'nullable',
                'integer',
                Rule::exists('empleados', 'id')->whereNull('deleted_at'),
            ],
            'asignacion_area' => [
                Rule::requiredIf($activa && $destino === 'area_comun'),
                'nullable',
                'string',
                'max:255',
            ],
            'asignacion_fecha_entrega' => [
                Rule::requiredIf($activa),
                'nullable',
                'date',
            ],
            'asignacion_observaciones' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Mensajes de validación amigables.
     *
     * @return array<string, string>
     */
    public static function mensajesValidacion(): array
    {
        return [
            'asignacion_destino.required' => 'Indicá si el bien se asignará a un colaborador o a un área común.',
            'asignacion_empleado_id.required' => 'Debés seleccionar al colaborador al que se le asignará este bien.',
            'asignacion_empleado_id.exists' => 'El colaborador seleccionado no existe o se encuentra inactivo.',
            'asignacion_area.required' => 'Debés indicar el espacio o área común de destino.',
            'asignacion_fecha_entrega.required' => 'La fecha de entrega es obligatoria para la asignación inmediata.',
        ];
    }

    /**
     * Valida precondiciones de negocio y devuelve el payload normalizado para crear la asignación,
     * o null si no se solicitó asignación inmediata.
     *
     * @return array{destino: string, es_area_comun: bool, empleado: ?Empleado, area: string, fecha_entrega: string, observaciones: ?string}|null
     */
    public static function resolverYValidarPayload(Request $request, string $estadoBien, string $ubicacionBien): ?array
    {
        if (! $request->boolean('asignar_inmediatamente')) {
            return null;
        }

        if (! in_array($estadoBien, self::ESTADOS_ASIGNABLES, true)) {
            throw ValidationException::withMessages([
                'estado' => 'Solo se puede asignar inmediatamente un bien en estado Nuevo o Usado / Segunda mano.',
            ]);
        }

        $destino = (string) $request->input('asignacion_destino', 'empleado');
        $esAreaComun = $destino === 'area_comun';
        $empleado = null;
        $area = '';

        if (! $esAreaComun) {
            $empleado = Empleado::find((int) $request->input('asignacion_empleado_id'));
            if (! $empleado) {
                throw ValidationException::withMessages([
                    'asignacion_empleado_id' => 'El colaborador seleccionado no existe o se encuentra inactivo.',
                ]);
            }

            if ($empleado->ubicacion !== $ubicacionBien) {
                throw ValidationException::withMessages([
                    'asignacion_empleado_id' => "El colaborador {$empleado->nombre_completo} pertenece a la Sede {$empleado->ubicacion} y el bien se está registrando en la Sede {$ubicacionBien}.",
                ]);
            }

            $area = (string) ($empleado->gerencia ?: 'General');
        } else {
            $area = Asignacion::normalizarAreaComun((string) $request->input('asignacion_area'));
            if ($area === '') {
                throw ValidationException::withMessages([
                    'asignacion_area' => 'Debés seleccionar o escribir un espacio común válido.',
                ]);
            }
        }

        $observaciones = trim((string) $request->input('asignacion_observaciones', ''));

        return [
            'destino' => $destino,
            'es_area_comun' => $esAreaComun,
            'empleado' => $empleado,
            'area' => $area,
            'fecha_entrega' => (string) $request->input('asignacion_fecha_entrega', date('Y-m-d')),
            'observaciones' => $observaciones !== '' ? $observaciones : null,
        ];
    }

    /**
     * Crea el acta de asignación + detalle + marca el bien como Asignado.
     * Debe invocarse dentro de la misma DB::transaction() que crea el bien.
     *
     * @param  array{destino: string, es_area_comun: bool, empleado: ?Empleado, area: string, fecha_entrega: string, observaciones: ?string}  $payload
     */
    public static function crearParaBien(Dispositivo|Mobiliario $bien, string $tipoBien, array $payload, string $entregadoPor): Asignacion
    {
        if ($payload['es_area_comun']) {
            CatalogoSistema::registrarSiNoExiste(CatalogoSistema::GRUPO_ESPACIO_COMUN, $payload['area']);
        }

        $asignacion = Asignacion::create([
            'tipo' => $tipoBien,
            'id_referencia' => $bien->id,
            'mobiliario_id' => $tipoBien === Asignacion::TIPO_MOBILIARIO ? $bien->id : null,
            'dispositivo_id' => $tipoBien === Asignacion::TIPO_DISPOSITIVO ? $bien->id : null,
            'es_area_comun' => $payload['es_area_comun'],
            'empleado_id' => $payload['es_area_comun'] ? null : $payload['empleado']?->id,
            'area' => $payload['area'],
            'observaciones' => $payload['observaciones'],
            'fecha_entrega' => $payload['fecha_entrega'],
            'entregado_por' => $entregadoPor,
        ]);

        AsignacionDetalle::create([
            'asignacion_id' => $asignacion->id,
            'tipo' => $tipoBien,
            'dispositivo_id' => $tipoBien === Asignacion::TIPO_DISPOSITIVO ? $bien->id : null,
            'mobiliario_id' => $tipoBien === Asignacion::TIPO_MOBILIARIO ? $bien->id : null,
            'estado_entregado' => $bien->estado,
            'estado_custodia' => AsignacionDetalle::CUSTODIA_EN_CUSTODIA,
        ]);

        $bien->disponibilidad = $bien::DISPONIBILIDAD_ASIGNADO;
        $bien->save();

        return $asignacion;
    }

    /**
     * Registra el acta recién creada en sesión para mostrarla en la notificación flotante al finalizar.
     */
    public static function registrarEnNotificacionSesion(Asignacion $asignacion, Dispositivo|Mobiliario $bien, string $tipoBien, ?Empleado $empleado = null): void
    {
        $anio = $asignacion->fecha_entrega
            ? Carbon::parse($asignacion->fecha_entrega)->format('Y')
            : date('Y');
        $correlativo = 'ASIG-'.$anio.'-'.str_pad((string) $asignacion->id, 4, '0', STR_PAD_LEFT);

        $destinatario = $asignacion->es_area_comun
            ? 'Área Común: '.$asignacion->area
            : ($empleado?->nombre_completo ?? $asignacion->empleado?->nombre_completo ?? 'Colaborador');

        $actuales = session()->get(self::SESSION_KEY_ACTAS_RECIENTES, []);
        if (! is_array($actuales)) {
            $actuales = [];
        }

        // Evitar duplicados por ID y limitar a las últimas 20 actas en la sesión
        $actuales = array_values(array_filter(
            $actuales,
            fn ($item): bool => is_array($item) && ((int) ($item['id'] ?? 0)) !== (int) $asignacion->id
        ));

        array_unshift($actuales, [
            'id' => (int) $asignacion->id,
            'correlativo' => $correlativo,
            'etiqueta' => (string) ($bien->etiqueta ?? 'S/E'),
            'bien_nombre' => (string) $bien->nombre,
            'tipo_bien' => $tipoBien,
            'tipo_label' => $tipoBien === Asignacion::TIPO_DISPOSITIVO ? 'Dispositivo' : 'Mobiliario',
            'destinatario' => $destinatario,
            'es_area_comun' => (bool) $asignacion->es_area_comun,
            'url_ver' => route('asignaciones.show', $asignacion->id),
            'url_pdf' => route('asignaciones.pdf', $asignacion->id),
        ]);

        session()->put(self::SESSION_KEY_ACTAS_RECIENTES, array_slice($actuales, 0, 20));
    }

    /**
     * Limpia las claves de asignación inmediata del array $validated antes de crear el bien.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public static function limpiarCamposDeBien(array $validated): array
    {
        unset(
            $validated['asignar_inmediatamente'],
            $validated['asignacion_destino'],
            $validated['asignacion_empleado_id'],
            $validated['asignacion_area'],
            $validated['asignacion_fecha_entrega'],
            $validated['asignacion_observaciones']
        );

        return $validated;
    }
}
