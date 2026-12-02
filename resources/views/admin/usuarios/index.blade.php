@extends('layouts.panel')
@section('contenido')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><h1 class="h3">Usuarios del personal</h1><p class="text-muted mb-0">Administra las cuentas que pueden acceder al panel del hotel.</p></div>
    <a class="btn-sa text-decoration-none" href="{{ route('admin.usuarios.create') }}"><i class="bi bi-person-plus"></i> Nuevo usuario</a>
</div>
<form id="buscarUsuarios" method="get" class="row g-2 mb-4" role="search" data-api="{{ route('admin.api.usuarios.index') }}" data-editar="{{ route('admin.usuarios.index') }}" data-actual="{{ auth()->id() }}">
    <div class="col-sm-8 col-lg-5"><label class="visually-hidden" for="buscar">Buscar por nombre o correo</label><input class="form-control" id="buscar" name="buscar" value="{{ $buscar }}" placeholder="Nombre o correo" maxlength="100"></div>
    <div class="col-auto"><button class="btn btn-outline-secondary">Buscar</button></div>
    <div class="col-auto"><a class="btn btn-link" href="{{ route('admin.usuarios.index') }}">Limpiar</a></div>
</form>
<p id="estadoBusquedaUsuarios" class="small text-muted" role="status" aria-live="polite"></p>
<div class="sa-card p-3 table-responsive">
<table class="table align-middle mb-0">
    <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th><th>Acciones</th></tr></thead>
    <tbody id="tablaUsuarios">@forelse ($usuarios as $usuario)
        <tr><td>{{ $usuario->nombres }} @if ($usuario->id === auth()->id())<span class="badge text-bg-light">Tú</span>@endif</td>
            <td>{{ $usuario->correo }}</td><td>{{ ucfirst($usuario->rol->nombre) }}</td>
            <td><span class="badge {{ $usuario->activo ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $usuario->activo ? 'Activo' : 'Inactivo' }}</span></td>
            <td><a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.usuarios.edit', $usuario) }}" aria-label="Editar a {{ $usuario->nombres }}">Editar</a></td></tr>
    @empty<tr><td colspan="5" class="text-center text-muted py-4">No se encontraron usuarios.</td></tr>@endforelse</tbody>
</table></div>
<div id="paginacionUsuarios" class="mt-3">{{ $usuarios->links() }}</div>
@endsection
@push('scripts')
<script src="{{ recurso('assets/js/usuarios.js') }}" defer></script>
@endpush
