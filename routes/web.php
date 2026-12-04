<?php

use App\Http\Controllers\ActaDescarteController;
use App\Http\Controllers\AlertaReactivacionController;
use App\Http\Controllers\AsignacionController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\CatalogoSistemaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DevolucionController;
use App\Http\Controllers\DispositivoController;
use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\EtiquetaController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\GarantiaDocumentoController;
use App\Http\Controllers\MantenimientoDispositivoController;
use App\Http\Controllers\MantenimientoMobiliarioController;
use App\Http\Controllers\MobiliarioController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerificacionActaController;
use App\Models\Dispositivo;
use App\Models\Empleado;
use App\Models\Mobiliario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Ruta raíz: redirige al dashboard si ya está autenticado o al login
Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// Pantalla institucional de bloqueo por inactividad
Route::get('/bloqueado', function () {
    return view('auth.bloqueado');
})->name('session.locked');

// Verificación pública de actas mediante código QR (solo lectura, por UUID)
Route::middleware(['throttle:60,1'])->prefix('verificar')->name('verificar.')->group(function () {
    Route::get('/asignacion/{uuid}', [VerificacionActaController::class, 'asignacion'])
        ->whereUuid('uuid')
        ->name('asignacion');
    Route::get('/devolucion/{uuid}', [VerificacionActaController::class, 'devolucion'])
        ->whereUuid('uuid')
        ->name('devolucion');
});

// Dashboard (requiere login)
Route::get('/dashboard', DashboardController::class)->middleware(['auth'])->name('dashboard');

// Perfil de usuario (editar, actualizar)
Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

