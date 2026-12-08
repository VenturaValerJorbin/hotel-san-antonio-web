@extends('layouts.publico')
@section('contenido')
<x-hero
    titulo="Reserva tu habitación"
    descripcion="Confirma tu estadía en Bagua y vive una experiencia inolvidable."
    :migas='[["Inicio", ""], ["Habitaciones", "habitaciones"], ["Reserva", null]]' />

<main class="container py-4 py-lg-5">
    <form id="formReserva" action="{{ route('reservas.store') }}" method="post" novalidate data-porcentaje="{{ $porcentaje }}"
        data-consulta-puntos="{{ url("consultar-puntos") }}">
        @csrf

        <div class="row g-4">
            <div class="col-12 col-lg-7">
                <section class="sa-card sa-card-cuerpo">
                    <h2 class="h4 mb-3"><i class="bi bi-house-heart text-danger"></i> Datos de la reserva</h2>

                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label requerido" for="tipo_id">Habitación seleccionada</label>
                            <select class="form-select @error('tipo_id') is-invalid @enderror" id="tipo_id" name="tipo_id" required>
                                <option value="" data-precio="0">Selecciona una habitación...</option>
                                @foreach ($tipos as $t)
                                    <option value="{{ $t->id }}" data-precio="{{ $t->precioNoche }}" data-nombre="{{ $t->nombre }}"
                                        data-pisos="{{ implode(",", $t->pisos) }}" {{ $tipoElegido === (string) $t->id ? "selected" : "" }}>
                                        {{ $t->nombre }} · {{ $t->descripcion }} · {{ $t->capacidad }} {{ $t->capacidad === 1 ? "persona" : "personas" }} · {{ soles($t->precioNoche) }} por noche
                                    </option>
                                @endforeach
                            </select>
                            <x-error-campo campo="tipo_id" />
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="piso">Piso de preferencia</label>
                            <select class="form-select @error('piso') is-invalid @enderror" id="piso" name="piso">
                                <option value="0">Sin preferencia</option>
                                @foreach ($pisosDelTipo as $p)
                                    <option value="{{ $p }}" {{ $pisoElegido === $p ? "selected" : "" }}>Piso {{ $p }}</option>
                                @endforeach
                            </select>
                            <x-error-campo campo="piso" />
                        </div>
                        <div class="col-12">
                            <label class="form-label requerido" for="plan_pension_id">Plan de alimentación</label>
                            <select class="form-select @error('plan_pension_id') is-invalid @enderror" id="plan_pension_id" name="plan_pension_id" required>
                                @foreach ($planes as $p)
                                    <option value="{{ $p->id }}" data-precio="{{ $p->precioPorNoche }}" data-descripcion="{{ $p->descripcion }}"
                                        {{ $planElegido === $p->id ? "selected" : "" }}>
                                        {{ $p->nombre }}{{ $p->precioPorNoche > 0 ? " (+" . soles($p->precioPorNoche) . " por noche)" : "" }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text" id="planDescripcion"></div>
                            <x-error-campo campo="plan_pension_id" />
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label requerido" for="fecha_ingreso">Fecha de ingreso</label>
                            <input class="form-control @error('fecha_ingreso') is-invalid @enderror" type="date" id="fecha_ingreso" name="fecha_ingreso"
                                min="{{ date("Y-m-d") }}" value="{{ $ingreso }}" required>
                            <x-error-campo campo="fecha_ingreso" />
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label requerido" for="fecha_salida">Fecha de salida</label>
                            <input class="form-control @error('fecha_salida') is-invalid @enderror" type="date" id="fecha_salida" name="fecha_salida"
                                min="{{ date("Y-m-d", strtotime("+1 day")) }}" value="{{ $salida }}" required>
                            <x-error-campo campo="fecha_salida" />
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label requerido" for="tipo_documento">Tipo de documento</label>
                            <select class="form-select @error('tipo_documento') is-invalid @enderror" id="tipo_documento" name="tipo_documento" required>
                                <option value="DNI" {{ old("tipo_documento", "DNI") === "DNI" ? "selected" : "" }}>DNI</option>
                                <option value="PASAPORTE" {{ old("tipo_documento", "DNI") === "PASAPORTE" ? "selected" : "" }}>Pasaporte</option>
                            </select>
                            <x-error-campo campo="tipo_documento" />
                        </div>
                        <div class="col-12 col-sm-8">
                            <label class="form-label requerido" for="numero_documento">Número de documento</label>
                            <input class="form-control @error('numero_documento') is-invalid @enderror" id="numero_documento" name="numero_documento" maxlength="12"
                                placeholder="Ej. 12345678" value="{{ old("numero_documento") }}" inputmode="text" required>
                            <x-error-campo campo="numero_documento" />
                            @env('local')
                                <p class="form-text mb-0" data-dni-demo="00000001" data-nombre-demo="Ana Pérez Demo">
                                    Para la demostración, usa el DNI ficticio 00000001.
                                </p>
                            @endenv
                        </div>
                        <div class="col-12">
                            <label class="form-label requerido" for="nombre_completo">Nombre completo</label>
                            <input class="form-control @error('nombre_completo') is-invalid @enderror" id="nombre_completo" name="nombre_completo" maxlength="160"
                                placeholder="Ej. Juan Pérez García" value="{{ old("nombre_completo") }}" autocomplete="name" required>
                            <x-error-campo campo="nombre_completo" />
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label requerido" for="telefono">Celular / WhatsApp</label>
                            <input class="form-control @error('telefono') is-invalid @enderror" type="tel" id="telefono" name="telefono" maxlength="16"
                                placeholder="Ej. 914 137 531" value="{{ old("telefono") }}" autocomplete="tel" required>
                            <x-error-campo campo="telefono" />
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label" for="correo">Correo electrónico (opcional)</label>
                            <input class="form-control @error('correo') is-invalid @enderror" type="email" id="correo" name="correo" maxlength="100"
                                placeholder="Ej. correo@ejemplo.com" value="{{ old("correo") }}" autocomplete="email">
                            <x-error-campo campo="correo" />
                        </div>
                    </div>

                    <hr class="my-4">
                    <h2 class="h4"><i class="bi bi-credit-card text-danger"></i> Pago</h2>
                    <p class="text-muted small">Selecciona cuánto pagar ahora y cómo deseas hacerlo.</p>

                    <div class="mb-3">
                        <label class="form-label requerido" for="modalidad_pago">Modalidad de pago</label>
                        <select class="form-select @error('modalidad_pago') is-invalid @enderror" id="modalidad_pago" name="modalidad_pago" required>
                            <option value="completo" {{ $modalidad === "completo" ? "selected" : "" }}>Pagar el 100 % ahora</option>
                            @if ($beneficio)
                                <option value="fraccionado" data-puntos-requeridos="{{ (int) $beneficio["puntos_requeridos"] }}"
                                    {{ $modalidad === "fraccionado" ? "selected" : "" }} disabled>
                                    Pagar el {{ $porcentaje }} % ahora y el resto al llegar (huéspedes frecuentes)
                                </option>
                            @endif
                        </select>
                        <x-error-campo campo="modalidad_pago" />

                        @if ($beneficio)
                            <div class="sa-caja-crema mt-2 p-3" id="verificarPuntos">
                                <div class="small fw-bold mb-2"><i class="bi bi-award text-danger"></i> ¿Eres huésped frecuente? Verifica tus puntos para desbloquear tus beneficios (pago fraccionado, descuentos y más).</div>
                                <div class="d-flex flex-wrap gap-2 align-items-center">
                                    <button type="button" class="btn-linea btn-sm" id="btnVerificarPuntos">Verificar mis puntos</button>
                                    <span class="small" id="resultadoVerificacion"></span>
                                </div>
                            </div>
                        @endif
                        <div class="sa-caja-crema mt-2 p-3 d-none" id="listaBeneficios">
                            <div class="small fw-bold mb-2"><i class="bi bi-stars text-danger"></i> Tus beneficios de huésped frecuente: elige los que quieras usar en esta reserva.</div>
                            <div id="checksBeneficios"></div>
                        </div>
                        <div class="form-text">
                            Acumulas puntos en cada estadía.
                            <a href="{{ url("puntos") }}#consulta" target="_blank" rel="noopener" id="linkVerPuntos" data-base="{{ url("puntos") }}">Consulta tus puntos</a>
                            o <a href="{{ url("puntos") }}">conoce el programa completo</a>.
                        </div>
                    </div>

                    @if (\App\Services\MercadoPago::habilitado())
                        <input type="radio" name="metodo_pago" value="tarjeta" checked hidden>
                        <p class="sa-caja-crema mb-2">El pago se completa en Mercado Pago con una tarjeta de prueba.</p>
                    @else
                    <div class="row g-2 mb-1">
                        @foreach (["yape" => ["Yape", "bi-phone"], "tarjeta" => ["Tarjeta Visa", "bi-credit-card-2-front"], "transferencia" => ["Transferencia", "bi-bank"]] as $clave => [$texto, $icono])
                            <div class="col-12 col-md-4">
                                <label class="sa-metodo">
                                    <input type="radio" name="metodo_pago" value="{{ $clave }}" {{ old("metodo_pago") === $clave ? "checked" : "" }}>
                                    <span><i class="bi {{ $icono }} fs-4"></i> <strong>{{ $texto }}</strong></span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    @endif
                    <x-error-campo campo="metodo_pago" />

                    <div class="form-check mt-4">
                        <input class="form-check-input @error('acepta') is-invalid @enderror" type="checkbox" id="acepta" name="acepta" required>
                        <label class="form-check-label" for="acepta">
                            Acepto los <a href="{{ url("terminos") }}" target="_blank" rel="noopener">términos y condiciones</a> y la
                            <a href="{{ url("privacidad") }}" target="_blank" rel="noopener">política de privacidad</a>: el pago no es reembolsable, salvo que la habitación no corresponda a lo publicado en esta web.
                        </label>
                        <x-error-campo campo="acepta" />
                    </div>
                </section>
            </div>

            <div class="col-12 col-lg-5">
                <aside class="sa-card sa-card-cuerpo resumen-fijo">
                    <h2 class="h4"><i class="bi bi-receipt text-danger"></i> Resumen de tu reserva</h2>
                    <p class="text-muted small">Revisa los detalles de tu estadía.</p>
                    <dl class="row mb-0">
                        <dt class="col-6 fw-normal text-muted">Habitación</dt><dd class="col-6 text-end" id="r_habitacion">—</dd>
                        <dt class="col-6 fw-normal text-muted">Piso</dt><dd class="col-6 text-end" id="r_piso">Sin preferencia</dd>
                        <dt class="col-6 fw-normal text-muted">Ingreso</dt><dd class="col-6 text-end" id="r_ingreso">—</dd>
                        <dt class="col-6 fw-normal text-muted">Salida</dt><dd class="col-6 text-end" id="r_salida">—</dd>
                        <dt class="col-6 fw-normal text-muted">Estadía</dt><dd class="col-6 text-end" id="r_noches">—</dd>
                        <dt class="col-6 fw-normal text-muted">Plan de alimentación</dt><dd class="col-6 text-end" id="r_plan">—</dd>
                        <dt class="col-6 fw-normal text-muted">Tarifa por noche</dt><dd class="col-6 text-end" id="r_tarifa">S/ 0.00</dd>
                    </dl>
                    <hr>
                    <div class="d-flex justify-content-between mb-2 text-success d-none" id="r_descuento_fila">
                        <span>Descuento huésped frecuente</span><strong id="r_descuento">-S/ 0.00</strong>
                    </div>
                    <div class="d-flex justify-content-between fw-bold mb-2"><span>Total de la reserva</span><span id="r_total">S/ 0.00</span></div>
                    <div class="sa-caja-pago mb-2">
                        <div class="d-flex justify-content-between"><span id="r_ahora_txt">Pagas ahora (100 %)</span><strong id="r_ahora">S/ 0.00</strong></div>
                    </div>
                    <div class="sa-caja-crema d-flex justify-content-between mb-3">
                        <span>Saldo pendiente (al llegar)</span><strong id="r_saldo">S/ 0.00</strong>
                    </div>
                    <button class="btn-sa w-100" type="submit">Confirmar reserva <i class="bi bi-arrow-right"></i></button>
                    <p class="text-center small text-muted mt-2 mb-0"><i class="bi bi-lock"></i> Tus datos están protegidos y son confidenciales.</p>
                    <div class="sa-caja-crema small mt-3"><i class="bi bi-chat-dots"></i> ¿Tienes alguna consulta? Escríbenos por WhatsApp al {{ $hotel["whatsapp_texto"] }}.</div>
                </aside>
            </div>
        </div>
    </form>
</main>

@endsection
