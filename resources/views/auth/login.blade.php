@extends('layouts.auth')
@section('contenido')
<div class="text-center mb-4">
    <img src="{{ url('assets/img/logo.png') }}" alt="Hotel San Antonio" style="width: 64px; height: 64px; object-fit: contain;">
    <h1 class="h3 mt-2 mb-1">Bienvenido</h1>
    <p class="text-muted">Inicia sesión para continuar</p>
</div>
<form method="post" action="{{ route('login.store') }}">
    @csrf
    <div class="mb-3">
        <label for="correo" class="form-label">Correo electrónico</label>
        <input id="correo" name="correo" type="email" class="form-control" value="{{ old('correo') }}" required autocomplete="username" autofocus>
        @error('correo') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
    </div>
    <div class="mb-4">
        <label for="password" class="form-label">Contraseña</label>
        <div class="input-group">
            <input id="password" name="password" type="password" class="form-control" required autocomplete="current-password">
            <button type="button" class="btn btn-outline-secondary d-none" data-ver-contrasena
                    aria-controls="password" aria-label="Mostrar contraseña" title="Mostrar contraseña">
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        </div>
        @error('password') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
    </div>
    <button class="btn-sa w-100" type="submit">Ingresar</button>
</form>
@endsection
