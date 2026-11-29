<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\MonitoringLogResource;
use App\Models\MonitoringLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Bitácora de Monitoreo (RF-04): quién crea, edita o elimina qué cosa en el
 * sistema, más eventos de autenticación. Solo lectura, solo administrador.
 */
class MonitoringController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', MonitoringLog::class);

        $type = $request->string('type')->toString();
        $search = trim((string) $request->string('search'));

        $logs = MonitoringLog::query()
            ->with('user:id_usuario,nombre')
            ->ofType($type ?: null)
            ->search($search ?: null)
            ->orderByDesc('occurred_at')
            ->paginate($request->integer('per_page', 15));

        return MonitoringLogResource::collection($logs);
    }

    public function show(MonitoringLog $monitoringLog): MonitoringLogResource
    {
        Gate::authorize('viewAny', MonitoringLog::class);

        return MonitoringLogResource::make($monitoringLog->load('user:id_usuario,nombre'));
    }
}
