<?php

namespace Tests\Feature\Api\V1\Teacher;

use App\Models\MonitoringLog;

class MonitoringLogObserverTest extends TeacherTestCase
{
    public function test_creating_updating_and_deleting_a_topic_is_logged(): void
    {
        $topicId = $this->postJson($this->path('/topics'), ['name' => 'Tema de prueba'])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('monitoring_logs', [
            'action' => 'created',
            'affected_table' => 'tema',
            'affected_record_id' => $topicId,
        ]);

        $this->patchJson($this->path("/topics/{$topicId}"), ['name' => 'Tema editado'])->assertOk();

        $this->assertDatabaseHas('monitoring_logs', [
            'action' => 'updated',
            'affected_table' => 'tema',
            'affected_record_id' => $topicId,
        ]);

        $this->deleteJson($this->path("/topics/{$topicId}"))->assertNoContent();

        $this->assertDatabaseHas('monitoring_logs', [
            'type' => 'warning',
            'action' => 'deleted',
            'affected_table' => 'tema',
            'affected_record_id' => $topicId,
        ]);
    }

    /** Nota (una calificación) no está en la lista de modelos monitoreados: se generan en masa. */
    public function test_recording_a_grade_does_not_create_a_monitoring_log(): void
    {
        $enrollment = $this->enrollment();
        $before = MonitoringLog::query()->count();

        $this->putJson($this->path("/students/{$enrollment->getKey()}/grades/diagnostic"), ['value' => 8])->assertOk();

        $this->assertSame($before, MonitoringLog::query()->count());
    }
}
