<?php

namespace App\Observers;

use App\Models\MonitoringLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Atado con #[ObservedBy([MonitoringLogObserver::class])] en cada modelo de
 * negocio listado en config('monitoring.models') (esa config solo provee la
 * etiqueta humana y el campo de nombre para el mensaje; la lista real de
 * modelos observados es la de los atributos, no la de la config). Solo
 * registra escrituras que ocurren dentro de un request HTTP autenticado (ver
 * el guard en registrar()) — filtra automáticamente toda la escritura
 * generada por seeders, comandos programados y jobs de cola, sin necesidad
 * de excluir esos modelos a mano.
 */
class MonitoringLogObserver
{
    public function created(Model $model): void
    {
        $this->registrar(
            $model,
            'created',
            'info',
            201,
            ['data' => $this->filtrar($model->getAttributes())],
        );
    }

    public function updated(Model $model): void
    {
        $cambios = $model->getChanges();
        // `updated_at` cambia en casi cualquier save(); si es lo único que
        // cambió, no hay nada real que registrar.
        unset($cambios['updated_at']);

        if ($cambios === []) {
            return;
        }

        $antes = array_intersect_key($model->getOriginal(), $cambios);

        $this->registrar($model, 'updated', 'info', 200, [
            'before' => $this->filtrar($antes),
            'after' => $this->filtrar($cambios),
        ]);
    }

    public function deleted(Model $model): void
    {
        $this->registrar(
            $model,
            'deleted',
            'warning',
            200,
            ['data' => $this->filtrar($model->getOriginal())],
        );
    }

    /** @param  array<string, mixed>  $contexto */
    private function registrar(Model $model, string $accion, string $tipo, int $status, array $contexto): void
    {
        // `app()->runningInConsole()` no sirve para distinguir "comando de
        // consola" de "request HTTP simulado en un test": ambos corren en el
        // mismo proceso CLI, así que devuelve true en los dos casos. La
        // señal que sí distingue de forma confiable (en prod, en dev y en
        // tests) es si la petición actual tiene una Route HTTP resuelta —
        // eso solo pasa dentro del ciclo de vida real de un request, nunca
        // en un comando artisan, un seeder o un job de cola procesado aparte.
        if (! Auth::check() || request()->route() === null) {
            return;
        }

        $config = config('monitoring.models.'.$model::class);

        if (! $config) {
            return;
        }

        MonitoringLog::create([
            'type' => $tipo,
            'affected_table' => $model->getTable(),
            'affected_record_id' => $model->getKey(),
            'action' => $accion,
            'message' => $this->mensaje($model, $config, $accion),
            'user_id' => Auth::id(),
            'ip' => request()->ip(),
            'http_status' => $status,
            'context' => $contexto,
            'occurred_at' => now(),
        ]);
    }

    /** @param  array{label: string, name_field: string|null}  $config */
    private function mensaje(Model $model, array $config, string $accion): string
    {
        $campo = $config['name_field'];
        $valor = $campo ? $model->getAttribute($campo) : null;
        $identificador = $valor ? "«{$valor}»" : '#'.$model->getKey();
        $accionLabel = match ($accion) {
            'created' => 'creado',
            'updated' => 'editado',
            'deleted' => 'eliminado',
            default => $accion,
        };

        return "{$config['label']} {$identificador} {$accionLabel}";
    }

    /**
     * Nunca persiste contraseñas/tokens en el contexto, sin importar el modelo.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function filtrar(array $datos): array
    {
        return collect($datos)
            ->except(config('monitoring.sensitive_fields'))
            ->all();
    }
}
