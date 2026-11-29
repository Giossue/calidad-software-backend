<?php

// ============================================================
// app/Models/Paralelo.php
// ============================================================

namespace App\Models;

use App\Observers\MonitoringLogObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy([MonitoringLogObserver::class])]
class Paralelo extends Model
{
    protected $table = 'paralelo';

    protected $primaryKey = 'id_paralelo';

    protected $fillable = ['nombre', 'estado'];

    protected function casts(): array
    {
        return ['estado' => 'boolean'];
    }

    /**
     * @return BelongsToMany<Usuario, $this>
     */
    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(
            Usuario::class,
            'usuario_paralelo',
            'fk_paralelo',
            'fk_usuario'
        )->withPivot('fecha_asignacion', 'estado')->withTimestamps();
    }

    /**
     * @return HasMany<Ciclo, $this>
     */
    public function ciclos(): HasMany
    {
        return $this->hasMany(Ciclo::class, 'fk_paralelo');
    }

    /**
     * @return BelongsToMany<PeriodoAcademico, $this>
     */
    public function periodos(): BelongsToMany
    {
        return $this->belongsToMany(
            PeriodoAcademico::class,
            'periodo_paralelo',
            'fk_paralelo',
            'fk_periodo'
        )->withPivot('estado')->withTimestamps();
    }
}
