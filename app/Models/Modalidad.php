<?php

// ============================================================
// app/Models/Modalidad.php
// ============================================================

namespace App\Models;

use App\Observers\MonitoringLogObserver;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id_modalidad
 * @property string $nombre
 * @property bool $estado
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[ObservedBy([MonitoringLogObserver::class])]
class Modalidad extends Model
{
    protected $table = 'modalidad';

    protected $primaryKey = 'id_modalidad';

    protected $fillable = ['nombre', 'estado'];

    protected function casts(): array
    {
        return ['estado' => 'boolean'];
    }

    /**
     * @return HasMany<AsignaturaTutoria, $this>
     */
    public function asignaturasTutoria(): HasMany
    {
        return $this->hasMany(AsignaturaTutoria::class, 'fk_modalidad');
    }

    /**
     * @return HasMany<Carrera, $this>
     */
    public function carreras(): HasMany
    {
        return $this->hasMany(Carrera::class, 'fk_modalidad');
    }
}
