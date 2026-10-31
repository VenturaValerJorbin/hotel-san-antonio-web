<?php

namespace App\Services;

use App\Repositories\Producto as ProductoDAO;

// BO de la carta: agrupa los productos por categoria para mostrarlos en la pagina publica.
class Restaurante
{
    public function __construct(
        private ProductoDAO $productoRepo
    ) {}

    // Devuelve ["Menu del dia" => [productos...], "Platos a la carta" => [...], ...]
    public function carta(): array
    {
        $carta = [];
        foreach ($this->productoRepo->listarCarta() as $producto) {
            $carta[$producto["categoria"]][] = $producto;
        }
        return $carta;
    }
}
