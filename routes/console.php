<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\{Usuario, Rol};

Artisan::command('hotel:usuario {correo} {--nombre=} {--rol=administrador}', function () {
    $correo=$this->argument('correo');
    $rol=$this->option('rol');
    if (!filter_var($correo,FILTER_VALIDATE_EMAIL) || strlen($correo)>100 || !in_array($rol,['administrador','recepcionista'],true)) {
        $this->error('Indica un correo válido y el rol administrador o recepcionista.'); return 1;
    }
    if (Usuario::where('correo',$correo)->exists()) { $this->error('Ese usuario ya existe. No se modificó su contraseña.'); return 1; }
    $nombre=$this->option('nombre') ?: $this->ask('Nombre del personal');
    $clave=$this->secret('Contraseña (mínimo 12 caracteres)');
    $confirmation=$this->secret('Repite la contraseña');
    $validator=Validator::make(['nombre'=>$nombre,'clave'=>$clave,'clave_confirmation'=>$confirmation],['nombre'=>'required|string|max:80','clave'=>'required|string|min:12|confirmed']);
    if ($validator->fails()) { $this->error('Revisa el nombre y la contraseña; deben coincidir ambas contraseñas.'); return 1; }
    $role=Rol::firstOrCreate(['nombre'=>$rol]);
    if ($role->wasRecentlyCreated) {
        foreach (config('permisos.catalogo') as $nombrePermiso => $descripcion) {
            \App\Models\Permiso::firstOrCreate(['nombre'=>$nombrePermiso], compact('descripcion'));
        }
        $nombres = $rol === 'administrador' ? array_keys(config('permisos.catalogo')) : config('permisos.recepcionista');
        $role->permisos()->sync(\App\Models\Permiso::whereIn('nombre', $nombres)->pluck('id'));
    }
    Usuario::create(['rol_id'=>$role->id,'nombres'=>$nombre,'correo'=>$correo,'clave'=>Hash::make($clave),'activo'=>1]);
    $this->info('Usuario creado. Ya puede iniciar sesión.');
})->purpose('Crear un usuario del personal sin reemplazar cuentas existentes');
