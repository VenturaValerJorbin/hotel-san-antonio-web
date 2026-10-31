<?php
namespace App\Services;
class DescuentoReserva
{
    public function calcular(float $total, int $puntos, array $recompensas, array $idsElegidos, int $noches): float
    {
        $mejorComida = 0.0;    // "producto" y "plan_pension": el mayor ya incluye al menor (la
        $mejorPorcentaje = 0.0; // pension completa ya trae el desayuno), nunca se suman los dos.
        foreach ($recompensas as $r) {
            $id = (int) $r["id"];
            // El pago fraccionado se elige por su propio campo (modalidad_pago), no aqui.
            if (!in_array($id, $idsElegidos, true) || $r["tipo"] === "pago_fraccionado" || (int) $r["consume_puntos"] === 1) {
                continue;
            }
            if ($puntos < (int) $r["puntos_requeridos"]) {
                continue;   // no se confia en lo marcado desde el formulario: se revisa el saldo real
            }
            // Beneficios con noches minimas (ej. "pension completa" pide 2+): una estadia mas
            // corta no alcanza a justificar un dia entero de comida gratis.
            if ($r["noches_minimas"] !== null && $noches < (int) $r["noches_minimas"]) {
                continue;
            }
            if ($r["tipo"] === "descuento") {
                $mejorPorcentaje = max($mejorPorcentaje, (float) $r["valor"]);
            } elseif (in_array($r["tipo"], ["producto", "plan_pension"], true) && $r["valor"] !== null) {
                $mejorComida = max($mejorComida, (float) $r["valor"]);
            }
        }
        $descuento = round($mejorComida + $total * $mejorPorcentaje / 100, 2);
        return min($descuento, $total);
    }
}
