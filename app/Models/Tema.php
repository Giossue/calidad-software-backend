<?php

// ============================================================
// app/Models/Tema.php
// ============================================================

namespace App\Models;

use App\Models\Concerns\StoresUppercase;
use App\Observers\MonitoringLogObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy([MonitoringLogObserver::class])]
class Tema extends Model
{
    use StoresUppercase;

    /** @var list<string> */
    protected array $uppercase = ['nombre'];

    protected $table = 'tema';

    protected $primaryKey = 'id_tema';

    protected $fillable = [
        'fk_asig_tutoria', 'nombre',
        'descripcion', 'visto', 'estado',
    ];

    protected function casts(): array
    {
        return ['visto' => 'boolean', 'estado' => 'boolean'];
    }

    /**
     * @return BelongsTo<AsignaturaTutoria, $this>
     */
    public function asignaturaTutoria(): BelongsTo
    {
        return $this->belongsTo(AsignaturaTutoria::class, 'fk_asig_tutoria');
    }

    /**
     * @return HasMany<Actividad, $this>
     */
    public function actividades(): HasMany
    {
        return $this->hasMany(Actividad::class, 'fk_tema');
    }

    /** @return HasMany<TopicFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(TopicFile::class, 'topic_id', 'id_tema')->orderBy('id');
    }

    /** @return BelongsToMany<TutoringSession, $this> */
    public function sessions(): BelongsToMany
    {
        return $this->belongsToMany(TutoringSession::class, 'tutoring_session_topic', 'topic_id', 'session_id');
    }
}
