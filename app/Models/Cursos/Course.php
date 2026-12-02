<?php

namespace App\Models\Cursos;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Users\User;
use App\Models\Users\Institution;
use App\Models\Users\Workstation;
use App\Models\Users\Department;
use App\Models\Users\Career;
use App\Models\Cursos\Course;
use App\Models\Group;


/**
 * @property int $id
 * @property string $title
 * @property string $description
 * @property int $credits
 * @property int $hours
 * @property string|null $image
 * @property int $instructor_id
 * @property int $institution_id
 * @property string|null $target_department_career Carrera (Académico) o Nombre del Departamento (Corporativo)
 * @property string|null $target_job_title Puesto de trabajo específico para el filtrado corporativo
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Career> $careers
 * @property-read int|null $careers_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Department> $departments
 * @property-read int|null $departments_count
 * @property-read Institution $institution
 * @property-read User $instructor
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Cursos\Topics> $topics
 * @property-read int|null $topics_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Workstation> $workstations
 * @property-read int|null $workstations_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Course newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Course newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Course query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Course whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Course whereCredits($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Course whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Course whereHours($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Course whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Course whereImage($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Course whereInstitutionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Course whereInstructorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Course whereTargetDepartmentCareer($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Course whereTargetJobTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Course whereTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Course whereUpdatedAt($value)
 * @mixin \Eloquent
 */
class Course extends Model
{
    use HasFactory;

    protected $table = 'courses';

    protected $fillable = [
        'title',
        'description',
        'credits',
        'modality',
        'hours',
        'instructor_id',
        'institution_id',
        'image',
        'guide_material_path',
        'cert_bg_path',
        'cert_sig_1_path',
        'cert_sig_2_path',
        'cert_sig_1_name',
        'cert_sig_2_name',
        'show_welcome',
        // Presencial por sesiones
        'sessions_count',
        'min_sessions',
        'min_grade',
        // Híbrido: ponderación
        'virtual_percentage',
        'presencial_percentage',
    ];

    protected $casts = [
        'show_welcome'   => 'boolean',
        'sessions_count' => 'integer',
        'min_sessions'   => 'integer',
        'min_grade'      => 'integer',
        'virtual_percentage'    => 'integer',
        'presencial_percentage' => 'integer',
    ];

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * Propiedades/unidades adicionales donde también aparece el curso.
     */
    public function institutions()
    {
        return $this->belongsToMany(Institution::class, 'course_institution')->withTimestamps();
    }

    /**
     * ¿El curso pertenece a esta unidad? (la principal o una de las adicionales)
     */
    public function isAvailableIn($institutionId): bool
    {
        if ((int) $this->institution_id === (int) $institutionId) {
            return true;
        }

        try {
            return $this->institutions()->where('institutions.id', $institutionId)->exists();
        } catch (\Throwable $e) {
            return false; // si aún no existe la tabla course_institution
        }
    }

    public function topics(): HasMany
    {
        return $this->hasMany(Topics::class, 'course_id');
    }

    public function sessions()
    {
        return $this->hasMany(CourseSession::class);
    }

