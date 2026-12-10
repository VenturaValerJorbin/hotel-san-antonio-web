<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{PaginaController, HabitacionController, ReservaController, ContactoController, PuntosController, OperacionController, AuthController};

Route::get('/', [PaginaController::class,'inicio'])->name('inicio');
foreach (['nosotros','ubicacion','recomendaciones','restaurante','terminos','privacidad','libro_reclamaciones'] as $pagina) {
    Route::get(str_replace('_','-',$pagina),[PaginaController::class,$pagina])->name($pagina);
}
Route::get('/habitaciones',[HabitacionController::class,'habitaciones'])->name('habitaciones');
Route::get('/habitacion',[HabitacionController::class,'habitacion'])->name('habitacion');
Route::get('/reservar',[ReservaController::class,'reservar'])->name('reservar');
Route::get('/comprobante', [\App\Http\Controllers\ComprobanteController::class, 'formulario'])->name('comprobante');
Route::post('/comprobante', [\App\Http\Controllers\ComprobanteController::class, 'buscar'])->name('comprobante.buscar');
Route::get('/comprobante/ver', [\App\Http\Controllers\ComprobanteController::class, 'mostrar'])->name('comprobante.ver');
Route::post('/pagos/mercado-pago/webhook', [\App\Http\Controllers\PagoReservaController::class, 'notificar'])
    ->name('pagos.mercado-pago.webhook');
Route::get('/pagos/mercado-pago/{referencia}', [\App\Http\Controllers\PagoReservaController::class, 'estado'])
    ->whereUuid('referencia')->middleware('throttle:15,1')->name('pagos.mercado-pago.estado');
Route::post('/pagos/mercado-pago/{referencia}', [\App\Http\Controllers\PagoReservaController::class, 'iniciar'])
    ->whereUuid('referencia')->middleware('throttle:10,1')->name('pagos.mercado-pago.iniciar');
Route::post('/pagos/mercado-pago/{referencia}/comprobante', [\App\Http\Controllers\PagoReservaController::class, 'comprobante'])
    ->whereUuid('referencia')->middleware('throttle:10,1')->name('pagos.mercado-pago.comprobante');
Route::get('/contacto',[ContactoController::class,'contacto'])->name('contacto');
Route::get('/puntos',[PuntosController::class,'puntos'])->name('puntos');
Route::get('/consultar-puntos',[PuntosController::class,'consultar'])->middleware('throttle:15,1')->name('puntos.consultar');
Route::post('/reservas',[OperacionController::class,'reservar'])->middleware('throttle:10,1')->name('reservas.store');
Route::post('/contacto',[OperacionController::class,'contacto'])->middleware('throttle:5,10')->name('contacto.store');

Route::middleware('guest')->group(function () {
    Route::get('/login',[AuthController::class,'create'])->name('login');
    Route::post('/login',[AuthController::class,'store'])->middleware('throttle:5,1')->name('login.store');
});
Route::post('/logout',[AuthController::class,'destroy'])->middleware('auth')->name('logout');

Route::prefix('admin')->name('admin.')->middleware(['auth','sesion.vigente','rol:superadministrador,administrador,recepcionista'])->group(function () {
    Route::get('/', [\App\Http\Controllers\PanelController::class, 'index'])->name('inicio');
    Route::get('/api/perfil/{usuario}', [\App\Http\Controllers\Api\PerfilController::class, 'show'])->name('api.perfil.show');
    Route::get('/mi-perfil', [\App\Http\Controllers\MiPerfilController::class, 'show'])->name('perfil');
    Route::patch('/mi-perfil', [\App\Http\Controllers\MiPerfilController::class, 'updateNombre'])->name('perfil.nombre.update');
    Route::get('/mi-perfil/foto', [\App\Http\Controllers\MiPerfilController::class, 'foto'])->name('perfil.foto');
    Route::post('/mi-perfil/foto', [\App\Http\Controllers\MiPerfilController::class, 'updateFoto'])->name('perfil.foto.update');
    Route::get('/reservas', [ReservaController::class, 'reservas'])->middleware('can:reservas.ver')->name('reservas');
    Route::get('/checkin', [ReservaController::class, 'checkin'])->middleware('can:reservas.checkin')->name('checkin');
    Route::post('/checkin/{reserva}/dni', [ReservaController::class, 'consultarDni'])
        ->whereNumber('reserva')->middleware(['can:reservas.checkin', 'throttle:5,1,checkin-dni:'])->name('checkin.dni');
    Route::get('/disponibilidad', [ReservaController::class, 'disponibilidad'])->middleware('can:disponibilidad.ver')->name('disponibilidad');
    Route::get('/mensajes', [ContactoController::class, 'mensajes'])->middleware('can:mensajes.gestionar')->name('mensajes');
    Route::post('/checkin', [OperacionController::class, 'checkin'])->middleware('can:reservas.checkin')->name('checkin.store');
    Route::post('/checkout', [OperacionController::class, 'checkout'])->middleware('can:reservas.checkout')->name('checkout.store');
    Route::post('/mensajes/leido', [OperacionController::class, 'mensajeLeido'])->middleware('can:mensajes.gestionar')->name('mensajes.leido');

    Route::middleware(['rol:superadministrador,administrador', 'can:usuarios.gestionar'])->group(function () {
        Route::resource('usuarios', \App\Http\Controllers\UsuarioController::class)->except(['show', 'destroy']);
        // La API de usuarios comparte la sesión y los permisos del panel administrativo.
        Route::get('/api/usuarios', [\App\Http\Controllers\Api\UsuarioController::class, 'index'])->name('api.usuarios.index');
        Route::get('/api/usuarios/{usuario}', [\App\Http\Controllers\Api\UsuarioController::class, 'show'])->name('api.usuarios.show');
        Route::post('/api/usuarios', [\App\Http\Controllers\Api\UsuarioController::class, 'store'])->name('api.usuarios.store');
        Route::put('/api/usuarios/{usuario}', [\App\Http\Controllers\Api\UsuarioController::class, 'update'])->name('api.usuarios.update');
    });

    Route::middleware(['rol:superadministrador,administrador', 'can:permisos.gestionar'])->group(function () {
        Route::get('/permisos', [\App\Http\Controllers\PermisoController::class, 'index'])->name('permisos.index');
        Route::put('/permisos/{rol}', [\App\Http\Controllers\PermisoController::class, 'update'])->name('permisos.update');
    });

    Route::middleware('can:habitaciones.gestionar')->group(function () {
        Route::get('/habitaciones', [HabitacionController::class, 'gestion_habitaciones'])->name('habitaciones');
        Route::post('/habitaciones', [OperacionController::class, 'habitacion'])->name('habitaciones.store');
        Route::post('/habitaciones/eliminar', [OperacionController::class, 'eliminarHabitacion'])->name('habitaciones.destroy');
    });
});

// Marcadores antiguos: siempre entran a Laravel y conservan la cadena de búsqueda.
require __DIR__.'/legacy.php';
