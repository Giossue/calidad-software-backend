<?php

declare(strict_types=1);

use App\Models\AbsenceNotice;
use App\Models\Actividad;
use App\Models\ActividadAvance;
use App\Models\AsignacionDocente;
use App\Models\AsignaturaTutoria;
use App\Models\Carrera;
use App\Models\Ciclo;
use App\Models\EstudiantePeriodo;
use App\Models\Facultad;
use App\Models\FichaSeguimiento;
use App\Models\Horario;
use App\Models\HorarioTitulacion;
use App\Models\InscripcionTutoria;
use App\Models\Malla;
use App\Models\MatriculaTitulacion;
use App\Models\Modalidad;
use App\Models\Observacion;
use App\Models\ObservacionTitulacion;
use App\Models\Paralelo;
use App\Models\PeriodoAcademico;
use App\Models\PlanAccion;
use App\Models\Reporte;
use App\Models\Role;
use App\Models\Subject;
use App\Models\Tema;
use App\Models\TemaTitulacion;
use App\Models\TopicFile;
use App\Models\TutoringSession;
use App\Models\Usuario;

return [

    /*
    |--------------------------------------------------------------------------
    | Modelos monitoreados
    |--------------------------------------------------------------------------
    |
    | Cada uno de estos modelos lleva el atributo
    | #[ObservedBy([MonitoringLogObserver::class])] (el mismo mecanismo que ya
    | usa el resto del dominio para sus observers, p. ej. AsignacionDocente
    | con TeacherAssignmentObserver). Esta config solo provee los datos para
    | armar el mensaje humano: `name_field` arma "Carrera «Ingeniería en
    | Software» editada"; si es null, el observer cae a "#<id>" (registros
    | sin un nombre propio con sentido, p. ej. una inscripción o un horario).
    |
    | Deliberadamente NO están acá: Nota y Asistencia (se generan en masa, una
    | por estudiante por evaluación/clase — auditarlas ahogaría la bitácora de
    | ruido), BulkImport (es en sí mismo un registro de una acción masiva, no
    | el dato de negocio), MetricaConocimiento (derivada, se recalcula sola) y
    | las tablas pivote de asignación automática (UsuarioParalelo,
    | CicloPeriodo). Tampoco MonitoringLog (evitaría recursión).
    |
    */
    'models' => [
        Usuario::class => ['label' => 'Usuario', 'name_field' => 'nombre'],
        Role::class => ['label' => 'Rol', 'name_field' => 'name'],
        Facultad::class => ['label' => 'Facultad', 'name_field' => 'nombre'],
        Carrera::class => ['label' => 'Carrera', 'name_field' => 'nombre'],
        Ciclo::class => ['label' => 'Ciclo', 'name_field' => 'nombre'],
        Paralelo::class => ['label' => 'Paralelo', 'name_field' => 'nombre'],
        Modalidad::class => ['label' => 'Modalidad', 'name_field' => 'nombre'],
        PeriodoAcademico::class => ['label' => 'Período académico', 'name_field' => 'nombre'],
        Subject::class => ['label' => 'Materia', 'name_field' => 'name'],
        Malla::class => ['label' => 'Malla curricular', 'name_field' => 'name'],
        AsignaturaTutoria::class => ['label' => 'Asignatura de tutoría', 'name_field' => 'nombre'],
        InscripcionTutoria::class => ['label' => 'Inscripción de tutoría', 'name_field' => null],
        TutoringSession::class => ['label' => 'Sesión de tutoría', 'name_field' => null],
        Horario::class => ['label' => 'Horario', 'name_field' => null],
        HorarioTitulacion::class => ['label' => 'Horario de titulación', 'name_field' => null],
        Tema::class => ['label' => 'Tema', 'name_field' => 'nombre'],
        TemaTitulacion::class => ['label' => 'Tema de titulación', 'name_field' => 'titulo'],
        MatriculaTitulacion::class => ['label' => 'Matrícula de titulación', 'name_field' => null],
        AsignacionDocente::class => ['label' => 'Asignación docente', 'name_field' => null],
        Reporte::class => ['label' => 'Reporte', 'name_field' => null],
        TopicFile::class => ['label' => 'Archivo de tema', 'name_field' => 'original_name'],
        FichaSeguimiento::class => ['label' => 'Ficha de seguimiento', 'name_field' => null],
        Observacion::class => ['label' => 'Observación', 'name_field' => null],
        ObservacionTitulacion::class => ['label' => 'Observación de titulación', 'name_field' => null],
        PlanAccion::class => ['label' => 'Plan de acción', 'name_field' => null],
        Actividad::class => ['label' => 'Actividad', 'name_field' => 'nombre'],
        ActividadAvance::class => ['label' => 'Avance de actividad', 'name_field' => null],
        AbsenceNotice::class => ['label' => 'Aviso de inasistencia', 'name_field' => null],
        EstudiantePeriodo::class => ['label' => 'Ciclo del estudiante por período', 'name_field' => null],
    ],

    /*
    |--------------------------------------------------------------------------
    | Campos sensibles
    |--------------------------------------------------------------------------
    |
    | Nunca se guardan en el `context` JSON, sin importar el modelo.
    |
    */
    'sensitive_fields' => [
        'password_hash',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ],

];
