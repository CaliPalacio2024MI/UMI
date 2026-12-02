<?php

namespace App\Http\Controllers\Cursos;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\StoreCourseRequest;
use App\Models\Cursos\Course;
use App\Models\Users\Institution;
use App\Models\Schedule;
use App\Models\Users\Department;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse; // <-- Importante
use App\Models\Cursos\Activities;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use App\Models\TopicTemplate;
use App\Models\SubtopicTemplate;
use App\Models\Cursos\Topics;
use App\Models\Cursos\Subtopic;
use App\Models\Cursos\CoursePeriod;


class CourseController extends Controller
{
    /**
     * Propiedades/universidades del mismo tipo que la activa a las que el usuario tiene acceso
     * (la suya + "Agregar propiedades adicionales"). Se usan en "Propiedad(es)" del curso.
     */
    private function accessibleUnits()
    {
        $activeId = (int) session('active_institution_id');
        $sessions = app(\App\Http\Controllers\Cursos\CourseSessionController::class);
        $universityMode = $sessions->isUniversity(Institution::find($activeId));
        $user = Auth::user();

        $ids = ($user ? $user->institutions()->pluck('institutions.id') : collect())->push($activeId)->unique();

        return Institution::whereIn('id', $ids)->orderBy('name')->get()
            ->filter(fn ($i) => $sessions->isUniversity($i) === $universityMode)
            ->values();
    }

    /** Ids de propiedades elegidas, limitadas a las permitidas (si no elige ninguna, la activa). */
    private function chosenUnitIds(Request $request): array
    {
        $allowed = $this->accessibleUnits()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $chosen = array_values(array_intersect(array_map('intval', (array) $request->input('institution_ids', [])), $allowed));

        return $chosen ?: [(int) session('active_institution_id')];
    }

    use AuthorizesRequests;
    /**
     * Mostrar lista de cursos
     */
    public function index(): View
    {
        $activeInstitutionId = session('active_institution_id');
        $activeRoleName = session('active_role_name');

        // CORREGIDO: Usar la variable correcta y filtrada
        $course = Course::with('instructor', 'institution', 'parentHybridCourses:id,title')
            ->where(function ($q) use ($activeInstitutionId) {
                // Cursos creados en esta unidad o marcados también para ella
                $q->where('institution_id', $activeInstitutionId);
                if (\Illuminate\Support\Facades\Schema::hasTable('course_institution')) {
                    $q->orWhereHas('institutions', fn ($i) => $i->where('institutions.id', $activeInstitutionId));
                }
            })
            // Anfitrión / alumno: solo los cursos a los que está invitado o inscrito
            // (misma regla que "Mis Reconocimientos"; revisión del 2 de diciembre)
            ->when(! in_array($activeRoleName, ['master', 'docente', 'gerente_capacitacion', 'gerente_th'], true), function ($q) use ($activeInstitutionId) {
                $q->whereIn('id', \App\Services\Certificados::cursosDe(Auth::user(), $activeInstitutionId)->pluck('id'));
            })
            ->latest()
            ->paginate(12);

        // Para roles específicos, mostrar información adicional
        $canManageCourses = in_array($activeRoleName, ['master', 'docente', 'gerente_capacitacion']);

        return view('layouts.Cursos.index', compact('course', 'canManageCourses'));
    }

