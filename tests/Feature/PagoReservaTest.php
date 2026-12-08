<?php

namespace Tests\Feature;

use App\Models\Pago;
use App\Models\TipoHabitacion;
use App\Services\PagoReserva;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PagoReservaTest extends TestCase
{
    use DatabaseTransactions;

    private const API = 'https://api.mercadopago.com/v1/orders';
    private const ORDEN = 'ORDTST01KS5AJ6HTK2HRQ3XJ3C2JCKP9';
    private const CHECKOUT = 'https://www.mercadopago.com.pe/checkout/v1/redirect?order_id='.self::ORDEN;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('hotel_san_antonio_testing', DB::connection()->getDatabaseName());

        config([
            'app.url' => 'https://hotel.test',
            'services.mercado_pago.pruebas' => true,
            'services.mercado_pago.access_token' => 'credencial-ficticia',
            'services.mercado_pago.webhook_secret' => 'firma-ficticia',
        ]);
        Http::preventStrayRequests();
    }

    private function reservar(string $modalidad = 'completo'): Pago
    {
        $respuesta = $this->post('/reservas', [
            'tipo_id' => TipoHabitacion::where('nombre', 'Ejecutiva')->firstOrFail()->id,
            'plan_pension_id' => 1, 'fecha_ingreso' => date('Y-m-d'),
            'fecha_salida' => date('Y-m-d', strtotime('+2 days')), 'tipo_documento' => 'DNI',
            'numero_documento' => '70000001', 'nombre_completo' => 'Carlos Pérez Díaz',
            'telefono' => '999111222', 'correo' => 'carlos@example.com',
            'modalidad_pago' => $modalidad, 'acepta' => 'on',
        ]);
        $respuesta->assertSessionHasNoErrors();
        $pago = Pago::query()->where('pasarela', PagoReserva::PASARELA)->sole();
        $respuesta->assertRedirect(route('pagos.mercado-pago.estado', $pago->mp_referencia));

        return $pago;
    }

    private function ruta(Pago $pago): string
    {
        return '/pagos/mercado-pago/'.$pago->mp_referencia;
    }

    private function orden(Pago $pago, array $datos = []): array
    {
        return array_replace([
            'id' => self::ORDEN,
            'external_reference' => $pago->mp_referencia,
            'checkout_url' => self::CHECKOUT,
            'currency' => 'PEN',
            'total_amount' => $pago->monto,
            'status' => 'created',
        ], $datos);
    }

    public function test_crea_una_orden_y_confirma_una_sola_vez_al_verificar_pago_total(): void
    {
        $pago = $this->reservar();
        $ruta = $this->ruta($pago);
        $this->assertSame('total', $pago->tipo);
        $this->assertSame('pendiente', $pago->reserva->estado);
        $this->assertNull($pago->fecha_pago);

        Http::fake([
            self::API => Http::response($this->orden($pago), 201),
            self::API.'/'.self::ORDEN => Http::response($this->orden($pago, [
                'status' => 'processed', 'status_detail' => 'accredited', 'total_paid_amount' => $pago->monto,
            ])),
        ]);

        $this->post($ruta)->assertRedirect(self::CHECKOUT);
        $this->post($ruta)->assertRedirect(self::CHECKOUT);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && $r->hasHeader('X-Idempotency-Key', $pago->mp_referencia)
            && $r['total_amount'] === $pago->monto
            && $r['config']['online']['success_url'] === 'https://hotel.test'.$ruta);

        $this->get($ruta)->assertOk()->assertSee('Pago aprobado');
        $this->get($ruta)->assertOk()->assertSee('Pago aprobado');
        Http::assertSentCount(2);
        $this->assertSame('confirmada', $pago->reserva->fresh()->estado);
        $this->assertSame('aprobado', $pago->fresh()->estado);
        $this->assertSame(1, $pago->reserva->pagos()->count());
    }

    public function test_un_adelanto_confirmado_por_webhook_conserva_el_saldo_de_la_reserva(): void
    {
        $pago = $this->reservar('fraccionado');
        $this->assertSame('adelanto', $pago->tipo);

        Http::fake([
            self::API => Http::response($this->orden($pago), 201),
            self::API.'/'.self::ORDEN => Http::response($this->orden($pago, [
                'status' => 'processed', 'status_detail' => 'accredited', 'total_paid_amount' => $pago->monto,
            ])),
        ]);
        $this->post($this->ruta($pago))->assertRedirect(self::CHECKOUT);

        $webhook = '/pagos/mercado-pago/webhook?data_id='.self::ORDEN;
        $this->postJson($webhook)->assertUnauthorized();
        $ts = (string) now()->timestamp;
        $requestId = 'solicitud-de-prueba';
        $manifest = 'id:'.strtolower(self::ORDEN).";request-id:$requestId;ts:$ts;";
        $firma = hash_hmac('sha256', $manifest, 'firma-ficticia');

        $this->postJson($webhook, [], ['x-signature' => "ts=$ts,v1=$firma", 'x-request-id' => $requestId])
            ->assertOk()->assertJson(['ok' => true]);

        $reserva = DB::table('vista_reserva')->where('id', $pago->reserva_id)->first();
        $this->assertSame('confirmada', $reserva->estado);
        $this->assertEquals($pago->monto, $reserva->monto_pagado);
        $this->assertGreaterThan(0, $reserva->saldo_pendiente);
        $this->assertEquals($reserva->monto_total, $reserva->monto_pagado + $reserva->saldo_pendiente);
    }

    public function test_mantiene_pendiente_y_luego_libera_la_reserva_si_mercado_pago_rechaza(): void
    {
        $pago = $this->reservar();
        $ruta = $this->ruta($pago);
        Http::fake([
            self::API => Http::response($this->orden($pago), 201),
            self::API.'/'.self::ORDEN => Http::sequence()
                ->push($this->orden($pago, ['status' => 'processing']))
                ->push($this->orden($pago, ['status' => 'failed'])),
        ]);

        $this->post($ruta)->assertRedirect(self::CHECKOUT);
        $this->get($ruta)->assertOk()->assertSee('El pago está pendiente');
        $this->assertSame('pendiente', $pago->reserva->fresh()->estado);
        $this->get($ruta)->assertOk()->assertSee('El pago no se completó');
        $this->assertSame('cancelada', $pago->reserva->fresh()->estado);
        $this->assertSame('rechazado', $pago->fresh()->estado);
        $this->assertNull($pago->fresh()->fecha_pago);
    }

    public function test_no_confirma_un_pago_con_importe_diferente_y_conserva_la_reserva(): void
    {
        $pago = $this->reservar();
        $ruta = $this->ruta($pago);
        Http::fake([
            self::API => Http::response($this->orden($pago), 201),
            self::API.'/'.self::ORDEN => Http::response($this->orden($pago, [
                'status' => 'processed', 'status_detail' => 'accredited', 'total_paid_amount' => '0.01',
            ])),
        ]);

        $this->post($ruta)->assertRedirect(self::CHECKOUT);
        $this->get($ruta)->assertOk()->assertSee('No pudimos verificar el estado');
        $this->assertSame('pendiente', $pago->reserva->fresh()->estado);
        $this->assertSame('pendiente', $pago->fresh()->estado);
    }

    public function test_recupera_un_error_al_iniciar_y_reutiliza_la_clave_de_idempotencia(): void
    {
        $pago = $this->reservar();
        $ruta = $this->ruta($pago);
        Http::fake([
            self::API => Http::sequence()
                ->push(['message' => 'Servicio no disponible'], 503)
                ->push($this->orden($pago), 201),
        ]);

        $this->post($ruta)->assertRedirect()->assertSessionHas('error_pago');
        $this->assertSame('pendiente', $pago->fresh()->estado);
        $this->post($ruta)->assertRedirect(self::CHECKOUT);
        $this->assertSame(self::ORDEN, $pago->fresh()->mp_orden);
        foreach (Http::recorded() as [$peticion]) {
            $this->assertTrue($peticion->hasHeader('X-Idempotency-Key', $pago->mp_referencia));
        }
    }

    public function test_libera_una_reserva_abandonada_sin_orden(): void
    {
        $pago = $this->reservar();
        $pago->forceFill(['created_at' => now()->subMinutes(31)])->save();

        $this->artisan('hotel:conciliar-pagos')->assertSuccessful();
        $this->assertSame('cancelada', $pago->reserva->fresh()->estado);
        $this->assertSame('rechazado', $pago->fresh()->estado);
        Http::assertNothingSent();
    }
}
