@extends('layouts.panel')
@section('contenido')
<h1 class="h3 mb-4">{{ $titulo }}</h1>
<form method="post" action="{{ $usuario->exists ? route('admin.usuarios.update', $usuario) : route('admin.usuarios.store') }}" class="sa-card p-4">
    @csrf
    @if ($usuario->exists) @method('PUT') @endif
    @if ($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="row g-3">
        <div class="col-md-6"><label for="nombres" class="form-label">Nombre completo</label><input id="nombres" name="nombres" class="form-control" value="{{ old('nombres', $usuario->nombres) }}" required minlength="3" maxlength="80" autocomplete="name"></div>
        <div class="col-md-6"><label for="correo" class="form-label">Correo de acceso</label><input id="correo" name="correo" type="email" class="form-control" value="{{ old('correo', $usuario->correo) }}" required maxlength="100" autocomplete="username"></div>
        <div class="col-md-6"><label for="rol_id" class="form-label">Rol</label><select id="rol_id" name="rol_id" class="form-select" required>@foreach ($roles as $rol)<option value="{{ $rol->id }}" @selected(old('rol_id', $usuario->rol_id) == $rol->id)>{{ ucfirst($rol->nombre) }}</option>@endforeach</select></div>
        <div class="col-md-6"><label for="activo" class="form-label">Estado</label><select id="activo" name="activo" class="form-select"><option value="1" @selected(old('activo', $usuario->activo) == 1)>Activo</option><option value="0" @selected(old('activo', $usuario->activo) == 0)>Inactivo</option></select><div class="form-text">Una cuenta inactiva no puede acceder al panel.</div></div>
        <div class="col-md-6"><label for="password" class="form-label">{{ $usuario->exists ? 'Nueva contraseña (opcional)' : 'Contraseña' }}</label><input id="password" name="password" type="password" class="form-control" minlength="12" maxlength="72" autocomplete="new-password" @required(!$usuario->exists)><div class="form-text">Mínimo 12 caracteres, incluyendo letras y números. @if ($usuario->exists) Déjala vacía para conservar la actual. @endif</div></div>
        <div class="col-md-6"><label for="password_confirmation" class="form-label">Repetir contraseña</label><input id="password_confirmation" name="password_confirmation" type="password" class="form-control" minlength="12" maxlength="72" autocomplete="new-password" @required(!$usuario->exists)></div>
    </div>
    <div class="d-flex gap-3 mt-4"><button class="btn-sa">Guardar usuario</button><a class="btn btn-outline-secondary" href="{{ route('admin.usuarios.index') }}">Cancelar</a></div>
</form>
@endsection
