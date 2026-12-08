<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class ConsultaDni
{
    public function consultar(string $dni): string
    {
        $token = config('services.factiliza.token');
        abort_if(blank($token), 503, 'La consulta de DNI todavía no está configurada.');

        try {
            $respuesta = Http::acceptJson()
                ->withToken($token)
                ->withoutRedirecting()
                ->connectTimeout(3)
                ->timeout(6)
                ->get('https://api.factiliza.com/v1/dni/info/'.$dni);
        } catch (ConnectionException) {
            abort(503, 'El servicio de consulta de DNI no está disponible.');
        }

        abort_if($respuesta->notFound(), 404, 'El servicio no encontró el DNI.');
        abort_if(in_array($respuesta->status(), [402, 429], true), 429, 'El servicio alcanzó su límite de consultas.');

        $nombre = $respuesta->json('data.nombre_completo');
        abort_unless(
            $respuesta->ok()
                && $respuesta->json('success') === true
                && $respuesta->json('data.numero') === $dni
                && is_string($nombre)
                && trim($nombre) !== '',
            503,
            'El servicio de consulta de DNI no está disponible.'
        );

        return trim($nombre);
    }
}