// Rutas protegidas (solo autenticados)
Route::middleware(['auth'])->group(function () {
    // Establecer contraseña obligatoria de primer inicio de sesión
    Route::post('/primer-cambio-password', [PasswordController::class, 'primerCambioPassword'])->name('primer-cambio-password');

    // Visualización privada de facturas / comprobantes PDF de garantía
    Route::get('/garantias/{documento}/pdf', [GarantiaDocumentoController::class, 'verPdf'])->name('garantias.pdf');

    // Cerrar / limpiar notificación flotante de actas de asignación recién creadas
    Route::post('/notificaciones/actas-recientes/cerrar', function (Request $request) {
        $id = $request->integer('id');
        if ($id > 0) {
            $actuales = session()->get(\App\Services\AsignacionInmediataService::SESSION_KEY_ACTAS_RECIENTES, []);
            $restantes = array_values(array_filter(
                is_array($actuales) ? $actuales : [],
                fn ($item): bool => is_array($item) && ((int) ($item['id'] ?? 0)) !== $id
            ));
            if (empty($restantes)) {
                session()->forget(\App\Services\AsignacionInmediataService::SESSION_KEY_ACTAS_RECIENTES);
            } else {
                session()->put(\App\Services\AsignacionInmediataService::SESSION_KEY_ACTAS_RECIENTES, $restantes);
            }
        } else {
            session()->forget(\App\Services\AsignacionInmediataService::SESSION_KEY_ACTAS_RECIENTES);
        }

        return response()->json(['ok' => true]);
    })->name('notificaciones.actas-recientes.cerrar');

    // Módulo de Facturas y Garantías (consulta para todos los autenticados; gestión para Admin/Superadmin)
    Route::get('/facturas', [FacturaController::class, 'index'])->name('facturas.index');
    Route::post('/facturas', [FacturaController::class, 'store'])->name('facturas.store');
    Route::put('/facturas/{documento}', [FacturaController::class, 'update'])->name('facturas.update');
    Route::delete('/facturas/{documento}', [FacturaController::class, 'destroy'])->name('facturas.destroy');

    // Módulo de Actas de Descarte (consulta para todos los autenticados; gestión para Admin/Superadmin)
    Route::get('/actas-descarte', [ActaDescarteController::class, 'index'])->name('actas-descarte.index');
    Route::get('/actas-descarte/crear', [ActaDescarteController::class, 'create'])->name('actas-descarte.create');
    Route::post('/actas-descarte', [ActaDescarteController::class, 'store'])->name('actas-descarte.store');
    Route::get('/actas-descarte/{acta}/pdf', [ActaDescarteController::class, 'pdf'])->name('actas-descarte.pdf');
    Route::post('/actas-descarte/{acta}/pdf-firmado', [ActaDescarteController::class, 'subirPdfFirmado'])->name('actas-descarte.pdf-firmado');
    Route::post('/actas-descarte/{acta}/anular', [ActaDescarteController::class, 'anular'])->name('actas-descarte.anular');
    Route::put('/actas-descarte/firmantes', [ActaDescarteController::class, 'actualizarFirmantes'])->name('actas-descarte.firmantes');

    // Gestión de usuarios y catálogos del sistema (exclusivo para el Superadministrador)
    Route::middleware(['can:superadmin'])->group(function () {
        Route::patch('/usuarios/{usuario}/toggle-activo', [UserController::class, 'toggleActivo'])->name('usuarios.toggle-activo');
        Route::resource('usuarios', UserController::class)->except(['show', 'destroy']);

        Route::get('/catalogos', [CatalogoSistemaController::class, 'index'])->name('catalogos.index');
        Route::get('/catalogos/{grupo}', [CatalogoSistemaController::class, 'show'])
            ->where('grupo', '[a-z_]+')
            ->name('catalogos.show');
        Route::post('/catalogos/{grupo}', [CatalogoSistemaController::class, 'store'])
            ->where('grupo', '[a-z_]+')
            ->name('catalogos.store');
        Route::put('/catalogos/item/{catalogo}', [CatalogoSistemaController::class, 'update'])->name('catalogos.update');
        Route::patch('/catalogos/item/{catalogo}/toggle-activo', [CatalogoSistemaController::class, 'toggleActivo'])->name('catalogos.toggle-activo');
        Route::delete('/catalogos/item/{catalogo}', [CatalogoSistemaController::class, 'destroy'])->name('catalogos.destroy');
    });

    // CRUD de recursos
    Route::get('/mobiliario/bajas/exportar', [MobiliarioController::class, 'exportarBajas'])->name('mobiliario.bajas.exportar');
    Route::get('/mobiliario/bajas', [MobiliarioController::class, 'bajas'])->name('mobiliario.bajas');
    Route::get('/mobiliario/exportar', [MobiliarioController::class, 'exportar'])->name('mobiliario.exportar');
    Route::post('/mobiliario/{id}/reactivar', [MobiliarioController::class, 'reactivar'])->name('mobiliario.reactivar');
    Route::post('/mobiliario/{mobiliario}/mantenimientos', [MantenimientoMobiliarioController::class, 'store'])->name('mobiliario.mantenimientos.store');
    Route::post('/mobiliario/mantenimientos/{mantenimiento}/finalizar', [MantenimientoMobiliarioController::class, 'finalizar'])->name('mobiliario.mantenimientos.finalizar');
    Route::post('/mobiliario/mantenimientos/{mantenimiento}/cancelar', [MantenimientoMobiliarioController::class, 'cancelar'])->name('mobiliario.mantenimientos.cancelar');
    Route::get('/mobiliario/{mobiliario}/historial', [MobiliarioController::class, 'historial'])->withTrashed()->name('mobiliario.historial');
    Route::resource('mobiliario', MobiliarioController::class);

    // Módulo de Impresión de Etiquetas de Inventario (Pliegos Carta 24x y unitarias)
    Route::middleware(['can:admin'])->group(function () {
        Route::post('/alertas-reactivacion/silenciar', [AlertaReactivacionController::class, 'silenciar'])
            ->name('alertas-reactivacion.silenciar');
        Route::get('/etiquetas', [EtiquetaController::class, 'index'])->name('etiquetas.index');
        Route::post('/etiquetas/pdf', [EtiquetaController::class, 'generarPdf'])->name('etiquetas.pdf');
        Route::get('/etiquetas/individual/{tipo}/{id}', [EtiquetaController::class, 'individual'])->name('etiquetas.individual');
    });

    Route::get('/dispositivos/bajas/exportar', [DispositivoController::class, 'exportarBajas'])->name('dispositivos.bajas.exportar');
    Route::get('/dispositivos/bajas', [DispositivoController::class, 'bajas'])->name('dispositivos.bajas');
    Route::get('/dispositivos/exportar', [DispositivoController::class, 'exportar'])->name('dispositivos.exportar');
    Route::post('/dispositivos/{id}/reactivar', [DispositivoController::class, 'reactivar'])->name('dispositivos.reactivar');
    Route::get('/dispositivos/{dispositivo}/historial', [DispositivoController::class, 'historial'])->withTrashed()->name('dispositivos.historial');
    Route::post('/dispositivos/cambios-hardware/{cambio}/revertir', [DispositivoController::class, 'revertirCambioHardware'])->name('dispositivos.cambios-hardware.revertir');
    Route::get('/dispositivos/cambios-hardware/{cambio}/constancia-pdf', [DispositivoController::class, 'constanciaCambioHardwarePdf'])->name('dispositivos.cambios-hardware.pdf');
    Route::post('/dispositivos/{dispositivo}/mantenimientos', [MantenimientoDispositivoController::class, 'store'])->name('dispositivos.mantenimientos.store');
    Route::post('/dispositivos/mantenimientos/{mantenimiento}/finalizar', [MantenimientoDispositivoController::class, 'finalizar'])->name('dispositivos.mantenimientos.finalizar');
    Route::post('/dispositivos/mantenimientos/{mantenimiento}/cancelar', [MantenimientoDispositivoController::class, 'cancelar'])->name('dispositivos.mantenimientos.cancelar');
    Route::resource('dispositivos', DispositivoController::class);

    Route::get('/empleados/bajas', [EmpleadoController::class, 'bajas'])->name('empleados.bajas');
    Route::post('/empleados/{id}/reactivar', [EmpleadoController::class, 'reactivar'])->name('empleados.reactivar');
    Route::resource('empleados', EmpleadoController::class);

    Route::get('/asignaciones/bajas/exportar', [AsignacionController::class, 'exportarBajas'])->name('asignaciones.bajas.exportar');
    Route::get('/asignaciones/bajas', [AsignacionController::class, 'bajas'])->name('asignaciones.bajas');
    Route::get('/asignaciones/exportar', [AsignacionController::class, 'exportar'])->name('asignaciones.exportar');
    Route::post('/asignaciones/{id}/restore', [AsignacionController::class, 'restore'])->name('asignaciones.restore');
    Route::get('/asignaciones/{id}/restore', fn ($id) => redirect()->route('asignaciones.show', $id));
    Route::resource('asignaciones', AsignacionController::class)->except(['edit', 'update'])->parameters([
        'asignaciones' => 'asignacion',
    ]);

    // PDF de acta de asignación y detalle con soporte para registros dados de baja
    Route::get('asignaciones/{asignacion}/pdf', [AsignacionController::class, 'pdf'])->withTrashed()->name('asignaciones.pdf');
    Route::get('asignaciones/{asignacion}', [AsignacionController::class, 'show'])->withTrashed()->name('asignaciones.show');

    // Reportes (Redirección para compatibilidad)
    Route::get('/reportes/asignados', fn () => redirect()->route('asignaciones.index', request()->query()))->name('reportes.asignados');
    Route::get('/reportes/disponibles', fn () => redirect()->route('dispositivos.index', request()->query()))->name('reportes.disponibles');
    Route::get('/reportes/asignados/exportar', fn () => redirect()->route('asignaciones.exportar', request()->query()))->name('reportes.asignados.exportar');
    Route::get('/reportes/disponibles/exportar', fn () => redirect()->route('dispositivos.exportar', request()->query()))->name('reportes.disponibles.exportar');

    Route::get('/empleados/{empleado}/historial', [EmpleadoController::class, 'historial'])->withTrashed()->name('empleados.historial');
    Route::get('/empleados/{empleado}/custodia-pdf', [EmpleadoController::class, 'custodiaPdf'])->withTrashed()->name('empleados.custodia.pdf');
    Route::get('/asignaciones/empleado/{empleado}', [EmpleadoController::class, 'historial'])->withTrashed()->name('asignaciones.historial');

    Route::get('/devoluciones/bajas/exportar', [DevolucionController::class, 'exportarBajas'])->name('devoluciones.bajas.exportar');
    Route::get('/devoluciones/bajas', [DevolucionController::class, 'bajas'])->name('devoluciones.bajas');
    Route::get('/devoluciones/exportar', [DevolucionController::class, 'exportar'])->name('devoluciones.exportar');
    Route::post('/devoluciones/{id}/restore', [DevolucionController::class, 'restore'])->name('devoluciones.restore');
    Route::get('/devoluciones/{id}/restore', fn ($id) => redirect()->route('devoluciones.show', $id));
    Route::resource('devoluciones', DevolucionController::class)
        ->except(['edit', 'update'])
        ->parameters(['devoluciones' => 'devolucion']);
    Route::get('devoluciones/{devolucion}/pdf', [DevolucionController::class, 'pdf'])->withTrashed()->name('devoluciones.pdf');
    Route::get('devoluciones/{devolucion}', [DevolucionController::class, 'show'])->withTrashed()->name('devoluciones.show');

    // APIs para formularios dinámicos y búsquedas ágiles
    Route::get('/api/buscar-empleados', function (Request $request) {
        $q = trim((string) $request->input('q'));
        $query = Empleado::query();

        if ($q !== '') {
            $qSafe = addcslashes($q, '%_\\');
            $qClean = addcslashes(Empleado::normalizarIdentidad($q), '%_\\');

            $query->where(function ($sub) use ($qSafe, $qClean): void {
                $sub->where('nombre_completo', 'like', "%{$qSafe}%")
                    ->orWhere('identidad', 'like', "%{$qSafe}%")
                    ->orWhere('codigo', 'like', "%{$qSafe}%");

                if ($qClean !== '' && $qClean !== $qSafe) {
                    $sub->orWhere('identidad', 'like', "%{$qClean}%");
                }
            });
        }

        return $query->select(['id', 'codigo', 'nombre_completo', 'identidad', 'gerencia', 'ubicacion'])
            ->orderBy('nombre_completo')
            ->limit(20)
            ->get();
    });

    Route::get('/api/categorias-items/{tipo}', function (string $tipo) {
        $model = $tipo === 'mobiliario'
            ? Mobiliario::query()
            : ($tipo === 'dispositivo' ? Dispositivo::query() : null);

        if (! $model) {
            return response()->json([]);
        }

        $categorias = $model->disponibles()
            ->whereNotNull('tipo')
            ->where('tipo', '!=', '')
            ->distinct()
            ->orderBy('tipo')
            ->pluck('tipo');

        return response()->json($categorias);
    });

    Route::get('/api/buscar-items/{tipo}', function (string $tipo, Request $request) {
        $categoria = trim((string) $request->input('categoria'));
        $q = trim((string) $request->input('q'));
        $forzarId = $request->input('id');

        $baseQuery = $tipo === 'mobiliario'
            ? Mobiliario::query()
            : ($tipo === 'dispositivo' ? Dispositivo::query() : null);

        if (! $baseQuery) {
            return response()->json([]);
        }

        $query = $baseQuery->where(function ($scope) use ($forzarId): void {
            $scope->disponibles();
            if ($forzarId) {
                $scope->orWhere('id', $forzarId);
            }
        });

        if ($categoria !== '') {
            $query->where('tipo', $categoria);
        }

        if ($q !== '') {
            $qSafe = addcslashes($q, '%_\\');
            $query->where(function ($sub) use ($qSafe, $tipo): void {
                $sub->where('nombre', 'like', "%{$qSafe}%")
                    ->orWhere('etiqueta', 'like', "%{$qSafe}%");
                if ($tipo === 'dispositivo') {
                    $sub->orWhere('n_serie', 'like', "%{$qSafe}%")
                        ->orWhere('marca', 'like', "%{$qSafe}%")
                        ->orWhere('modelo', 'like', "%{$qSafe}%");
                }
            });
        }

        $columns = ['id', 'nombre', 'tipo', 'etiqueta', 'estado', 'disponibilidad', 'ubicacion'];
        if ($tipo === 'dispositivo') {
            $columns = array_merge($columns, ['marca', 'modelo', 'n_serie']);
        }

        $items = $query->select($columns)->orderBy('nombre')->limit(30)->get();

        return response()->json($items);
    });

    // API para compatibilidad con llamadas existentes
    Route::get('/api/obtener-items/{tipo}', function ($tipo) {
        $forzarId = request('id');

        $baseQuery = $tipo === 'mobiliario'
            ? Mobiliario::query()
            : ($tipo === 'dispositivo' ? Dispositivo::query() : null);

        if (! $baseQuery) {
            return [];
        }

        $query = $baseQuery->where(function ($q) use ($forzarId) {
            $q->disponibles();
            if ($forzarId) {
                $q->orWhere('id', $forzarId);
            }
        });

        return $query->select('id', 'nombre', 'etiqueta')->get();
    });
});

// Rutas de autenticación generadas por Breeze
require __DIR__.'/auth.php';
