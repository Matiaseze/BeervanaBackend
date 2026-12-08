<?php

namespace App\Services;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleIdToken
{
    private const URL_CLAVES = 'https://www.googleapis.com/oauth2/v3/certs';

    private const EMISORES = ['accounts.google.com', 'https://accounts.google.com'];

    private const CACHE_CLAVES = 'google:jwks';

    private const CACHE_MINUTOS = 60;

    public function configurado(): bool
    {
        return (bool) config('services.google.client_id');
    }

    /**
     * @return array{sub:string,email:string,email_verificado:bool,nombre:string,foto:?string}
     */
    public function verificar(string $idToken): array
    {
        $clientId = config('services.google.client_id');

        if (! $clientId) {
            throw new RuntimeException('Google no está configurado: falta GOOGLE_CLIENT_ID.');
        }

        $datos = (array) JWT::decode($idToken, JWK::parseKeySet($this->claves()));

        if (! in_array($datos['iss'] ?? '', self::EMISORES, true)) {
            throw new RuntimeException('El token no lo emitió Google.');
        }

        if (($datos['aud'] ?? '') !== $clientId) {
            throw new RuntimeException('El token fue emitido para otra aplicación.');
        }

        if (empty($datos['sub']) || empty($datos['email'])) {
            throw new RuntimeException('El token no trae identificador ni email.');
        }

        return [
            'sub' => (string) $datos['sub'],
            'email' => (string) $datos['email'],
            'email_verificado' => filter_var($datos['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'nombre' => trim((string) ($datos['name'] ?? '')) ?: (string) $datos['email'],
            'foto' => $datos['picture'] ?? null,
        ];
    }

    private function claves(): array
    {
        return Cache::remember(self::CACHE_CLAVES, now()->addMinutes(self::CACHE_MINUTOS), function () {
            $respuesta = Http::timeout(10)->get(self::URL_CLAVES);

            if ($respuesta->failed()) {
                throw new RuntimeException('No se pudieron obtener las claves públicas de Google.');
            }

            return $respuesta->json();
        });
    }
}