    /**
     * Mostrar formulario de creación de curso
     */
public function create(): View
{
    // Institución activa
    $institutionId = session('active_institution_id');

    // Institución con relaciones
    $currentInstitution = Institution::with([
        'careers',
        'departments.workstations'
    ])->find($institutionId);

    // Mapa departamentos -> puestos
    $departmentWorkstationsMap = [];

    if ($currentInstitution && $currentInstitution->departments) {

        $departmentWorkstationsMap =
            $currentInstitution->departments->mapWithKeys(function ($department) {

                return [
                    $department->id => $department->workstations->toArray()
                ];
            });
    }

    // Temas
    $templates = TopicTemplate::orderBy('title')->get();

    // Horarios
    $schedules = Schedule::all();

    // CURSOS PARA HÍBRIDOS
    $courses = Course::where('institution_id', $institutionId)
        ->whereIn('modality', ['presencial', 'virtual'])
        ->get();

    // Propiedades a las que el usuario puede asignar el curso
    $unitOptions = $this->accessibleUnits();
    $selectedUnits = [(int) $institutionId];

    return view('layouts.Cursos.create', compact(
        'unitOptions',
        'selectedUnits',
        'currentInstitution',
        'departmentWorkstationsMap',
        'templates',
        'schedules',
        'courses'
    ));
}
    /**
     * Guardar un nuevo curso
     */
public function store(StoreCourseRequest $request): RedirectResponse
{
    $activeInstitutionId = session('active_institution_id');
    $activeRoleName = session('active_role_name');

    // VALIDACIÓN DE SEGURIDAD: Verificar que la institución proporcionada coincida con la activa
    $validatedData = $request->validated();

    // Propiedades elegidas (solo las que el usuario tiene asignadas)
    $unitIds = $this->chosenUnitIds($request);
    unset($validatedData['institution_ids']);
    // Unidad principal: la activa si se eligió; si no, la primera elegida
    $validatedData['institution_id'] = in_array((int) $activeInstitutionId, $unitIds, true) ? (int) $activeInstitutionId : $unitIds[0];

    // SEGURIDAD: la unidad principal debe ser una de las permitidas
    if (! in_array((int) $validatedData['institution_id'], $this->accessibleUnits()->pluck('id')->map(fn ($id) => (int) $id)->all(), true)) {
        Log::warning('Intento de crear curso en institución no autorizada', [
            'user_id' => Auth::id(),
            'active_institution_id' => $activeInstitutionId,
            'attempted_institution_id' => $validatedData['institution_id'],
            'ip' => $request->ip()
        ]);

        return redirect()->back()->withErrors([
            'institution_id' => 'No tienes autorización para crear cursos en esa institución.'
        ])->withInput();
    }

    $courseData = $validatedData;
    if ($request->modality !== 'presencial') {
        $courseData['instructor_name'] = null;
    }
    $courseData['instructor_id'] = Auth::id();


    //  Para cursos híbridos, calcular horas totales de los cursos seleccionados
    if ($request->modality === 'hibrida' && $request->has('selected_courses')) {
        $selectedCourses = $request->selected_courses;
        $totalHours = 0;

        foreach ($selectedCourses as $courseId) {
            $childCourse = Course::find($courseId);
            if ($childCourse) {
                $totalHours += $childCourse->hours;
            }
        }

        $courseData['hours'] = $totalHours;
    }

    // Manejo de imagen
    if ($request->hasFile('image')) {
        $path = $request->file('image')->store('courses', 'public');
        $courseData['image'] = $path;
    }

    // Material de apoyo
    if ($request->hasFile('guide_material')) {
        $path = $request->file('guide_material')->store('courses/guides', 'public');
        $courseData['guide_material_path'] = $path;
    }

    // Manejo de subida de archivos del certificado
    if ($request->hasFile('cert_bg_image')) {
        $path = $request->file('cert_bg_image')->store('certificates/backgrounds', 'public');
        $courseData['cert_bg_path'] = $path;
    }

    if ($request->hasFile('cert_sig_1_image')) {
        $path = $request->file('cert_sig_1_image')->store('certificates/signatures', 'public');
        $courseData['cert_sig_1_path'] = $path;
    }

    if ($request->hasFile('cert_sig_2_image')) {
        $path = $request->file('cert_sig_2_image')->store('certificates/signatures', 'public');
        $courseData['cert_sig_2_path'] = $path;
    }

    // Crear el curso
    $course = Course::create($courseData);

    // Presencial: dejar listas las sesiones vacías (Sesión 1, Sesión 2…)
    $course->syncSessionSlots();

    // Guardar las propiedades donde aparecerá el curso
    if (\Illuminate\Support\Facades\Schema::hasTable('course_institution')) {
        $course->institutions()->sync($unitIds);
    }

    //  GUARDAR CURSOS AFILIADOS PARA HÍBRIDOS
    if ($request->modality === 'hibrida' && $request->has('selected_courses')) {
        $selectedCourses = $request->selected_courses;

        // Usar sync para guardar la relación (esto inserta en hybrid_course_items)
        $course->hybridCourses()->sync($selectedCourses);

        Log::info('Cursos afiliados guardados para curso híbrido', [
            'hybrid_course_id' => $course->id,
            'child_courses' => $selectedCourses,
            'total_hours' => $course->hours
        ]);
    }

    // Grupos (si existen)
    if ($request->has('groups')) {
        foreach ($request->groups as $groupData) {
            $group = $course->groups()->create([
                'name' => $groupData['name'],
                'type' => $groupData['type'] ?? 'abierto',
                'min_participants' => $groupData['min'] ?? 1,
                'max_participants' => $groupData['max'] ?? 50,
            ]);

            // relaciones
            if (!empty($groupData['departments'])) {
                $group->departments()->sync($groupData['departments']);
            }

            if (!empty($groupData['workstations'])) {
                $group->workstations()->sync($groupData['workstations']);
            }
        }
    }

    // Copiar plantillas de tema
    if ($request->has('template_topics')) {
        $selectedTemplates = TopicTemplate::whereIn('id', $request->template_topics)->get();

        foreach ($selectedTemplates as $template) {
            Topics::create([
                'course_id' => $course->id,
                'title' => $template->title,
                'description' => $template->description,
            ]);
        }
    }

    // Copiar plantillas de subtema
    if ($request->has('template_subtopics')) {
        $selectedTemplates = TopicTemplate::whereIn('id', $request->template_topics)->get();

        foreach ($selectedTemplates as $template) {
            Subtopic::create([
                'course_id' => $course->id,
                'title' => $template->title,
                'description' => $template->description,
            ]);
        }
    }

    // Guardar carrera o departamentos/puestos
    if ($request->filled('career_id')) {
        $course->careers()->sync([$request->career_id]);
    } elseif ($request->filled('department_ids')) {
        // Guardar múltiples departamentos
        $course->departments()->sync($request->department_ids);

        // Guardar múltiples puestos (opcional)
        if ($request->filled('workstation_ids')) {
            $cleanIds = array_filter($request->workstation_ids);
            if (!empty($cleanIds)) {
                $course->workstations()->sync($cleanIds);
            }
        }
    }

    Log::info('Curso creado exitosamente', [
        'course_id' => $course->id,
        'instructor_id' => Auth::id(),
        'institution_id' => $activeInstitutionId,
        'role' => $activeRoleName,
        'modality' => $course->modality
    ]);

    // Redirección según modalidad
    // Presencial: llevar directo a sus horarios
    if ($course->modality === 'presencial') {
        return redirect()->route('courses.sessions.index', $course)
            ->with('success', $course->sessions_count
                ? 'Curso creado con ' . $course->sessions_count . ' sesión(es).'
                : 'Curso creado exitosamente. Ahora registra sus horarios.');
    }

    // Híbrido: no lleva horarios; se queda en la lista de cursos
    if ($course->modality === 'hibrida') {
        return redirect()->route('Cursos.index')
            ->with('success', 'Curso híbrido creado con ' . $course->hybridCourses()->count() . ' curso(s).');
    }

    return redirect()->route('course.topic.create', ['course' => $course->id])
        ->with('success', 'Curso virtual creado exitosamente. Ahora puedes agregar los temas y actividades.');

}

