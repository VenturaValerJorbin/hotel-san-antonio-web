@extends('layouts.publico')
@section('contenido')
<main class="container py-5">
    <section class="sa-card sa-card-cuerpo mx-auto" style="max-width: 28rem">
        <div class="sa-subtitulo">Hotel San Antonio</div>
        <h1 class="h3">Acceso del personal</h1>
        <p class="text-muted">Ingresa para gestionar la recepción del hotel.</p>
        <form method="post" action="{{ route('login.store') }}">
            @csrf
            <div class="mb-3">
                <label for="correo" class="form-label">Correo electrónico</label>
                <input id="correo" name="correo" type="email" class="form-control" value="{{ old('correo') }}" required autocomplete="username" autofocus>
                @error('correo') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
            </div>
            <div class="mb-4">
                <label for="password" class="form-label">Contraseña</label>
                <input id="password" name="password" type="password" class="form-control" required autocomplete="current-password">
                @error('password') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
            </div>
            <button class="btn-sa w-100" type="submit">Ingresar</button>
        </form>
    </section>
</main>
@endsection
