@extends('layouts.publico')
@section('contenido')
<x-hero
    titulo="Contacto"
    descripcion="Estamos listos para ayudarte y darte la bienvenida en Bagua, Amazonas, Perú."
    :migas='[["Inicio", ""], ["Contacto", null]]' />

<main class="container py-4 py-lg-5">
    <div class="row g-4">
        <div class="col-12 col-lg-6">
            <section class="sa-card sa-card-cuerpo">
                <h2 class="h4">Formulario de contacto</h2>
                <div class="sa-linea-dorada"></div>
                <p class="text-muted small">Escríbenos y te responderemos a la brevedad. Estaremos encantados de ayudarte con tu reserva o cualquier consulta.</p>
                <form id="formContacto" action="{{ route('contacto.store') }}" method="post" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label class="form-label requerido" for="nombre">Nombre completo</label>
                        <input class="form-control @error('nombre') is-invalid @enderror" id="nombre" name="nombre" maxlength="100" placeholder="Tu nombre completo" value="{{ old("nombre") }}" required>
                        <x-error-campo campo="nombre" />
                    </div>
                    <div class="mb-3">
                        <label class="form-label requerido" for="correo">Correo electrónico</label>
                        <input class="form-control @error('correo') is-invalid @enderror" type="email" id="correo" name="correo" maxlength="100" placeholder="tu@email.com" value="{{ old("correo") }}" required>
                        <x-error-campo campo="correo" />
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label requerido" for="telefono">Celular / WhatsApp</label>
                            <input class="form-control @error('telefono') is-invalid @enderror" type="tel" id="telefono" name="telefono" maxlength="16" placeholder="Ej. 914 137 531" value="{{ old("telefono") }}" required>
                            <x-error-campo campo="telefono" />
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label requerido" for="asunto">Asunto</label>
                            <select class="form-select @error('asunto') is-invalid @enderror" id="asunto" name="asunto" required>
                                <option value="">Selecciona un asunto</option>
                                @foreach ($asuntos as $clave => $texto)
                                    <option value="{{ $clave }}" {{ $asuntoElegido === $clave ? "selected" : "" }}>{{ $texto }}</option>
                                @endforeach
                            </select>
                            <x-error-campo campo="asunto" />
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label requerido" for="mensaje">Mensaje</label>
                        <textarea class="form-control @error('mensaje') is-invalid @enderror" id="mensaje" name="mensaje" rows="4" maxlength="500" placeholder="Cuéntanos en qué podemos ayudarte..." required>{{ old("mensaje") }}</textarea>
                        <x-error-campo campo="mensaje" />
                    </div>
                    <button class="btn-sa w-100" type="submit"><i class="bi bi-send"></i> Enviar mensaje</button>
                    <p class="form-text mt-2 mb-0">Al enviar este formulario aceptas nuestra <a href="{{ url("privacidad") }}" target="_blank" rel="noopener">política de privacidad</a>.</p>
                </form>
            </section>
        </div>

        <div class="col-12 col-lg-6">
            <section class="sa-card sa-card-cuerpo mb-4">
                <h2 class="h4">Datos de contacto</h2>
                <div class="sa-linea-dorada"></div>
                <ul class="list-unstyled mb-0">
                    <li class="mb-3"><i class="bi bi-geo-alt-fill text-danger"></i> <strong>Dirección</strong><br>{{ $hotel["direccion"] }}</li>
                    <li class="mb-3"><i class="bi bi-telephone-fill text-danger"></i> <strong>Teléfono</strong><br><a href="tel:{{ preg_replace('/\D/', '', $hotel["telefono"]) }}">{{ $hotel["telefono"] }}</a></li>
                    <li class="mb-3"><i class="bi bi-whatsapp text-danger"></i> <strong>WhatsApp</strong><br><a href="https://wa.me/{{ $hotel["whatsapp"] }}">{{ $hotel["whatsapp_texto"] }}</a></li>
                    <li class="mb-3"><i class="bi bi-envelope-fill text-danger"></i> <strong>Correo electrónico</strong><br>{{ $hotel["correo"] }}</li>
                    <li class="mb-3"><i class="bi bi-wallet2 text-danger"></i> <strong>Yape</strong><br>{{ $hotel["yape"] }}</li>
                    <li><i class="bi bi-clock text-danger"></i> <strong>Recepción</strong><br>Atención las 24 horas</li>
                </ul>
            </section>
            <section class="sa-card sa-card-cuerpo d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <h2 class="h5 mb-1">¿Prefieres atención directa?</h2>
                    <p class="small text-muted mb-0">Escríbenos por WhatsApp y te ayudamos de inmediato.</p>
                </div>
                <a class="btn-sa text-decoration-none text-center" href="https://wa.me/{{ $hotel["whatsapp"] }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> {{ $hotel["whatsapp_texto"] }}</a>
            </section>
        </div>
    </div>
</main>

@endsection
