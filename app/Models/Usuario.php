<?php

namespace App\Models;

use App\Models\Concerns\StoresUppercase;
use App\Observers\MonitoringLogObserver;
use App\Support\Mallas;
use Database\Factories\UsuarioFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id_usuario
 * @property string|null $cedula
 * @property string $nombre
 * @property string $correo
 * @property bool $estado
 * @property bool $must_complete_profile
 * @property int|null $fk_carrera
 * @property int|null $fk_ciclo
 * @property int|null $malla_id malla que sigue el estudiante (ver App\Support\Mallas)
 * @property Carbon|null $email_verified_at
 * @property string $password_hash
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property list<string>|null $completed_tours
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['cedula', 'nombre', 'correo', 'telefono', 'password_hash', 'estado', 'fk_carrera', 'fk_ciclo', 'email_verified_at', 'must_complete_profile'])]
#[Hidden(['password_hash', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
#[ObservedBy([MonitoringLogObserver::class])]
class Usuario extends Authenticatable implements MustVerifyEmail
{
    use StoresUppercase;

    /** @var list<string> */
    protected array $uppercase = ['nombre'];

    /** @use HasFactory<UsuarioFactory> */
    use HasApiTokens, HasFactory, Notifiable, TwoFactorAuthenticatable;

    protected $table = 'usuario';

    protected $primaryKey = 'id_usuario';

    protected static function booted(): void
    {
        // Al cambiar de carrera, la malla sigue a la nueva carrera.
        static::saving(fn (Usuario $user) => Mallas::keepConsistent($user));
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getEmailForPasswordReset(): string
    {
        return $this->correo;
    }

    public function getEmailForVerification(): string
    {
        return $this->correo;
    }

    public function routeNotificationForMail(): string
    {
        return $this->correo;
    }

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user', 'user_id', 'role_id', 'id_usuario', 'id')
            ->withPivot('assigned_at');
    }

    /** @return BelongsTo<Carrera, $this> */
    public function carrera(): BelongsTo
    {
        return $this->belongsTo(Carrera::class, 'fk_carrera', 'id_carrera');
    }

    /**
     * Malla que sigue el estudiante, de su carrera.
     *
     * @return BelongsTo<Malla, $this>
     */
    public function malla(): BelongsTo
    {
        return $this->belongsTo(Malla::class, 'malla_id');
    }

    /**
     * Ciclo que cursa el estudiante en su carrera.
     *
     * @return BelongsTo<Ciclo, $this>
     */
    public function ciclo(): BelongsTo
    {
        return $this->belongsTo(Ciclo::class, 'fk_ciclo', 'id_ciclo');
    }

    /** @return BelongsToMany<Carrera, $this> */
    public function coordinatedCareers(): BelongsToMany
    {
        return $this->belongsToMany(Carrera::class, 'career_coordinator', 'user_id', 'career_id')
            ->withPivot('assigned_at');
    }

    /** @return BelongsToMany<Carrera, $this> */
    public function teachingCareers(): BelongsToMany
    {
        return $this->belongsToMany(Carrera::class, 'career_teacher', 'user_id', 'career_id')
            ->withPivot('assigned_at');
    }

    /**
     * La cuenta debe completar su perfil antes de usar el sistema: las que aún tienen
     * la contraseña provisional enviada por correo, cualquiera que aún no tenga cédula y
     * los estudiantes sin carrera o ciclo registrados.
     */
    public function needsProfileCompletion(): bool
    {
        return $this->must_complete_profile || blank($this->cedula) || $this->needsAcademicData();
    }

    /** Facultad, carrera y ciclo son obligatorios para los estudiantes. */
    public function needsAcademicData(): bool
    {
        return $this->hasRole('estudiante') && ($this->fk_carrera === null || $this->fk_ciclo === null);
    }

    public function hasRole(string $slug): bool
    {
        return $this->roles->contains('slug', $slug);
    }

    /**
     * @param  array<int, string>  $slugs
     */
    public function hasAnyRole(array $slugs): bool
    {
        return $this->roles->pluck('slug')->intersect($slugs)->isNotEmpty();
    }

    /**
     * @return Collection<int, string>
     */
    public function roleSlugs(): Collection
    {
        return $this->roles->pluck('slug');
    }

    /**
     * @return HasMany<InscripcionTutoria, $this>
     */
    public function inscripciones(): HasMany
    {
        return $this->hasMany(InscripcionTutoria::class, 'fk_id_usuario');
    }

    /**
     * @return HasMany<AsignaturaTutoria, $this>
     */
    public function asignaturasTutoria(): HasMany
    {
        return $this->hasMany(AsignaturaTutoria::class, 'fk_docente');
    }

    /**
     * @return BelongsToMany<Paralelo, $this>
     */
    public function paralelos(): BelongsToMany
    {
        return $this->belongsToMany(
            Paralelo::class,
            'usuario_paralelo',
            'fk_usuario',
            'fk_paralelo',
        )->withPivot('fecha_asignacion', 'estado')->withTimestamps();
    }

    /**
     * Asignaturas que el estudiante arrastra de ciclos anteriores.
     *
     * @return BelongsToMany<Subject, $this>
     */
    public function pendingSubjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'student_pending_subjects', 'student_id', 'subject_id')->withTimestamps();
    }

    /**
     * @return HasMany<MetricaConocimiento, $this>
     */
    public function metricas(): HasMany
    {
        return $this->hasMany(MetricaConocimiento::class, 'fk_id_usuario');
    }

    /**
     * @return HasMany<TemaTitulacion, $this>
     */
    public function temasTitulacion(): HasMany
    {
        return $this->hasMany(TemaTitulacion::class, 'fk_id_usuario');
    }

    /**
     * @return HasMany<AsignacionDocente, $this>
     */
    public function asignacionesDocente(): HasMany
    {
        return $this->hasMany(AsignacionDocente::class, 'fk_id_usuario');
    }

    /**
     * @return HasMany<MatriculaTitulacion, $this>
     */
    public function matriculasTitulacion(): HasMany
    {
        return $this->hasMany(MatriculaTitulacion::class, 'fk_estudiante');
    }

    /**
     * Ciclo del estudiante en cada período académico.
     *
     * @return HasMany<EstudiantePeriodo, $this>
     */
    public function periodRecords(): HasMany
    {
        return $this->hasMany(EstudiantePeriodo::class, 'fk_usuario');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password_hash' => 'hashed',
            'estado' => 'boolean',
            'must_complete_profile' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
            'completed_tours' => 'array',
            'malla_id' => 'integer',
        ];
    }
}