    /**
     * Mostrar detalles de un curso
     */
    public function show(Course $course)
    {
        $course->load('topics.subtopics.activities', 'topics.activities', 'finalExam');

        $user = Auth::user();

        // Anfitrión / alumno: solo entra a los cursos a los que está invitado o inscrito
        $rolActivo = session('active_role_name');
        if ($user && ! in_array($rolActivo, ['master', 'docente', 'gerente_capacitacion', 'gerente_th'], true)
            && ! \App\Services\Certificados::cursosDe($user, session('active_institution_id'))->contains('id', $course->id)) {
            return redirect()->route('Cursos.index')->with('error', 'No tienes acceso a ese curso.');
        }

        $departments = Department::with('workstations')->get();

        $course->load([
            'sessions.groups.hosts.department',
            'sessions.groups.hosts.workstation'
        ]);

        $attendanceMap = \Illuminate\Support\Facades\DB::table('course_session_attendances')
            ->whereIn('course_session_id', $course->sessions->pluck('id'))
            ->get()
            ->groupBy('course_session_id');

        $hybridCourses = $course->hybridCourses()->get();

        $progress = 0;
        $isEnrolled = false;
        $finalExamData = null;
        $finalExamActivity = null;
        $userCompletions = collect();
        $totalItems = 0;

        if ($user) {
            $isEnrolled = $user->courses()
                ->where('course_id', $course->id)
                ->exists();

            if (!$isEnrolled) {
                // Buscar período activo HOY
                $currentPeriod = $course->periods()
                    ->whereDate('start_date', '<=', now())
                    ->whereDate('end_date', '>=', now())
                    ->first();

                \Log::info('🔍 Período encontrado para inscripción:', [
                    'course_id' => $course->id,
                    'period_id' => $currentPeriod?->id,
                    'period_name' => $currentPeriod?->name,
                    'today' => now()->format('Y-m-d')
                ]);

                // Primera vez - inscribir con período actual
                $user->courses()->attach($course->id, [
                    'progress' => 0,
                    'started_at' => now(),
                    'period_id' => $currentPeriod ? $currentPeriod->id : null
                ]);

                $progress = 0;
                $isEnrolled = true;

            } else {
                // Ya inscrito - leer el progreso guardado
                $pivotRow = $user->courses()->where('course_id', $course->id)->first();
                if ($pivotRow && $pivotRow->pivot) {
                    $progress = $pivotRow->pivot->progress;

                    // Si no tiene started_at, agregarlo UNA VEZ
                    if (!$pivotRow->pivot->started_at) {
                        $user->courses()->updateExistingPivot($course->id, [
                            'started_at' => now()
                        ]);
                    }

                   // Si no tiene period_id pero existe un período activo, asignarlo
                    if (!$pivotRow->pivot->period_id) {
                        $currentPeriod = $course->periods()
                            ->whereDate('start_date', '<=', now())
                            ->whereDate('end_date', '>=', now())
                            ->first();

                        if ($currentPeriod) {
                            $user->courses()->updateExistingPivot($course->id, [
                                'period_id' => $currentPeriod->id
                            ]);

                            \Log::info('✅ Período asignado a usuario existente:', [
                                'user_id' => $user->id,
                                'course_id' => $course->id,
                                'period_id' => $currentPeriod->id
                            ]);
                        }
                    }
                }
            }

            // Completions del usuario
            $userCompletions = $user->completions->map(function ($item) {
                return [
                    'type' => class_basename($item->completable_type),
                    'id'   => $item->completable_id
                ];
            });

            // Examen final
            $finalExamActivity = $course->finalExam;

            if ($finalExamActivity) {
                $finalExamData = $user->completions()
                    ->where('completable_type', Activities::class)
                    ->where('completable_id', $finalExamActivity->id)
                    ->first();
            }
        }

        // Curso VIRTUAL ya terminado (hizo el examen final): el participante ya no vuelve
        // a los temas; solo ve su resultado y sus respuestas (revisión del 2 de diciembre).
        if ($course->modality === 'virtual' && $finalExamData && $user && ! $this->gestionaCurso($user, $course)) {
            return view('layouts.Cursos.virtual_resultado', [
                'course'   => $course,
                'examen'   => $finalExamActivity,
                'resultado'=> $finalExamData,
                'estado'   => \App\Services\Certificados::estado($course, $user),
            ]);
        }

        $topics = $course->topics;

        $periods = $course->periods;

        // VIRTUAL: lista de participantes por período (solo quien gestiona cursos), igual que en presencial
        $canManageAttendance = in_array(strtolower((string) session('active_role_name')), ['master', 'gerente_capacitacion', 'docente'], true);
        $periodLists = [];
        if ($course->modality === 'virtual' && $canManageAttendance) {
            $builder = app(\App\Http\Controllers\Cursos\CoursePeriodsController::class);
            foreach ($course->periods()->orderBy('start_date')->get() as $pp) {
                $periodLists[$pp->id] = ['period' => $pp] + $builder->periodAttendanceData($course, $pp);
            }
        }

        // Retornar vista con TODAS las variables
        return view('layouts.Cursos.show', compact(
            'canManageAttendance',
            'periodLists',
            'departments',
            'course',
            'topics',
            'progress',
            'totalItems',
            'isEnrolled',
            'finalExamActivity',
            'finalExamData',
            'userCompletions',
            'hybridCourses',
            'periods'
        ));
    }

