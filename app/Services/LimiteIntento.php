<?php

namespace App\Services;

use Illuminate\Cache\RateLimiter;

// Limite de intentos por IP para formularios/consultas publicas sensibles: evita que alguien
// con un script pruebe miles de documentos (fuerza bruta) o mande spam de mensajes/consultas.
class LimiteIntento
{
    public function __construct(private RateLimiter $limiter) {}
    // Lanza DomainException si esta IP ya se paso del limite para esta accion; si no, registra
    // este intento y deja pasar. $ventanaSegundos: ventana de tiempo hacia atras a contar.
    public function verificar(string $accion, int $maximo, int $ventanaSegundos, string $ip): void
    {
        $key = $accion . ':' . $ip;
        if ($this->limiter->tooManyAttempts($key, $maximo)) {
            throw new \DomainException("Demasiados intentos seguidos. Espera un momento y vuelve a intentar.");
        }
        $this->limiter->hit($key, $ventanaSegundos);
    }
}
