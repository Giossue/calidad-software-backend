<?php

namespace App\Actions\Auth;

use App\Http\Resources\Api\V1\UserResource;
use App\Models\MonitoringLog;
use App\Models\Usuario;
use App\Support\AuthNetworkContext;
use Illuminate\Support\Carbon;

class IssueUserToken
{
    /** @return array{access_token: string, token_type: string, expires_at: string|null, user: UserResource} */
    public function handle(Usuario $user, string $deviceName): array
    {
        $user->tokens()->where('name', $deviceName)->delete();

        $expiration = config('sanctum.expiration');
        $expiresAt = is_int($expiration) && $expiration > 0
            ? Carbon::now()->addMinutes($expiration)
            : null;
        $token = $user->createToken($deviceName, ['*'], $expiresAt);

        // Este es el punto real de "login exitoso": cubre tanto el login directo
        // como el login tras superar el desafío 2FA, porque ambos caminos emiten
        // el token acá. No hay evento Illuminate\Auth\Events\Login que escuchar,
        // porque este backend nunca llama a Auth::login(); se registra a mano.
        MonitoringLog::create([
            'type' => 'info',
            'action' => 'login',
            'message' => 'Inicio de sesión exitoso',
            'user_id' => $user->getKey(),
            'ip' => request()->ip(),
            'http_status' => 200,
            'context' => ['device_name' => $deviceName, ...AuthNetworkContext::build(request(), $user->correo)],
            'occurred_at' => now(),
        ]);

        return [
            'access_token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt?->toISOString(),
            'user' => UserResource::make($user),
        ];
    }
}