    /**
     * ¿La persona administra este curso? (misma regla que la vista del curso)
     */
    private function gestionaCurso($user, Course $course): bool
    {
        return $user->can('update', $course)
            || $user->hasAnyActiveRole(['master', 'gerente_th'])
            || ($user->hasActiveRole('gerente_capacitacion') && (int) $course->instructor_id === (int) $user->id);
    }

    /**
     * Mostrar formulario de edición
     */
 public function edit(Course $course): View
{
    $activeInstitutionId = session('active_institution_id');

    // VALIDACIÓN DE SEGURIDAD
    if (! $course->isAvailableIn($activeInstitutionId)) {

        Log::warning('Intento de editar curso de otra institución', [
            'user_id' => Auth::id(),
            'course_id' => $course->id,
            'course_institution_id' => $course->institution_id,
            'user_active_institution_id' => $activeInstitutionId
        ]);

        abort(403, 'No puedes editar cursos de otra institución.');
    }

    // AUTORIZACIÓN
    $this->authorize('update', $course);

    // CARGAR RELACIONES
    $course->load(
        'institution',
        'careers',
        'departments',
        'workstations',
        'hybridCourses'
    );

    // INSTITUCIÓN ACTUAL
    $currentInstitution = Institution::with([
        'careers',
        'departments.workstations'
    ])->find($activeInstitutionId);

    // MAPA DE DEPARTAMENTOS -> PUESTOS
    $departmentWorkstationsMap = [];

    if ($currentInstitution && $currentInstitution->departments) {

        $departmentWorkstationsMap =
            $currentInstitution->departments->mapWithKeys(function ($department) {

                return [
                    $department->id => $department->workstations->toArray()
                ];

            });

    }

    // FILTROS SELECCIONADOS
    $selectedFilters = [

        'career_id' =>
            $course->careers->pluck('id')->first(),

        'department_id' =>
            $course->departments->pluck('id')->first(),

        'workstation_id' =>
            $course->workstations->pluck('id')->first(),

    ];

    // CURSOS DISPONIBLES PARA HÍBRIDO
    $courses = Course::where('institution_id', $activeInstitutionId)
        ->where('id', '!=', $course->id)
        ->get();

    // CURSOS YA SELECCIONADOS
    $selectedCourses = $course->hybridCourses
        ->pluck('id')
        ->toArray();

    // Propiedades del curso
    $unitOptions = $this->accessibleUnits();
    $selectedUnits = (\Illuminate\Support\Facades\Schema::hasTable('course_institution') ? $course->institutions()->pluck('institutions.id')->map(fn ($id) => (int) $id)->all() : [])
        ?: [(int) $course->institution_id];

    // RETORNAR VISTA
    return view('layouts.Cursos.edit', compact(
        'unitOptions',
        'selectedUnits',
        'course',
        'currentInstitution',
        'departmentWorkstationsMap',
        'selectedFilters',
        'courses',
        'selectedCourses'
    ));
}
    /**
     * Actualizar curso
     */
public function update(Request $request, Course $course): RedirectResponse
{
    $activeInstitutionId = session('active_institution_id');

    // VALIDACIÓN DE SEGURIDAD
    if (! $course->isAvailableIn($activeInstitutionId)) {
        Log::warning('Intento de actualizar curso de otra institución', [
            'user_id' => Auth::id(),
            'course_id' => $course->id,
            'course_institution_id' => $course->institution_id,
            'user_active_institution_id' => $activeInstitutionId
        ]);

        abort(403, 'No puedes actualizar cursos de otra institución.');
    }

    // AUTORIZACIÓN
    $this->authorize('update', $course);

    $institution = Institution::find($course->institution_id);

    $creditsRule = 'nullable|integer|min:0';

    if ($institution && $institution->name === 'Universidad Mundo Imperial') {
        $creditsRule = 'required|integer|min:0';
    }

    // VALIDACIÓN
    $validatedData = $request->validate([
        'title' => 'required|string|max:255',
        'description' => 'nullable|string',
        'credits' => $creditsRule,
        'modality' => 'required|in:presencial,virtual,hibrida',
        'hours' => 'required|integer|min:0|max:1000',

        'virtual_percentage' => 'nullable|integer|min:0|max:100',
        'presencial_percentage' => 'nullable|integer|min:0|max:100',

        // Presencial por sesiones
        'sessions_count' => 'nullable|integer|min:1|max:60|required_if:modality,presencial',
        'min_sessions' => 'nullable|integer|min:1|max:60|lte:sessions_count|required_if:modality,presencial',
        'min_grade' => 'nullable|integer|min:0|max:100|required_if:modality,presencial',

        'selected_courses' => 'nullable|array',
        'selected_courses.*' => 'exists:courses,id',

        'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        'guide_material' => 'nullable|file|mimes:pdf,doc,docx,ppt,pptx|max:40960',

        'institution_id' => 'required|exists:institutions,id',
        'career_id' => 'nullable|exists:careers,id',
        'department_id' => 'nullable|exists:departments,id',
        'workstation_id' => 'nullable|exists:workstations,id',

    ], [
        'sessions_count.required_if' => 'Indica el número de sesiones del curso presencial.',
        'min_sessions.required_if' => 'Indica el mínimo de sesiones aprobadas.',
        'min_sessions.lte' => 'El mínimo de sesiones aprobadas no puede ser mayor que el número de sesiones.',
        'min_grade.required_if' => 'Indica la calificación mínima aprobatoria por sesión.',
        'min_grade.max' => 'La calificación mínima no puede ser mayor a 100.',
    ]);

    // La ponderación solo aplica a híbridos y debe sumar 100 %
    if ($request->modality === 'hibrida') {
        if ((int) $request->virtual_percentage + (int) $request->presencial_percentage !== 100) {
            return back()->withErrors(['virtual_percentage' => 'Virtual + Presencial debe sumar 100 %.'])->withInput();
        }
    } else {
        $validatedData['virtual_percentage'] = null;
        $validatedData['presencial_percentage'] = null;
    }

    // Los datos de sesiones solo aplican a presencial
    if ($request->modality !== 'presencial') {
        $validatedData['sessions_count'] = null;
        $validatedData['min_sessions'] = null;
        $validatedData['min_grade'] = null;
    }

    // NO actualizar institution_id desde el request
    unset($validatedData['institution_id']);

    // NO guardar selected_courses directo en courses
    unset($validatedData['selected_courses']);

    // MANEJO DE IMAGEN
    if ($request->hasFile('image')) {
        if ($course->image) {
            Storage::disk('public')->delete($course->image);
        }

        $validatedData['image'] = $request->file('image')->store('courses', 'public');
    }

    // MANEJO DE MATERIAL DE GUÍA
    if ($request->hasFile('guide_material')) {
        if ($course->guide_material_path) {
            Storage::disk('public')->delete($course->guide_material_path);
        }

        $validatedData['guide_material_path'] =
            $request->file('guide_material')->store('courses/guides', 'public');
    }


    // ACTUALIZAR CURSO
    $course->update($validatedData);

    // Presencial: crear las sesiones que falten (o quitar las sobrantes vacías)
    $sesionesConDatos = $course->syncSessionSlots();

    // Propiedades donde aparece el curso
    if (\Illuminate\Support\Facades\Schema::hasTable('course_institution') && $request->has('institution_ids')) {
        $unitIds = $this->chosenUnitIds($request);
        if (! in_array((int) $course->institution_id, $unitIds, true)) {
            $unitIds[] = (int) $course->institution_id; // la unidad principal siempre se conserva
        }
        $course->institutions()->sync($unitIds);
    }

    // ACTUALIZAR CURSOS HÍBRIDOS
    if ($request->modality === 'hibrida') {
        $course->hybridCourses()->sync($request->selected_courses ?? []);
    } else {
        $course->hybridCourses()->detach();
    }

    // FILTROS
    if ($request->filled('career_id')) {
        $course->careers()->sync([$request->career_id]);
        $course->departments()->sync([]);
        $course->workstations()->sync([]);
    } elseif ($request->filled('department_id')) {
        $course->departments()->sync([$request->department_id]);
        $course->careers()->sync([]);

        if ($request->filled('workstation_id')) {
            $course->workstations()->sync([$request->workstation_id]);
        } else {
            $course->workstations()->sync([]);
        }
    }

    Log::info('Curso actualizado', [
        'course_id' => $course->id,
        'user_id' => Auth::id()
    ]);

    // REDIRECCIÓN
if (
    $request->input('action') == 'save_and_continue' &&
    in_array(strtolower($course->modality), ['virtual', 'hibrida'])
) {
    return redirect()->route('course.topic.create', ['course' => $course->id])
        ->with('success', 'Curso actualizado. Ahora puedes editar sus temas.');
}

    return redirect()->route('Cursos.index')
        ->with('success', 'Curso actualizado exitosamente.'
            . ($sesionesConDatos ? ' Nota: ' . $sesionesConDatos . ' sesión(es) arriba del nuevo número no se quitaron porque ya tienen información; elimínalas desde Horarios si ya no se usan.' : ''));
}

