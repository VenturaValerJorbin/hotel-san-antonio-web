@extends('layouts.panel')
@section('contenido')
<h1 class="h3">Permisos por rol</h1>
<p class="text-muted">Selecciona qué operaciones puede realizar recepción. Para registrar entradas o salidas también debe estar habilitada la consulta de reservas. Los administradores conservan todos los permisos para mantener la gestión del sistema.</p>
@if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
<div class="row g-4">@foreach ($roles as $rol)
<div class="col-lg-6"><section class="sa-card p-4 h-100"><h2 class="h5 mb-3">{{ ucfirst($rol->nombre) }}</h2>
    <form method="post" action="{{ route('admin.permisos.update', $rol) }}">
        @csrf @method('PUT')
        @foreach ($permisos as $permiso)
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permisos[]" value="{{ $permiso->nombre }}" id="permiso-{{ $rol->id }}-{{ $permiso->id }}"
                    @checked($rol->permisos->contains('id', $permiso->id))
                    @disabled($rol->nombre !== 'recepcionista' || in_array($permiso->nombre, config('permisos.solo_administrador'), true))>
                <label class="form-check-label" for="permiso-{{ $rol->id }}-{{ $permiso->id }}">{{ $permiso->descripcion }}</label>
            </div>
        @endforeach
        @if ($rol->nombre === 'recepcionista')<button class="btn-sa mt-3">Guardar permisos</button>@endif
    </form>
</section></div>@endforeach</div>
@endsection
