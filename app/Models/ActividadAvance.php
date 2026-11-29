<?php

// ============================================================
// app/Models/ActividadAvance.php
// ============================================================

namespace App\Models;

use App\Observers\DegreeActivityObserver;
use App\Observers\MonitoringLogObserver;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property CarbonInterface|null $fecha_registro
 * @property-read FichaSeguimiento|null $ficha
 * @property-read Usuario|null $docente
 */
#[ObservedBy([DegreeActivityObserver::class, MonitoringLogObserver::class])]
class ActividadAvance extends Model
{
    protected $table = 'actividad_avance';

    protected $primaryKey = 'id_actividad_av';

    protected $fillable = [
        'fk_ficha', 'fk_docente',
        'descripcion', 'completada', 'fecha_registro',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'completada' => 'boolean',
            'fecha_registro' => 'date',
        ];
    }

    /**
     * @return BelongsTo<FichaSeguimiento, $this>
     */
    public function ficha(): BelongsTo
    {
        return $this->belongsTo(FichaSeguimiento::class, 'fk_ficha');
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function docente(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'fk_docente');
    }
}
