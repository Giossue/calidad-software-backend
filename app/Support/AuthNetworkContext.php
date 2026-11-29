<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Contexto de red compartido por los 3 eventos de autenticación de Monitoreo
 * (login, login_failed, logout). `ip` ya queda en su propia columna; esto
 * complementa el detalle de qué vio exactamente la petición: si el backend
 * corre detrás de un proxy/balanceador, `ip_proxy` (la cabecera
 * `X-Forwarded-For` tal cual llegó) y `ips` (la cadena completa que Laravel
 * reconstruye) permiten distinguir una IP de confianza de una falsificable.
 */
final class AuthNetworkContext
{
    /** @return array<string, mixed> */
    public static function build(Request $request, ?string $username): array
    {
        return [
            'ip_proxy' => $request->header('X-Forwarded-For'),
            'ips' => $request->ips(),
            'username' => $username,
        ];
    }
}
