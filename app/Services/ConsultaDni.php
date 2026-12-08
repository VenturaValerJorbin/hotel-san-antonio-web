<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class ConsultaDni
{
    public function consultar(string $dni): string
    {
        $clave = config('services.verificape.api_key');
        abort_if(blank($clave), 503, 'La consulta de DNI todavía no está configurada.');

        try {
            $respuesta = Http::acceptJson()
                ->withToken($clave)
                ->withoutRedirecting()
                ->connectTimeout(3)
                ->timeout(6)
                ->get('https://api.verificape.com/v2/dni/simple/'.$dni);
        } catch (ConnectionException) {
            abort(503, 'El servicio de consulta de DNI no está disponible.');
        }

        abort_if($respuesta->notFound(), 404, 'El servicio no encontró el DNI.');
        abort_if(in_array($respuesta->status(), [402, 429], true), 429, 'El servicio alcanzó su límite de consultas.');

        $nombre = $respuesta->json('data.fullName');
        abort_unless(
            $respuesta->ok()
                && $respuesta->json('success') === true
                && $respuesta->json('data.dni') === $dni
                && is_string($nombre)
                && trim($nombre) !== '',
            503,
            'El servicio de consulta de DNI no está disponible.'
        );

        return trim($nombre);
    }
}
