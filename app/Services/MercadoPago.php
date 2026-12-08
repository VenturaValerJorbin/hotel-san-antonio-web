<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class MercadoPago
{
    private const API = 'https://api.mercadopago.com/v1/orders';

    public const CHECKOUT_ORIGINS = [
        'https://www.mercadopago.com.pe',
        'https://www.mercadopago.com',
        'https://sandbox.mercadopago.com',
    ];

    public static function habilitado(): bool
    {
        return (bool) config('services.mercado_pago.pruebas');
    }

    public function disponible(): bool
    {
        return self::habilitado() && trim((string) config('services.mercado_pago.access_token')) !== '';
    }

    public function crearOrden(string $referencia, string $monto, string $retorno): array
    {
        $orden = $this->cliente()->withHeader('X-Idempotency-Key', $referencia)->post(self::API, [
            'type' => 'online',
            'processing_mode' => 'manual',
            'capture_mode' => 'automatic',
            'expiration_time' => 'PT30M',
            'external_reference' => $referencia,
            'total_amount' => $monto,
            'items' => [['title' => 'Reserva Hotel San Antonio', 'quantity' => 1, 'unit_price' => $monto]],
            'config' => [
                'online' => [
                    'success_url' => $retorno,
                    'failure_url' => $retorno,
                    'pending_url' => $retorno,
                    'auto_return' => 'all',
                    'retries' => ['allowed' => false],
                ],
                'payment_method' => ['max_installments' => 1],
            ],
        ])->throw()->json();

        if (!is_array($orden) || !self::esOrdenDePrueba($orden['id'] ?? null)
            || ($orden['external_reference'] ?? null) !== $referencia
            || !$this->esCheckoutMercadoPago($orden['checkout_url'] ?? null)) {
            throw new RuntimeException('Mercado Pago no devolvió un checkout de prueba válido.');
        }

        return $orden;
    }

    public function consultarOrden(string $id): array
    {
        if (!self::esOrdenDePrueba($id)) {
            throw new RuntimeException('El identificador de la orden de prueba es inválido.');
        }

        $orden = $this->cliente()->get(self::API.'/'.$id)->throw()->json();
        if (!is_array($orden) || ($orden['id'] ?? null) !== $id) {
            throw new RuntimeException('Mercado Pago devolvió una orden distinta de la solicitada.');
        }

        return $orden;
    }

    public function firmaValida(string $orden, string $firma, string $solicitud): bool
    {
        $secreto = (string) config('services.mercado_pago.webhook_secret');
        if ($secreto === '' || $solicitud === '' || !self::esOrdenDePrueba($orden)) {
            return false;
        }

        $partes = [];
        foreach (explode(',', $firma) as $componente) {
            [$clave, $valor] = array_pad(explode('=', trim($componente), 2), 2, '');
            $partes[$clave] = $valor;
        }

        $ts = $partes['ts'] ?? '';
        $hash = $partes['v1'] ?? '';
        if (!ctype_digit($ts) || !preg_match('/\A[a-f0-9]{64}\z/', $hash)) {
            return false;
        }

        $manifest = 'id:'.strtolower($orden).";request-id:$solicitud;ts:$ts;";

        return hash_equals(hash_hmac('sha256', $manifest, $secreto), $hash);
    }

    public static function esOrdenDePrueba(mixed $id): bool
    {
        return is_string($id) && preg_match('/\AORDTST[A-Z0-9]{10,74}\z/', $id) === 1;
    }

    private function esCheckoutMercadoPago(mixed $url): bool
    {
        if (!is_string($url)) {
            return false;
        }

        $partes = parse_url($url);

        return ($partes['scheme'] ?? '') === 'https'
            && in_array('https://'.strtolower($partes['host'] ?? ''), self::CHECKOUT_ORIGINS, true)
            && !isset($partes['user']) && !isset($partes['pass'])
            && !isset($partes['port']);
    }

    private function cliente(): \Illuminate\Http\Client\PendingRequest
    {
        if (!$this->disponible()) {
            throw new RuntimeException('Configura las credenciales de prueba de Mercado Pago.');
        }

        return Http::withToken((string) config('services.mercado_pago.access_token'))
            ->acceptJson()->asJson()->connectTimeout(3)->timeout(8)
            ->withoutRedirecting();
    }
}
