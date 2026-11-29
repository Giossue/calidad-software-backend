<?php

// ============================================================
// app/Models/PlanAccion.php
// ============================================================

namespace App\Models;

use App\Observers\MonitoringLogObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy([MonitoringLogObserver::class])]
class PlanAccion extends Model
{
    protected $table = 'plan_accion';

    protected $primaryKey = 'id_plan';

    protected $fillable = ['fk_metrica', 'descripcion', 'estado'];

    protected function casts(): array
    {
        return ['estado' => 'boolean'];
    }

    /**
     * @return BelongsTo<MetricaConocimiento, $this>
     */
    public function metrica(): BelongsTo
    {
        return $this->belongsTo(MetricaConocimiento::class, 'fk_metrica');
    }
}
