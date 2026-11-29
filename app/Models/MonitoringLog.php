<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $type
 * @property string $action
 * @property string $message
 * @property string|null $affected_table
 * @property int|null $affected_record_id
 * @property int|null $user_id
 * @property string|null $ip
 * @property int|null $http_status
 * @property array<string, mixed>|null $context
 * @property Carbon $occurred_at
 */
class MonitoringLog extends Model
{
    protected $table = 'monitoring_logs';

    public $timestamps = false;

    protected $fillable = [
        'type',
        'action',
        'message',
        'affected_table',
        'affected_record_id',
        'user_id',
        'ip',
        'http_status',
        'context',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Usuario, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'user_id', 'id_usuario');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeOfType(Builder $query, ?string $type): Builder
    {
        return $type ? $query->where('type', $type) : $query;
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->whereLike('message', "%{$term}%")
                ->orWhereLike('ip', "%{$term}%")
                ->orWhereHas('user', fn (Builder $u) => $u->whereLike('nombre', "%{$term}%"));
        });
    }
}
