@extends('layouts.panel')

@section('contenido')
    <h1>Mi perfil</h1>

    <div class="card mt-3">
        <div class="card-body p-4">
            @if (session('foto_guardada'))
                <div class="alert alert-success" role="status">
                    {{ session('foto_guardada') }}
                </div>
            @endif

            <div class="d-flex flex-wrap align-items-start gap-3">
                @if ($tieneFoto)
                    <img src="{{ route('admin.perfil.foto') }}" alt="Foto de perfil"
                         width="84" height="84" class="rounded-circle object-fit-cover">
                @else
                    <span class="rounded-circle bg-light text-dark d-inline-flex
                                 align-items-center justify-content-center fs-3 flex-shrink-0"
                          style="width:84px;height:84px" aria-hidden="true">
                        {{ mb_strtoupper(mb_substr(trim($usuario->nombres), 0, 1)) }}
                    </span>
                @endif

                <form action="{{ route('admin.perfil.foto.update') }}"
                      method="POST" enctype="multipart/form-data">
                    @csrf
                    <label for="foto" class="form-label fw-semibold">Cambiar foto</label>
                    <input id="foto" name="foto" type="file"
                           class="form-control @error('foto') is-invalid @enderror"
                           accept="image/jpeg,image/png,image/webp"
                           aria-describedby="foto-ayuda" required>
                    <div id="foto-ayuda" class="form-text">JPG, PNG o WebP. Máximo 2 MB.</div>

                    @error('foto')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    <button type="submit" class="btn btn-danger mt-3">Guardar foto</button>
                </form>
            </div>

            <hr>
            @if (session('nombre_guardado'))
    <div class="alert alert-success" role="status">
        {{ session('nombre_guardado') }}
    </div>
@endif

<form action="{{ route('admin.perfil.nombre.update') }}" method="POST" class="mb-4">
    @csrf
    @method('PATCH')

    <label for="nombres" class="form-label fw-semibold">Nombre</label>
    <div class="row g-2 align-items-start">
        <div class="col-sm-7 col-lg-5">
            <input id="nombres" name="nombres" type="text"
                   class="form-control @error('nombres') is-invalid @enderror"
                   value="{{ old('nombres', $usuario->nombres) }}"
                   minlength="3" maxlength="80" autocomplete="name" required>

            @error('nombres')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="col-sm-auto">
            <button type="submit" class="btn btn-danger">Guardar nombre</button>
        </div>
    </div>
</form>

<dl class="row mb-0">
    <dt class="col-sm-3">Correo de acceso</dt>
    <dd class="col-sm-9">{{ $usuario->correo }}</dd>

    <dt class="col-sm-3">Rol actual</dt>
    <dd class="col-sm-9">
        {{ \Illuminate\Support\Str::headline($usuario->rol->nombre) }}
    </dd>
</dl>
        </div>
    </div>
@endsection
