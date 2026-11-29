<?php

namespace App\Models;

use App\Observers\MonitoringLogObserver;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property CarbonInterface $date */
#[ObservedBy([MonitoringLogObserver::class])]
class TutoringSession extends Model
{
    protected $fillable = ['tutoring_id', 'recorded_by', 'date', 'topics_covered'];

    protected function casts(): array
    {
        return ['date' => 'date', 'topics_covered' => 'boolean'];
    }

    /** Número de la sesión dentro de su tutoría, en orden de fecha (la primera es la 1). */
    public function number(): int
    {
        return self::query()->where('tutoring_id', $this->tutoring_id)
            ->where(fn ($query) => $query->whereDate('date', '<', $this->date)
                ->orWhere(fn ($same) => $same->whereDate('date', $this->date)->where('id', '<=', $this->getKey())))
            ->count();
    }

    /**
     * Temas de la sesión. Si no quedaron vinculados al tomar la lista, los que el
     * docente registró ese día en la tutoría (el tema o alguna de sus actividades).
     *
     * @return Collection<int, Tema>
     */
    public function topicsOfTheDay(): Collection
    {
        $linked = $this->relationLoaded('topics') ? $this->topics : $this->topics()->get();
        if ($linked->isNotEmpty()) {
            return $linked;
        }
        $date = $this->date->toDateString();

        return Tema::query()->where('fk_asig_tutoria', $this->tutoring_id)->where('estado', true)
            ->where(fn ($query) => $query->whereDate('created_at', $date)->orWhereDate('updated_at', $date)
                ->orWhereHas('actividades', fn ($activity) => $activity->whereDate('created_at', $date)))
            ->orderBy('id_tema')->get();
    }

    /** @return BelongsTo<AsignaturaTutoria, $this> */
    public function tutoring(): BelongsTo
    {
        return $this->belongsTo(AsignaturaTutoria::class, 'tutoring_id');
    }

    /** @return BelongsToMany<Tema, $this> */
    public function topics(): BelongsToMany
    {
        return $this->belongsToMany(Tema::class, 'tutoring_session_topic', 'session_id', 'topic_id');
    }

    /** @return HasMany<Asistencia, $this> */
    public function attendance(): HasMany
    {
        return $this->hasMany(Asistencia::class, 'session_id');
    }
}