    public function updateWelcome(Request $request, Course $course)
{
    $activeInstitutionId = session('active_institution_id');

    if (! $course->isAvailableIn($activeInstitutionId)) {
        abort(403, 'No autorizado.');
    }

    $course->show_welcome = $request->input('show_welcome') == '1';
    $course->save();

    return response()->json([
        'success' => true,
        'show_welcome' => $course->show_welcome
    ]);
}

    /**
     * Eliminar curso
     */
    public function destroy(Course $course): RedirectResponse
    {
        $activeInstitutionId = session('active_institution_id');

        // VALIDACIÓN DE SEGURIDAD: Verificar institución
        if (! $course->isAvailableIn($activeInstitutionId)) {
            Log::warning('Intento de eliminar curso de otra institución', [
                'user_id' => Auth::id(),
                'course_id' => $course->id,
                'course_institution_id' => $course->institution_id,
                'user_active_institution_id' => $activeInstitutionId
            ]);

            abort(403, 'No puedes eliminar cursos de otra institución.');
        }

        // Autorización: Policy
        $this->authorize('delete', $course);

        // Eliminar imagen asociada
        if ($course->image) {
            Storage::disk('public')->delete($course->image);
        }

        if ($course->guide_material_path) {
            Storage::disk('public')->delete($course->guide_material_path);
        }

        $courseTitle = $course->title;
        $course->delete();

        Log::info('Curso eliminado', [
            'course_id' => $course->id,
            'course_title' => $courseTitle,
            'user_id' => Auth::id(),
            'institution_id' => $activeInstitutionId
        ]);

        return redirect()->route('Cursos.index')
            ->with('success', 'Curso "' . $courseTitle . '" eliminado exitosamente.');
    }


