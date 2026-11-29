<?php

// ============================================================
// app/Models/ObservacionTitulacion.php
// ============================================================

namespace App\Models;

use App\Observers\DegreeTopicObservationObserver;
use App\Observers\MonitoringLogObserver;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id_obs_tit
 * @property int $fk_tema_tit
 * @property int $fk_coord_tit
 * @property string $descripcion
 * @property CarbonInterface|null $fecha_registro
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read TemaTitulacion|null $temaTitulacion
 * @property-read Usuario|null $coordinador
 */
#[ObservedBy([DegreeTopicObservationObserver::class, MonitoringLogObserver::class])]
class ObservacionTitulacion extends Model
{
    protected $table = 'observacion_titulacion';

    protected $primaryKey = 'id_obs_tit';

    protected $fillable = [
        'fk_tema_tit', 'fk_coord_tit',
        'descripcion', 'fecha_registro',
    ];

    protected function casts(): array
    {
        return ['fecha_registro' => 'date'];
    }

    /**
     * @return BelongsTo<TemaTitulacion, $this>
     */
    public function temaTitulacion(): BelongsTo
    {
        return $this->belongsTo(TemaTitulacion::class, 'fk_tema_tit');
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function coordinador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'fk_coord_tit');
    }
}
