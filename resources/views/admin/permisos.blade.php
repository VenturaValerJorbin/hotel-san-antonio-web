@extends('layouts.panel')

@section('contenido')
<h1 class="h3">Permisos por rol</h1>
<p class="text-muted">
    Configura los permisos de los roles a tu cargo. Para registrar entradas o salidas,
    habilita también Consultar reservas.
</p>

@if ($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif

<div class="row g-4">
    @foreach ($roles as $rol)
        @php
            $puedeEditar = $rol->nombre === 'recepcionista'
                || ($rol->nombre === 'administrador'
                    && auth()->user()->rol?->nombre === 'superadministrador');
        @endphp

        <div class="col-lg-6">
            <section class="sa-card p-4 h-100">
                <h2 class="h5 mb-3">{{ ucfirst($rol->nombre) }}</h2>

                <form method="post" action="{{ route('admin.permisos.update', $rol) }}">
                    @csrf
                    @method('PUT')

                    @foreach ($permisos as $permiso)
                        @php
                            $restringido = $rol->nombre === 'recepcionista'
                                && in_array($permiso->nombre, config('permisos.solo_administrador'), true);
                        @endphp

                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="permisos[]"
                                   value="{{ $permiso->nombre }}" id="permiso-{{ $rol->id }}-{{ $permiso->id }}"
                                   @checked($rol->nombre === 'superadministrador' || $rol->permisos->contains('id', $permiso->id))
                                   @disabled(!$puedeEditar || $restringido)>
                            <label class="form-check-label" for="permiso-{{ $rol->id }}-{{ $permiso->id }}">
                                {{ $permiso->descripcion }}
                            </label>
                        </div>
                    @endforeach

                    @if ($puedeEditar)
                        <button type="submit" class="btn-sa mt-3">Guardar permisos</button>
                    @endif
                </form>
            </section>
        </div>
    @endforeach
</div>
@endsection
