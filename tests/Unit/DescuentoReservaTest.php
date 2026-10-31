<?php
namespace Tests\Unit;
use App\Services\DescuentoReserva;
use PHPUnit\Framework\TestCase;
class DescuentoReservaTest extends TestCase
{
    private function beneficio(int $id, string $tipo, float $valor, array $extra=[]): array
    {
        return array_replace(['id'=>$id,'tipo'=>$tipo,'valor'=>$valor,'puntos_requeridos'=>100,
            'consume_puntos'=>0,'noches_minimas'=>null], $extra);
    }
    public function test_food_and_percentage_benefits_do_not_stack_within_their_group(): void
    {
        $catalogo=[$this->beneficio(1,'producto',10),$this->beneficio(2,'plan_pension',40),
            $this->beneficio(3,'descuento',10),$this->beneficio(4,'descuento',20)];
        $this->assertSame(80.0,(new DescuentoReserva)->calcular(200,500,$catalogo,[1,2,3,4],2));
    }
    public function test_unearned_unselected_consumable_and_short_stay_benefits_are_rejected(): void
    {
        $catalogo=[$this->beneficio(1,'producto',30,['puntos_requeridos'=>600]),
            $this->beneficio(2,'plan_pension',40,['noches_minimas'=>2]),
            $this->beneficio(3,'descuento',20,['consume_puntos'=>1]),
            $this->beneficio(4,'pago_fraccionado',50), $this->beneficio(5,'descuento',10)];
        $this->assertSame(0.0,(new DescuentoReserva)->calcular(200,500,$catalogo,[1,2,3,4],1));
    }
    public function test_discount_cannot_exceed_total_and_rounds_to_cents(): void
    {
        $regla=new DescuentoReserva;
        $this->assertSame(20.0,$regla->calcular(20,100,[$this->beneficio(1,'producto',40)],[1],1));
        $this->assertSame(3.33,$regla->calcular(33.33,100,[$this->beneficio(1,'descuento',10)],[1],1));
    }
}
