<?php

namespace App\Policies;

use App\Models\Usuario;

class MonitoringLogPolicy
{
    public function viewAny(Usuario $user): bool
    {
        return $user->hasRole('administrador') && $user->estado;
    }
}
