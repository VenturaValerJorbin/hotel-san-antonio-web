<?php
namespace Tests\Unit;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;
use App\Repositories\{Habitacion, Reserva, TipoHabitacion, Parametro, Huesped, Recompensa, MovimientoPuntos};
class ServiciosTest extends TestCase
{
    use MockeryPHPUnitIntegration;
    public function test_duplicate_room_number_never_reaches_persistence(): void
    {
        $repo=Mockery::mock(Habitacion::class);
        $repo->shouldReceive('existeNumero')->once()->with('101',0)->andReturn(true);
        $repo->shouldNotReceive('insertar'); $repo->shouldNotReceive('actualizar');
        $service=new \App\Services\Habitacion($repo,Mockery::mock(Reserva::class),Mockery::mock(TipoHabitacion::class));
        $this->expectException(\DomainException::class);
        $service->guardar(0,['numero'=>'101']);
    }
    public function test_missing_guest_has_no_points_and_does_not_query_rewards(): void
    {
        $guest=Mockery::mock(Huesped::class);
        $guest->shouldReceive('buscarPorDocumento')->once()->with('DNI','76543210')->andReturn(null);
        $points=Mockery::mock(MovimientoPuntos::class);$points->shouldNotReceive('saldo');
        $rewards=Mockery::mock(Recompensa::class);$rewards->shouldNotReceive('listarActivas');
        $service=new \App\Services\Puntos($guest,$points,Mockery::mock(Parametro::class),$rewards);
        $this->assertSame(['encontrado'=>false,'puntos'=>0,'beneficios'=>[]],$service->saldoPorDocumento('DNI','76543210'));
    }
    public function test_points_round_down_and_invalid_zero_conversion_never_divides_by_zero(): void
    {
        $param=Mockery::mock(Parametro::class);
        $param->shouldReceive('valor')->with('soles_por_punto')->andReturn('10','0');
        $service=new \App\Services\Puntos(Mockery::mock(Huesped::class),Mockery::mock(MovimientoPuntos::class),$param,Mockery::mock(Recompensa::class));
        $this->assertSame(9,$service->puntosPorMonto(99.99));
        $this->assertSame(5,$service->puntosPorMonto(5));
    }
    public function test_rate_limit_is_isolated_by_action_and_ip(): void
    {
        $limiter=Mockery::mock(\Illuminate\Cache\RateLimiter::class);
        $limiter->shouldReceive('tooManyAttempts')->with('comprobante:127.0.0.1',10)->once()->andReturn(true);
        $limiter->shouldNotReceive('hit');
        $this->expectException(\DomainException::class);
        (new \App\Services\LimiteIntento($limiter))->verificar('comprobante',10,60,'127.0.0.1');
    }
}
