<?php
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use App\Models\{Usuario, Rol};

Artisan::command('hotel:usuario {correo} {--nombre=} {--rol=administrador}', function () {
    $correo = mb_strtolower(trim($this->argument('correo')));
    $rol = $this->option('rol');

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 100
        || !in_array($rol, ['superadministrador', 'administrador', 'recepcionista'], true)) {
        $this->error('Indica un correo válido y el rol superadministrador, administrador o recepcionista.');
        return 1;
    }

    if (Usuario::where('correo', $correo)->exists()) {
        $this->error('Ese correo ya tiene una cuenta. Usa otro correo.');
        return 1;
    }

    $nombre = $this->option('nombre') ?: $this->ask('Nombre del personal');
    $clave = $this->secret('Contraseña (mínimo 12 caracteres)');
    $confirmation = $this->secret('Repite la contraseña');

    $validator = Validator::make(
        ['nombre' => $nombre, 'clave' => $clave, 'clave_confirmation' => $confirmation],
        ['nombre' => 'required|string|max:80', 'clave' => 'required|string|min:12|confirmed']
    );

    if ($validator->fails() || strlen((string) $clave) > 72) {
        $this->error('Revisa el nombre y la contraseña. Las dos contraseñas deben coincidir y tener entre 12 caracteres y 72 bytes.');
        return 1;
    }

$creado = DB::transaction(function () use ($rol, $nombre, $correo, $clave) {
    $role = Rol::firstOrCreate(['nombre' => $rol]);
    $rolNuevo = $role->wasRecentlyCreated;
    $role = Rol::whereKey($role->id)->lockForUpdate()->firstOrFail();

    if ($rol === 'superadministrador'
        && Usuario::where('rol_id', $role->id)->lockForUpdate()->first(['id'])) {
        return false;
    }

    if ($rolNuevo) {
        foreach (config('permisos.catalogo') as $nombrePermiso => $descripcion) {
            \App\Models\Permiso::firstOrCreate(
                ['nombre' => $nombrePermiso],
                compact('descripcion')
            );
        }

        $permisos = $rol === 'recepcionista'
            ? config('permisos.recepcionista')
            : array_keys(config('permisos.catalogo'));

        $role->permisos()->sync(
            \App\Models\Permiso::whereIn('nombre', $permisos)->pluck('id')
        );
    }

    Usuario::create([
        'rol_id' => $role->id,
        'nombres' => $nombre,
        'correo' => $correo,
        'clave' => Hash::make($clave),
        'activo' => true,
    ]);

    return true;
});

if (!$creado) {
    $this->error('Ya existe una cuenta de superadministrador.');
    return 1;
}

$this->info('Usuario creado. Ya puede iniciar sesión.');
return 0;
})->purpose('Crear un usuario del personal sin reemplazar cuentas existentes');

Artisan::command('hotel:conciliar-pagos', function (\App\Services\PagoReserva $pagos): int {
    $errores = $pagos->reconciliarPendientes();
    if ($errores > 0) {
        $this->warn("$errores pago(s) de prueba siguen pendientes de verificación.");
        return 1;
    }

    return 0;
})->purpose('Verificar órdenes de Mercado Pago y liberar reservas de prueba vencidas');

Schedule::command('hotel:conciliar-pagos')->everyFiveMinutes()->withoutOverlapping()
    ->when(fn () => \App\Services\MercadoPago::habilitado());
