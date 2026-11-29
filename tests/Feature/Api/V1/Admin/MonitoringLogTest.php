<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Models\Facultad;
use App\Models\Modalidad;
use App\Models\MonitoringLog;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MonitoringLogTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Usuario::factory()->withRole('administrador')->create();
        Sanctum::actingAs($this->admin, ['*']);
    }

    public function test_creating_an_audited_model_logs_it_as_created(): void
    {
        $faculty = Facultad::create(['nombre' => 'FACULTAD DE INGENIERÍA', 'estado' => true]);
        $modality = Modalidad::create(['nombre' => 'PRESENCIAL', 'estado' => true]);

        $response = $this->postJson('/api/v1/admin/careers', [
            'faculty_id' => $faculty->getKey(),
            'modality_id' => $modality->getKey(),
            'name' => 'Ingeniería de Software',
            'code' => 'ISW',
        ]);
        $response->assertCreated();

        $this->assertDatabaseHas('monitoring_logs', [
            'type' => 'info',
            'action' => 'created',
            'affected_table' => 'carrera',
            'affected_record_id' => $response->json('data.id'),
            'user_id' => $this->admin->getKey(),
        ]);
    }

    public function test_updating_an_audited_model_logs_it_as_updated(): void
    {
        $faculty = Facultad::create(['nombre' => 'FACULTAD DE SALUD', 'estado' => true]);

        $this->patchJson("/api/v1/faculties/{$faculty->getKey()}", ['name' => 'Facultad de Ciencias de la Salud'])
            ->assertOk();

        $this->assertDatabaseHas('monitoring_logs', [
            'type' => 'info',
            'action' => 'updated',
            'affected_table' => 'facultad',
            'affected_record_id' => $faculty->getKey(),
        ]);
    }

    public function test_login_success_is_logged(): void
    {
        $user = Usuario::factory()->create(['correo' => 'ana@ueb.edu.ec', 'password_hash' => 'secreto123']);

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->correo,
            'password' => 'secreto123',
            'device_name' => 'frontend-web',
        ])->assertOk();

        $this->assertDatabaseHas('monitoring_logs', [
            'type' => 'info',
            'action' => 'login',
            'user_id' => $user->getKey(),
        ]);
        $log = MonitoringLog::query()->where('action', 'login')->firstOrFail();
        $this->assertSame('frontend-web', $log->context['device_name']);
        $this->assertSame($user->correo, $log->context['username']);
        $this->assertSame(['127.0.0.1'], $log->context['ips']);
    }

    public function test_login_failure_is_logged(): void
    {
        $user = Usuario::factory()->create(['correo' => 'ana@ueb.edu.ec', 'password_hash' => 'secreto123']);

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->correo,
            'password' => 'contraseña-incorrecta',
            'device_name' => 'frontend-web',
        ])->assertUnprocessable();

        $this->assertDatabaseHas('monitoring_logs', [
            'type' => 'warning',
            'action' => 'login_failed',
            'user_id' => $user->getKey(),
        ]);
        $log = MonitoringLog::query()->where('action', 'login_failed')->firstOrFail();
        $this->assertSame($user->correo, $log->context['username']);
    }

    public function test_logout_is_logged(): void
    {
        $this->deleteJson('/api/v1/auth/logout')->assertNoContent();

        $log = MonitoringLog::query()->where('action', 'logout')->firstOrFail();
        $this->assertSame($this->admin->correo, $log->context['username']);

        $this->assertDatabaseHas('monitoring_logs', [
            'type' => 'info',
            'action' => 'logout',
            'user_id' => $this->admin->getKey(),
        ]);
    }

    public function test_non_administrator_cannot_view_monitoring_logs(): void
    {
        Sanctum::actingAs(Usuario::factory()->withRole('docente')->create(), ['*']);

        $this->getJson('/api/v1/admin/monitoring')->assertForbidden();
    }

    public function test_can_list_and_filter_monitoring_logs_by_type_and_search(): void
    {
        // Las escrituras deben pasar por una petición HTTP real: crear el modelo
        // directo con Eloquent (sin una Route resuelta) no dispara el observer.
        $this->postJson('/api/v1/faculties', ['name' => 'Facultad A'])->assertCreated();
        $facultyB = $this->postJson('/api/v1/faculties', ['name' => 'Facultad B'])->assertCreated()->json('data.id');
        $this->patchJson("/api/v1/faculties/{$facultyB}", ['name' => 'Facultad B Renombrada'])->assertOk();

        // 2 creaciones + 1 edición, las tres de tipo "info".
        $this->getJson('/api/v1/admin/monitoring?type=info')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->getJson('/api/v1/admin/monitoring?search=renombrada')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.affected_table', 'facultad');
    }

    public function test_can_view_a_single_monitoring_log(): void
    {
        $facultyId = $this->postJson('/api/v1/faculties', ['name' => 'Facultad C'])->assertCreated()->json('data.id');
        $id = $this->getJson('/api/v1/admin/monitoring')->json('data.0.id');

        $this->getJson("/api/v1/admin/monitoring/{$id}")
            ->assertOk()
            ->assertJsonPath('data.affected_table', 'facultad')
            ->assertJsonPath('data.affected_record_id', $facultyId);
    }
}
