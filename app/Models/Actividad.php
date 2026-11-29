<?php

// ============================================================
// app/Models/Actividad.php
// ============================================================

namespace App\Models;

use App\Observers\MonitoringLogObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property-read Tema|null $tema */
#[ObservedBy([MonitoringLogObserver::class])]
class Actividad extends Model
{
    protected $table = 'actividad';

    protected $primaryKey = 'id_actividad';

    protected $fillable = ['fk_tema', 'nombre', 'duracion', 'estado'];

    protected function casts(): array
    {
        return ['estado' => 'boolean'];
    }

    /**
     * @return BelongsTo<Tema, $this>
     */
    public function tema(): BelongsTo
    {
        return $this->belongsTo(Tema::class, 'fk_tema');
    }

    /**
     * @return HasMany<Metodologia, $this>
     */
    public function metodologias(): HasMany
    {
        return $this->hasMany(Metodologia::class, 'fk_actividad');
    }
}
