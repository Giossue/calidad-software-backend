<?php

// ============================================================
// app/Models/Horario.php
// ============================================================

namespace App\Models;

use App\Observers\MonitoringLogObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property string|null $room */
#[ObservedBy([MonitoringLogObserver::class])]
class Horario extends Model
{
    protected $table = 'horario';

    protected $primaryKey = 'id_horario';

    protected $fillable = [
        'fk_asig_tutoria', 'dia_semana',
        'hora_inicio', 'hora_fin', 'room', 'estado',
    ];

    protected function casts(): array
    {
        return ['estado' => 'boolean'];
    }

    /**
     * @return BelongsTo<AsignaturaTutoria, $this>
     */
    public function asignaturaTutoria(): BelongsTo
    {
        return $this->belongsTo(AsignaturaTutoria::class, 'fk_asig_tutoria');
    }
}