    /**
     * Presencial por sesiones: deja creadas las sesiones 1..N (vacías si son nuevas).
     * Si se bajó el número, quita las sesiones sobrantes solo si no tienen información
     * (fecha, participantes ni asistencias). Regresa cuántas sobrantes no se pudieron quitar.
     */
    public function syncSessionSlots(): int
    {
        $total = (int) ($this->sessions_count ?? 0);
        if ($this->modality !== 'presencial' || $total < 1) {
            return 0;
        }

        // Curso que ya tenía horarios antes de configurar sesiones: sus horarios pasan a ser Sesión 1, 2…
        if (! $this->sessions()->whereNotNull('session_number')->exists()) {
            $this->sessions()->whereNull('session_number')->orderBy('date')->orderBy('start_time')->limit($total)->get()
                ->values()->each(fn ($s, $i) => $s->update(['session_number' => $i + 1]));
        }

        $existentes = $this->sessions()->whereNotNull('session_number')->pluck('session_number')->map(fn ($n) => (int) $n)->all();
        for ($n = 1; $n <= $total; $n++) {
            if (! in_array($n, $existentes, true)) {
                $this->sessions()->create(['session_number' => $n, 'attendance_enabled' => false]);
            }
        }

        $sinQuitar = 0;
        foreach ($this->sessions()->where('session_number', '>', $total)->get() as $sobrante) {
            $tieneDatos = $sobrante->date
                || $sobrante->groups()->exists()
                || \Illuminate\Support\Facades\DB::table('course_session_attendances')->where('course_session_id', $sobrante->id)->exists();
            if ($tieneDatos) {
                $sinQuitar++;
            } else {
                $sobrante->delete();
            }
        }

        return $sinQuitar;
    }

    // Relación polimórfica para las carreras
    public function careers()
    {
        return $this->morphedByMany(Career::class, 'targetable');
    }

    // Relación polimórfica para los departamentos
    public function departments()
    {
        return $this->morphedByMany(Department::class, 'targetable');
    }

    // Relación polimórfica para los puestos de trabajo
    public function workstations()
    {
        return $this->morphedByMany(Workstation::class, 'targetable');
    }

    public function schedules()
    {
        return $this->belongsToMany(\App\Models\Schedule::class);

    }
    public function groups()
    {
        return $this->hasMany(Group::class);
    }

    public function periods()
    {
    return $this->hasMany(CoursePeriod::class);
    }

    public function currentPeriod()
    {
    return $this->hasOne(CoursePeriod::class)->current();
   }

    /**
     * Los usuarios inscritos en este curso.
     */
    public function users()
    {
        // Asumiendo que tu modelo de usuario es 'User'
        // Usa App\Models\Users\User::class
        return $this->belongsToMany(User::class, 'course_user');
    }

    public function finalExam()
    {
        return $this->hasOne(Activities::class)
                    ->where('is_final_exam', true);
    }

    public function calculateUserProgress($userId)
    {
    $this->loadMissing(['topics.subtopics', 'topics.activities', 'topics.subtopics.activities']);

    $totalItems = 0;
    $items = collect();

    foreach ($this->topics as $topic) {
        if ($topic->file_path) {
            $items->push(['type' => 'App\Models\Cursos\Topics', 'id' => $topic->id]);
        }

        foreach ($topic->activities->where('is_final_exam', false) as $act) {
            $items->push(['type' => 'App\Models\Cursos\Activities', 'id' => $act->id]);
        }

        foreach ($topic->subtopics as $sub) {
            if ($sub->file_path) {
                $items->push(['type' => 'App\Models\Cursos\Subtopic', 'id' => $sub->id]);
            }

            foreach ($sub->activities as $act) {
                $items->push(['type' => 'App\Models\Cursos\Activities', 'id' => $act->id]);
            }
        }
    }

    $totalItems = $items->count();

    if ($totalItems === 0) return 100;

    $userCompletions = Completion::where('user_id', $userId)
        ->get()
        ->map(fn($c) => $c->completable_type . '-' . $c->completable_id);

    $completedItems = $items->filter(function ($item) use ($userCompletions) {
        return $userCompletions->contains($item['type'] . '-' . $item['id']);
    })->count();

    $percentage = round(($completedItems / $totalItems) * 100);

    $this->users()->updateExistingPivot($userId, ['progress' => $percentage]);

    return $percentage;
    }

    public function hybridCourses()
    {
    return $this->belongsToMany(
        Course::class,
        'hybrid_course_items',
        'hybrid_course_id',
        'course_id'
    );
    }

    public function parentHybridCourses()
    {
    return $this->belongsToMany(
        Course::class,
        'hybrid_course_items',
        'course_id',
        'hybrid_course_id'
    );
    }

}