    // --- MÉTODOS DE INSCRIPCIÓN (NUEVOS) ---

    /**
     * Inscribe al usuario autenticado en un curso.
     * Responde a una solicitud AJAX.
     */
    public function enroll(Request $request, Course $course): JsonResponse
    {
        $user = Auth::user();

        // 1. Autorización: ¿Puede el usuario ver este curso?
        //    Usamos la policy 'view' que ya definimos.
        try {
            $this->authorize('view', $course);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para inscribirte en este curso.'
            ], 403);
        }

        // 2. Lógica de inscripción
        // syncWithoutDetaching previene duplicados si ya está inscrito
        $user->courses()->syncWithoutDetaching($course->id);

        Log::info('Usuario inscrito en curso', [
            'user_id' => $user->id,
            'course_id' => $course->id
        ]);

        return response()->json([
            'success' => true,
            'message' => '¡Inscripción exitosa!'
        ]);
    }

    /**
     * Da de baja al usuario autenticado de un curso.
     * Responde a una solicitud AJAX.
     */
    public function unenroll(Request $request, Course $course): JsonResponse
    {
        $user = Auth::user();

        // 1. Lógica de desinscripción
        // detach() simplemente quita la relación.
        $user->courses()->detach($course->id);

        Log::info('Usuario dado de baja de curso', [
            'user_id' => $user->id,
            'course_id' => $course->id
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Has sido dado de baja del curso.'
        ]);
    }

    /**
     * ¿Puede ver/descargar los certificados de las personas de este curso?
     * Master y Gerente de Talento Humano (consulta): todos. Docente y Gerente de Capacitación: sus cursos.
     */
    private function puedeVerCertificadosDe(Course $course): bool
    {
        $user = Auth::user();
        if (! $course->isAvailableIn(session('active_institution_id'))) {
            return false;
        }
        if ($user->hasAnyActiveRole(['master', 'gerente_th']) || $user->can('update', $course)) {
            return true;
        }
        return $user->hasActiveRole('gerente_capacitacion') && (int) $course->instructor_id === (int) $user->id;
    }

    /** Descarga el certificado de presencial o híbrido si la persona ya aprobó. */
    private function descargarCertificado(Course $course, $user, string $volver)
    {
        $estado = \App\Services\Certificados::estado($course, $user);

        if (! $estado['aprobado']) {
            $msg = $course->modality === 'hibrida'
                ? 'Aún no aprueba todos los cursos del híbrido (' . $estado['detalle'] . ').'
                : 'Aún no aprueba el curso' . ($estado['detalle'] ? ' (' . $estado['detalle'] . ').' : '.');
            return redirect($volver)->with('error', $msg);
        }

        return \App\Services\Certificados::pdf($course, $user, $estado);
    }

    /** Quien administra o consulta el curso descarga el certificado de un participante que ya aprobó. */
    public function certificadoParticipante(Course $course, \App\Models\Users\User $user)
    {
        abort_unless($this->puedeVerCertificadosDe($course), 403, 'No autorizado.');

        if ($course->modality === 'virtual') {
            $estado = \App\Services\Certificados::estado($course, $user);
            if (! $estado['aprobado']) {
                return redirect()->route('courses.certificates.index')->with('error', 'La persona aún no termina el examen final.');
            }
            return \App\Services\Certificados::pdf($course, $user, $estado);
        }

        $volver = $course->modality === 'presencial'
            ? route('courses.sessions.index', $course)
            : route('courses.certificates.index');
        return $this->descargarCertificado($course, $user, $volver);
    }

    public function showCertificate(Course $course)
    {
        $user = Auth::user();

        // Presencial (mínimo de sesiones) e híbrido (todos sus cursos aprobados)
        if (in_array($course->modality, ['presencial', 'hibrida'], true)) {
            return $this->descargarCertificado($course, $user, route('course.show', $course));
        }

        // 1. Buscar el examen final del curso
        $finalExam = $course->finalExam;

        if (!$finalExam) {
            return redirect()->route('course.show', $course)
                ->with('error', 'Este curso no tiene reconocimiento disponible.');
        }

        // 2. Verificar si el usuario completó ese examen específico
        $completion = $user->completions()
            ->where('completable_type', Activities::class)
            ->where('completable_id', $finalExam->id)
            ->first();

        // 3. Validar (puedes añadir validación de puntaje mínimo aquí si quieres, ej: score >= 60)
        if (!$completion) {
            return redirect()->route('course.show', $course)
                ->with('error', 'Debes completar el examen final para ver tu reconocimiento.');
        }

        // ---------------------------------------------------------
        // 2. PREPARACIÓN DE DATOS
        // ---------------------------------------------------------

        // Formatear fecha elegante: "24 de Noviembre de 2025"
        // Si tu Laravel no está en español, esto ayuda a forzarlo.
        $completionDate = $completion->created_at->locale('es')->isoFormat('D [de] MMMM [de] YYYY');

        $data = [
            'course'           => $course,
            'user'             => $user,
            'score'            => $completion->score,
            'date'             => $completionDate,
            // Datos de la institución (logotipo y nombre) obtenidos de la sesión actual
            'institution_logo' => session('active_institution_logo'),
            'institution_name' => session('active_institution_name'),
        ];

        // ---------------------------------------------------------
        // 3. GENERACIÓN DEL PDF
        // ---------------------------------------------------------

        // Cargamos la vista de diseño que creamos (Cursos.template_v1)
        $pdf = Pdf::loadView('layouts.Cursos.template_v1', $data);

        // Configuramos el papel A4 Horizontal
        $pdf->setPaper('a4', 'landscape');

        // ---------------------------------------------------------
        // 4. DESCARGA
        // ---------------------------------------------------------

        // Creamos un nombre de archivo limpio para evitar caracteres raros
        $filename = 'Reconocimiento_' . Str::slug($course->title) . '_' . Str::slug($user->nombre . ' ' . $user->apellido_paterno) . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * Muestra la lista de certificados obtenidos por el usuario.
     */
    /**
     * Página "Certificados" (menú Cursos).
     *  - Anfitrión / alumno: todos sus cursos con avance, estado y su certificado cuando aprueba.
     *  - Master, Gerente de Capacitación y Docente: certificados emitidos de los cursos que gestionan.
     *  - Gerente de Talento Humano: lo mismo, solo consulta.
     */
    public function myCertificates()
    {
        // Página "Mis Reconocimientos" (reunión 23 nov):
        //  - Anfitrión / alumno: sus cursos con avance, estado y su reconocimiento al aprobar.
        //  - Master, Gerente de Capacitación, Docente (y Gerente de TH, solo consulta):
        //      * Reconocimientos emitidos: una fila por persona; al dar clic se despliegan sus cursos.
        //      * Cursos: estadística por curso (participantes, avance, aprobados, % de aprobación).
        $user = Auth::user();
        $inst = session('active_institution_id');
        $C = \App\Services\Certificados::class;

        $gestiona = $user->hasAnyActiveRole(array_merge($C::ROLES_GESTION, $C::ROLES_CONSULTA));
        $esUniversidad = app(\App\Http\Controllers\Cursos\CourseSessionController::class)
            ->isUniversity(\App\Models\Users\Institution::find((int) $inst));

        $misCursos = collect();
        $personas = collect();
        $cursosStats = collect();

        if (! $gestiona) {
            $misCursos = $C::cursosDe($user, $inst)->map(fn ($c) => ['curso' => $c] + $C::estado($c, $user));
        } else {
            $cursosGestion = $C::cursosQueGestiona($user, $inst);
            $cursosStats = $C::estadisticaCursos($cursosGestion);

            // Reconocimientos emitidos agrupados por persona
            $emitidos = $cursosStats->flatMap(fn ($c) => $c['filas']
                ->where('aprobado', true)
                ->map(fn ($f) => $f + ['curso' => $c['curso']]));
            $perfiles = $C::perfiles($emitidos->pluck('persona'), $esUniversidad);
            $personas = $emitidos->groupBy(fn ($r) => $r['persona']->id)->map(function ($grupo) use ($perfiles, $C) {
                $persona = $grupo->first()['persona'];
                return [
                    'persona' => $persona,
                    'nombre'  => $C::nombre($persona),
                    'perfil'  => $perfiles[$persona->id] ?? ['area' => '—', 'puesto' => '—'],
                    'cursos'  => $grupo->sortByDesc(fn ($r) => optional($r['fecha'])->timestamp ?? 0)->values(),
                ];
            })->sortBy(fn ($p) => mb_strtolower($p['nombre']))->values();
        }

        $tab = request('tab') === 'cursos' ? 'cursos' : 'emitidos';

        return view('layouts.Cursos.certificates_list', compact('misCursos', 'personas', 'cursosStats', 'gestiona', 'esUniversidad', 'tab'));
    }

    /**
 * Mostrar lista de asistencia del curso
 */
/**
 * Mostrar lista de asistencia
 */
public function attendance(Course $course)
{
    $activeInstitutionId = session('active_institution_id');

    if (! $course->isAvailableIn($activeInstitutionId)) {
        abort(403, 'No puedes ver la asistencia de cursos de otra institución.');
    }

    $this->authorize('update', $course);

    // ✅ Obtener todos los períodos del curso
    $periods = $course->periods()->orderBy('start_date', 'desc')->get();

    // Obtener asistencias con información del período
    $attendances = $course->users()
        ->withPivot(['started_at', 'completed_at', 'progress', 'period_id'])
        ->orderBy('course_user.started_at', 'desc')
        ->get()
        ->map(function ($user) use ($course) {
            $finalExam = $course->finalExam;
            $finalScore = null;
            $completedAt = null;

            if ($finalExam) {
                $completion = $user->completions()
                    ->where('completable_type', Activities::class)
                    ->where('completable_id', $finalExam->id)
                    ->first();

                if ($completion) {
                    $finalScore = $completion->score;
                    $completedAt = $completion->created_at;
                }
            }

            // ✅ Si completó el examen final, progreso = 100%
            $progress = $finalScore !== null ? 100 : $user->pivot->progress;
            $status = $finalScore !== null ? 'Completado' : 'En progreso';

            // ✅ Obtener nombre del período
            $periodName = null;
            if ($user->pivot->period_id) {
                $period = CoursePeriod::find($user->pivot->period_id);
                $periodName = $period ? $period->name : null;
            }

            return [
                'id' => $user->id,
                'nombre' => $user->nombre . ' ' . $user->apellido_paterno . ' ' . $user->apellido_materno,
                'email' => $user->email,
                'started_at' => $user->pivot->started_at,
                'completed_at' => $completedAt,
                'progress' => $progress,
                'final_score' => $finalScore,
                'status' => $status,
                'period_id' => $user->pivot->period_id,
                'period_name' => $periodName
            ];
        });

    return view('layouts.Cursos.attendance', compact('course', 'attendances', 'periods'));
}

/**
 * Guardar progreso del usuario en el curso
 */
public function saveProgress(Request $request, Course $course)
{
    $user = Auth::user();

    if (!$user) {
        return response()->json(['success' => false, 'message' => 'No autenticado'], 401);
    }

    $validated = $request->validate([
        'progress' => 'required|numeric|min:0|max:100'
    ]);

    // Obtener progreso actual
    $pivotRow = $user->courses()->where('course_id', $course->id)->first();
    $currentProgress = $pivotRow ? $pivotRow->pivot->progress : 0;

    if ($validated['progress'] > $currentProgress) {
    $user->courses()->updateExistingPivot($course->id, [
        'progress' => $validated['progress'] // ✅ SOLO progreso, nada más
    ]);

        return response()->json([
            'success' => true,
            'progress' => $validated['progress']
        ]);
    }

    return response()->json([
        'success' => true,
        'progress' => $currentProgress,
        'message' => 'Progreso no actualizado (ya estaba más avanzado)'
    ]);
}

/**
 * Exportar lista de asistencia a PDF
 */
/**
 * Exportar lista de asistencia a PDF
 */
/**
 * Exportar lista de asistencia a PDF con filtros
 */
public function exportAttendancePDF(Request $request, Course $course)
{
    $activeInstitutionId = session('active_institution_id');

    if (! $course->isAvailableIn($activeInstitutionId)) {
        abort(403, 'No puedes ver la asistencia de cursos de otra institución.');
    }

    $this->authorize('update', $course);

    // ✅ Obtener filtros de la URL
    $searchName = $request->input('search');
    $filterDate = $request->input('date');
    $filterPeriod = $request->input('period');

    // Obtener asistencias
    $attendances = $course->users()
        ->withPivot(['started_at', 'completed_at', 'progress', 'period_id'])
        ->orderBy('course_user.started_at', 'desc')
        ->get()
        ->map(function ($user) use ($course) {
            $finalExam = $course->finalExam;
            $finalScore = null;
            $fechaFin = null;

            if ($finalExam) {
                $completion = $user->completions()
                    ->where('completable_type', Activities::class)
                    ->where('completable_id', $finalExam->id)
                    ->first();

                if ($completion) {
                    $finalScore = $completion->score;
                    $fechaFin = $completion->created_at->format('d/m/Y H:i');
                }
            }

            $progress = $finalScore !== null ? 100 : $user->pivot->progress;
            $status = $finalScore !== null ? 'Completado' : 'En progreso';

            return [
                'nombre' => $user->nombre . ' ' . $user->apellido_paterno . ' ' . $user->apellido_materno,
                'puesto' => $user->workstation?->name ?? 'N/A',
                'rfc' => $user->RFC ?? 'N/A',
                'inicio' => $user->pivot->started_at ? \Carbon\Carbon::parse($user->pivot->started_at)->format('d/m/Y H:i') : null,
                'fin' => $fechaFin,
                'started_at' => $user->pivot->started_at,
                'progress' => $progress,
                'final_score' => $finalScore,
                'status' => $status,
                'period_id' => $user->pivot->period_id
            ];
        });

    // ✅ APLICAR FILTROS
    if ($searchName) {
        $attendances = $attendances->filter(function ($attendance) use ($searchName) {
            return stripos($attendance['nombre'], $searchName) !== false;
        });
    }

    if ($filterDate) {
        $attendances = $attendances->filter(function ($attendance) use ($filterDate) {
            if (!$attendance['started_at']) return false;
            $startDate = \Carbon\Carbon::parse($attendance['started_at'])->format('Y-m-d');
            return $startDate === $filterDate;
        });
    }

    if ($filterPeriod) {
        $attendances = $attendances->filter(function ($attendance) use ($filterPeriod) {
            return $attendance['period_id'] == $filterPeriod;
        });
    }

    // ✅ Reindexar después de filtrar
    $attendances = $attendances->values();

    $data = [
        'course' => $course,
        'attendances' => $attendances,
        'instructor' => $course->instructor->nombre . ' ' . $course->instructor->apellido_paterno,
        'institution_logo' => session('active_institution_logo'),
        'institution_name' => session('active_institution_name'),
        'fecha_inicio' => $attendances->whereNotNull('started_at')->min('started_at') ? \Carbon\Carbon::parse($attendances->whereNotNull('started_at')->min('started_at'))->format('d/m/Y') : 'N/A',
        'hora_inicio' => $attendances->whereNotNull('started_at')->min('started_at') ? \Carbon\Carbon::parse($attendances->whereNotNull('started_at')->min('started_at'))->format('H:i') : 'N/A',
        'fecha_fin' => now()->format('d/m/Y'),
        'hora_fin' => now()->format('H:i')
    ];

    $pdf = Pdf::loadView('layouts.Cursos.attendance_pdf', $data);
    $pdf->setPaper('a4', 'portrait');

    $filename = 'Lista_Asistencia_' . str_replace(' ', '_', $course->title) . '.pdf';
    return $pdf->download($filename);
}

}
