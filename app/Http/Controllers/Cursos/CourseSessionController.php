<?php

namespace App\Http\Controllers\Cursos;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Cursos\Course;
use App\Models\Cursos\CourseSession;
use App\Models\Users\Department;
use App\Models\Users\Institution;
use Carbon\Carbon;
use App\Models\Group;
use App\Models\Users\User;
use App\Services\ExternalApiService;
use Illuminate\Support\Facades\DB;

class CourseSessionController extends Controller
{
    public function index(Course $course)
    {
        if (!in_array($course->modality, ['presencial', 'hibrida'])) {
            abort(403, 'Este curso no permite gestión de horarios');
        }

        // Primero las sesiones del curso (1, 2, 3…) y después los horarios extra por fecha
        $sessions = $course->sessions()
            ->orderByRaw('session_number IS NULL')
            ->orderBy('session_number')
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();
        $departments = Department::where('institution_id', session('active_institution_id'))->get();
        $groups = $course->groups;
        $users = User::where('institution_id', session('active_institution_id'))->get();

        return view('layouts.Cursos.sessions.index', compact(
            'course',
            'sessions',
            'departments',
            'groups',
            'users'
        ));
    }

    public function assignGroup(Request $request)
    {
        $session = CourseSession::findOrFail($request->session_id);
        $session->groups()->syncWithoutDetaching([$request->group_id]);

        return back()->with('success', 'Grupo asignado');
    }

    public function destroy($courseId, $sessionId)
    {
        $session = CourseSession::where('course_id', $courseId)
            ->where('id', $sessionId)
            ->firstOrFail();

        $numero = $session->session_number;
        $course = $session->course;

        DB::transaction(function () use ($session, $numero, $course) {
            $session->delete();

            // Si era una sesión del curso: se recorren las siguientes y baja el número de sesiones
            if ($numero && $course) {
                $course->sessions()->where('session_number', '>', $numero)->orderBy('session_number')->get()
                    ->each(fn ($s) => $s->update(['session_number' => $s->session_number - 1]));

                if ($course->sessions_count) {
                    $nuevo = max(0, (int) $course->sessions_count - 1);
                    $course->update([
                        'sessions_count' => $nuevo ?: null,
                        'min_sessions'   => $course->min_sessions ? min((int) $course->min_sessions, max($nuevo, 1)) : $course->min_sessions,
                    ]);
                }
            }
        });

        return back()->with('success', $numero ? 'Sesión ' . $numero . ' eliminada; las siguientes se recorrieron.' : 'Horario eliminado correctamente');
    }

    public function toggle(Course $course, CourseSession $session)
    {
        if (! $session->tieneHorario()) {
            return back()->withErrors(['error' => 'Primero edita la sesión ' . $session->session_number . ' para ponerle fecha y hora.']);
        }

        $session->attendance_enabled = !$session->attendance_enabled;
        $session->save();

        // (Se quitó la actualización de courses.active: esa columna no existe en la tabla de cursos)

        return back()->with('success', $session->attendance_enabled
            ? 'Asistencia activada: ya se puede escanear el QR en este horario.'
            : 'Asistencia desactivada para este horario.');
    }

    public function update(Request $request, Course $course, CourseSession $session)
    {
        if ($session->course_id !== $course->id) {
            abort(404);
        }

        $request->validate([
            'date' => 'required|date',
            'start_time' => 'required',
            'end_time' => 'required',
            'instructor_name' => 'required|string|max:255',
        ]);

        $start = Carbon::parse($request->start_time);
        $end = Carbon::parse($request->end_time);

        if ($end <= $start) {
            return back()->withErrors(['error' => 'La hora fin debe ser mayor a la hora inicio'])->withInput();
        }

        $expectedEnd = $start->copy()->addHours($course->hours);

        if (!$end->equalTo($expectedEnd)) {
            return back()->withErrors(['error' => 'La hora fin debe ser exactamente ' . $expectedEnd->format('H:i')])->withInput();
        }

        $session->update([
            'date' => $request->date,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'instructor_name' => $request->instructor_name,
        ]);

        return back()->with('success', $session->esSesion()
            ? 'Sesión ' . $session->session_number . ' guardada correctamente'
            : 'Horario actualizado correctamente');
    }

    public function store(Request $request, Course $course)
    {
        $request->validate([
            'date' => 'required|date',
            'start_time' => 'required',
            'end_time' => 'required',
            'instructor_name' => 'required|string|max:255',
        ]);

        $start = Carbon::parse($request->start_time);
        $end = Carbon::parse($request->end_time);

        if ($end <= $start) {
            return back()->withErrors(['error' => 'La hora fin debe ser mayor a la hora inicio'])->withInput();
        }

        $expectedEnd = $start->copy()->addHours($course->hours);

        if (!$end->equalTo($expectedEnd)) {
            return back()->withErrors(['error' => 'La hora fin debe ser exactamente ' . $expectedEnd->format('H:i')])->withInput();
        }

        CourseSession::create([
            'course_id' => $course->id,
            'date' => $request->date,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'instructor_name' => $request->instructor_name,
            'attendance_enabled' => false,

        ]);

        return back()->with('success', 'Horario creado correctamente');
    }

    private const UNIVERSITY_NAME = 'Universidad Mundo Imperial';

    /** ¿La institución es una universidad? */
    public function isUniversity(?Institution $institution): bool
    {
        return $institution && ((bool) ($institution->is_universidad ?? false) || $institution->name === self::UNIVERSITY_NAME);
    }

    /**
     * Guarda el grupo de un horario presencial: unidad, filtros elegidos,
     * lista de participantes, tipo y mínimo/máximo. La lista se reemplaza
     * con lo que viene seleccionado.
     */
    public function storeGroup(Request $request)
    {
        $data = $request->validate([
            'session_id'       => 'required|exists:course_sessions,id',
            'institution_id'   => 'nullable|integer|exists:institutions,id',
            'selections'       => 'nullable|array',
            'selections.*'     => 'array',
            'selections.*.*'   => 'integer',
            'departments'      => 'nullable|array',
            'departments.*'    => 'integer|exists:departments,id',
            'workstations'     => 'nullable|array',
            'workstations.*'   => 'integer|exists:workstations,id',
            'users'            => 'nullable|array',
            'users.*'          => 'integer|exists:users,id',
            'type'             => 'nullable|in:abierto,cerrado',
            'min_participants' => 'nullable|integer|min:1',
            'max_participants' => 'nullable|integer|min:1|gte:min_participants',
            'apply_to'         => 'nullable|array',
            'apply_to.*'       => 'integer|exists:course_sessions,id',
        ], [
            'max_participants.gte' => 'El máximo de participantes debe ser mayor o igual al mínimo.',
        ]);

        $session = CourseSession::findOrFail($data['session_id']);
        $institutionId = (int) ($data['institution_id'] ?? session('active_institution_id'));

        $selections = collect($data['selections'] ?? [])
            ->only(['abierto', 'institutions', 'departments', 'workstations', 'classifications', 'careers', 'materias'])
            ->map(fn ($ids) => array_values(array_unique(array_map('intval', $ids))))
            ->all();

        // Compatibilidad: departamentos/puestos también pueden venir sueltos
        $departments = $data['departments'] ?? ($selections['departments'] ?? []);
        $workstations = $data['workstations'] ?? ($selections['workstations'] ?? []);

        $attributes = [
            'type'             => $data['type'] ?? 'abierto',
            'min_participants' => $data['min_participants'] ?? null,
            'max_participants' => $data['max_participants'] ?? null,
            'institution_id'   => $institutionId,
            'filters'          => $selections ?: null,
        ];

        // También se puede aplicar la misma lista a otras sesiones del mismo curso
        $otras = CourseSession::whereIn('id', $data['apply_to'] ?? [])
            ->where('course_id', $session->course_id)
            ->where('id', '!=', $session->id)
            ->get();

        $group = DB::transaction(function () use ($session, $otras, $attributes, $departments, $workstations, $data) {
            $group = $this->guardarGrupo($session, $attributes, $departments, $workstations, $data['users'] ?? []);
            // Cada sesión guarda su propia copia: después se puede ajustar una sin mover las demás
            foreach ($otras as $otra) {
                $this->guardarGrupo($otra, $attributes, $departments, $workstations, $data['users'] ?? []);
            }
            return $group;
        });

        $message = 'Grupo guardado: ' . $group->participants()->count() . ' participante(s)'
            . ($otras->count() ? ', también en ' . $otras->count() . ' sesión(es) más.' : '.');

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    /** Crea o actualiza el grupo (lista de participantes) de un horario. */
    private function guardarGrupo(CourseSession $session, array $attributes, array $departments, array $workstations, array $users): Group
    {
        $group = $session->groups()->first();

        if ($group) {
            $group->update($attributes);
        } else {
            $group = Group::create($attributes);
            $group->sessions()->attach($session->id);
        }

        $group->departments()->sync(Department::whereIn('id', $departments)->pluck('id'));
        $group->workstations()->sync(\App\Models\Users\Workstation::whereIn('id', $workstations)->pluck('id'));
        $group->participants()->sync($users);

        return $group;
    }

    /**
     * Catálogo para la ventana "Lista de participantes" de un horario.
     *  - Propiedad:   Departamentos → Puestos → Anfitriones
     *  - Universidad: Clasificaciones → Carreras → Materias → Alumnos
     * Solo aparece lo registrado en la unidad elegida. También regresa lo
     * que ya tiene guardado el grupo del horario.
     */
    public function participantsCatalog(Request $request, CourseSession $session)
    {
        $group = $session->groups()->with(['departments:id', 'workstations:id', 'participants:id'])->first();

        $catalog = $this->buildCatalog(
            (int) $request->query('institution_id') ?: null,
            $group->institution_id ?? null
        );

        $savedSelections = $group ? ($group->filters ?: [
            'departments'  => $group->departments->pluck('id')->all(),
            'workstations' => $group->workstations->pluck('id')->all(),
        ]) : [];

        $catalog['group'] = $group ? [
            'institution_id'   => $group->institution_id,
            'type'             => $group->type,
            'min_participants' => $group->min_participants,
            'max_participants' => $group->max_participants,
            'selections'       => $savedSelections,
            'participants'     => $group->participants->pluck('id'),
        ] : null;

        return response()->json($catalog);
    }

    /**
     * Arma el catálogo de la ventana "Lista de participantes". Lo usan Horarios
     * (presencial/híbrido) y Periodos (virtual), para que todo funcione igual.
     */
    public function buildCatalog(?int $requestedInstitutionId = null, ?int $savedInstitutionId = null): array
    {
        $user = auth()->user();
        $activeId = (int) session('active_institution_id');
        $active = Institution::find($activeId);
        $universityMode = $this->isUniversity($active);

        // Unidades del mismo tipo (propiedades o universidades) a las que tiene acceso
        $accessIds = ($user ? $user->institutions()->pluck('institutions.id') : collect())->push($activeId)->unique();
        $units = Institution::whereIn('id', $accessIds)->orderBy('name')->get()
            ->filter(fn ($i) => $this->isUniversity($i) === $universityMode)
            ->values();

        $institutionId = (int) ($requestedInstitutionId ?: $savedInstitutionId ?: $activeId);
        if (! $units->contains('id', $institutionId) && $units->isNotEmpty()) {
            $institutionId = $units->first()->id;
        }

        // Propiedades: si tiene acceso a varias, se eligen una o varias como primer nivel
        $multiUnit = ! $universityMode && $units->count() > 1;

        [$levels, $people, $peopleTitle] = $universityMode
            ? $this->universityCatalog($institutionId)
            : ($multiUnit ? $this->multiPropertyCatalog($units) : $this->propertyCatalog($institutionId));

        return [
            'multi_unit'     => $multiUnit,
            'preselect'      => $multiUnit ? ['institutions' => [$institutionId]] : [],
            'mode'           => $universityMode ? 'university' : 'property',
            'unit_label'     => $universityMode ? 'Universidad' : 'Propiedad',
            'people_title'   => $peopleTitle,
            'properties'     => $units->map(fn ($i) => ['id' => $i->id, 'name' => $i->name])->values(),
            'institution_id' => $institutionId,
            'levels'         => $levels,
            'people'         => $people,
        ];
    }

    /**
     * Varias propiedades: Propiedades → Departamentos (agrupados por propiedad) → Puestos → Anfitriones.
     * Junta el catálogo de cada propiedad a la que el usuario tiene acceso.
     */
    private function multiPropertyCatalog($units): array
    {
        $deptItems = []; $wsItems = []; $hosts = [];
        $seenDept = []; $seenWs = []; $seenHost = [];

        foreach ($units as $unit) {
            [$levels, $people] = $this->propertyCatalog($unit->id);

            foreach ($levels[0]['items'] as $d) {
                if (isset($seenDept[$d['id']])) continue;          // un depto compartido se queda en la primera propiedad
                $seenDept[$d['id']] = $unit->id;
                $deptItems[] = ['id' => $d['id'], 'name' => $d['name'], 'parent' => $unit->id];
            }
            foreach ($levels[1]['items'] as $w) {
                if (isset($seenWs[$w['id']])) continue;
                $seenWs[$w['id']] = true;
                $wsItems[] = $w;
            }
            foreach ($people as $h) {
                if (isset($seenHost[$h['id']])) continue;
                $seenHost[$h['id']] = true;
                $deptId = $h['links']['departments'][0] ?? null;
                $h['links']['institutions'] = [$seenDept[$deptId] ?? $unit->id];
                $hosts[] = $h;
            }
        }

        $levels = [
            ['key' => 'institutions', 'title' => 'Propiedades', 'empty' => 'No tienes propiedades asignadas.',
             'items' => $units->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'parent' => null])->values()],
            ['key' => 'departments', 'title' => 'Departamentos', 'empty' => 'Las propiedades elegidas no tienen departamentos registrados (Ajustes → Departamentos).',
             'items' => $deptItems],
            ['key' => 'workstations', 'title' => 'Puestos', 'empty' => 'Los departamentos elegidos no tienen puestos registrados.',
             'items' => $wsItems],
        ];

        return [$levels, collect($hosts)->values(), 'Anfitriones'];
    }

    /** Propiedad: departamentos creados en ella → sus puestos → anfitriones con esos puestos (sin Master). */
    private function propertyCatalog(int $institutionId): array
    {
        $departments = Department::query()
            ->where(function ($q) use ($institutionId) {
                $q->where('institution_id', $institutionId)
                  ->orWhereHas('institutions', fn ($i) => $i->where('institutions.id', $institutionId));
            })
            ->with(['workstations' => fn ($q) => $q->orderBy('name')->select('id', 'name', 'department_id')])
            ->orderBy('name')
            ->get(['id', 'name']);

        $wsName = [];
        $workstations = [];
        foreach ($departments as $d) {
            foreach ($d->workstations as $w) {
                $wsName[$w->id] = $w->name;
                $workstations[] = ['id' => $w->id, 'name' => $w->name, 'parent' => $d->id];
            }
        }

        $hosts = User::query()
            ->where(function ($q) use ($institutionId) {
                $q->where('institution_id', $institutionId)
                  ->orWhereHas('institutions', fn ($i) => $i->where('institutions.id', $institutionId));
            })
            ->whereIn('department_id', $departments->pluck('id'))
            ->whereNotNull('workstation_id')
            ->whereDoesntHave('roles', fn ($q) => $q->whereRaw('LOWER(roles.name) = ?', ['master']))
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'apellido_paterno', 'apellido_materno', 'RFC', 'department_id', 'workstation_id'])
            ->map(fn ($h) => [
                'id'    => $h->id,
                'name'  => trim("{$h->nombre} {$h->apellido_paterno} {$h->apellido_materno}"),
                'sub'   => trim(($wsName[$h->workstation_id] ?? '') . ' · ' . ($h->RFC ?: 'Sin RFC'), ' ·'),
                'links' => ['departments' => [$h->department_id], 'workstations' => [$h->workstation_id]],
            ])
            ->values();

        $levels = [
            ['key' => 'departments', 'title' => 'Departamentos', 'empty' => 'Esta propiedad no tiene departamentos registrados (Ajustes → Departamentos).',
             'items' => $departments->map(fn ($d) => ['id' => $d->id, 'name' => $d->name, 'parent' => null])->values()],
            ['key' => 'workstations', 'title' => 'Puestos', 'empty' => 'Los departamentos elegidos no tienen puestos registrados.',
             'items' => $workstations],
        ];

        return [$levels, $hosts, 'Anfitriones'];
    }

    /** Universidad: clasificaciones → carreras → materias → alumnos de esas carreras/materias. */
    private function universityCatalog(int $institutionId): array
    {
        $classifications = \App\Models\Users\CareerClassification::where('institution_id', $institutionId)
            ->orderBy('name')->get(['id', 'name']);

        $careers = \App\Models\Users\Career::where('institution_id', $institutionId)
            ->orderBy('name')->get(['id', 'name', 'career_classification_id']);

        // Carreras sin clasificación: se agrupan en "Sin clasificación" (id 0)
        $classificationItems = $classifications->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'parent' => null]);
        if ($careers->contains(fn ($c) => empty($c->career_classification_id))) {
            $classificationItems->push(['id' => 0, 'name' => 'Sin clasificación', 'parent' => null]);
        }
        $classOf = $careers->mapWithKeys(fn ($c) => [$c->id => (int) ($c->career_classification_id ?: 0)]);

        $materias = \App\Models\AdmonCont\Materia::whereIn('career_id', $careers->pluck('id'))
            ->orderBy('nombre')->get(['id', 'nombre', 'career_id']);

        // Alumnos (rol estudiante) cuya carrera está en la universidad
        $students = User::query()
            ->whereHas('roles', fn ($q) => $q->where('roles.name', 'estudiante'))
            ->join('academic_profiles', 'academic_profiles.user_id', '=', 'users.id')
            ->whereIn('academic_profiles.career_id', $careers->pluck('id'))
            ->orderBy('users.nombre')
            ->get(['users.id', 'users.nombre', 'users.apellido_paterno', 'users.apellido_materno', 'users.RFC', 'academic_profiles.career_id']);

        // Materias en las que cada alumno está inscrito (clases → alumnos)
        $materiasByStudent = DB::table('horario_clase_user')
            ->join('horario_clases', 'horario_clases.id', '=', 'horario_clase_user.horario_clase_id')
            ->whereIn('horario_clase_user.user_id', $students->pluck('id'))
            ->whereIn('horario_clases.materia_id', $materias->pluck('id'))
            ->get(['horario_clase_user.user_id', 'horario_clases.materia_id'])
            ->groupBy('user_id')
            ->map(fn ($rows) => $rows->pluck('materia_id')->unique()->values()->all());

        $careerName = $careers->pluck('name', 'id');

        $people = $students->map(fn ($u) => [
            'id'    => $u->id,
            'name'  => trim("{$u->nombre} {$u->apellido_paterno} {$u->apellido_materno}"),
            'sub'   => trim(($careerName[$u->career_id] ?? '') . ' · ' . ($u->RFC ?: 'Sin matrícula/RFC'), ' ·'),
            'links' => [
                'classifications' => [$classOf[$u->career_id] ?? 0],
                'careers'         => [(int) $u->career_id],
                // Si el alumno aún no está inscrito en clases, se filtra solo por carrera
                'materias'        => $materiasByStudent[$u->id] ?? [],
            ],
        ])->values();

        $levels = [
            ['key' => 'classifications', 'title' => 'Clasificaciones', 'empty' => 'La universidad no tiene clasificaciones registradas.',
             'items' => $classificationItems->values()],
            ['key' => 'careers', 'title' => 'Carreras', 'empty' => 'Las clasificaciones elegidas no tienen carreras.',
             'items' => $careers->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'parent' => (int) ($c->career_classification_id ?: 0)])->values()],
            ['key' => 'materias', 'title' => 'Materias', 'empty' => 'Las carreras elegidas no tienen materias.',
             'items' => $materias->map(fn ($m) => ['id' => $m->id, 'name' => $m->nombre, 'parent' => $m->career_id])->values()],
        ];

        return [$levels, $people, 'Alumnos'];
    }

    public function getGroupData($id)
    {
        $session = CourseSession::with(['groups.departments', 'groups.workstations'])->find($id);

        if (!$session || $session->groups->isEmpty()) {
            return response()->json([]);
        }

        $group = $session->groups->first();

        return response()->json([
            'departments' => $group->departments,
            'workstations' => $group->workstations,
        ]);
    }

public function groups($session)
{
    $session = CourseSession::findOrFail($session);

    $institutionId = session('active_institution_id');

    // =========================
    // DEPARTAMENTOS SOLO
    // DE LA UNIDAD ACTIVA
    // =========================
    $departments = Department::with('workstations')

        ->where('institution_id', $institutionId)

        ->get();

    // =========================
    // ANFITRIONES
    // SOLO DE ESA UNIDAD
    // =========================
    $hosts = User::where('institution_id', $institutionId)

        ->whereHas('roles', function($q) {

            $q->where('name', 'anfitrion');
        })

        ->get();

    $group = $session->groups()->first();

    return view('groups.index', [

        'session' => $session,

        'departments' => $departments,

        'hosts' => $hosts,

        'selectedDepartments' => $group
            ? $group->departments->pluck('id')->toArray()
            : [],

        'selectedWorkstations' => $group
            ? $group->workstations->pluck('id')->toArray()
            : [],

        'selectedHosts' => $group && method_exists($group, 'hosts')
            ? $group->hosts->pluck('id')->toArray()
            : [],
    ]);
}
public function storeQrAttendance(Request $request, CourseSession $session)
{
    $request->validate([
        'rfc' => 'required|string',
    ]);

    $rfc = strtoupper(trim($request->rfc));
    $now = now();

    DB::table('course_session_attendances')->updateOrInsert(
        [
            'course_session_id' => $session->id,
            'rfc' => $rfc,
        ],
        [
            'attended_at' => $now,
            'updated_at' => $now,
            'created_at' => $now,
        ]
    );

    return response()->json([
        'success' => true,
        'message' => 'Asistencia registrada correctamente',
        'attended_at' => $now->format('H:i:s'),
        'attended_date' => $now->format('d/m/Y'),
        'attended_full' => $now->format('d/m/Y H:i'),
    ]);
}

/**
 * Panel lateral "Asignar Usuarios" (botón verde de Horarios, igual que en virtual).
 * Lista los anfitriones/alumnos de la unidad con la marca de si ya están asignados al horario.
 */
public function sessionUsers(CourseSession $session)
{
    $group = $session->groups()->with('participants:id')->first();
    $catalog = $this->buildCatalog(null, $group->institution_id ?? null);
    $assigned = $group ? $group->participants->pluck('id')->map(fn ($id) => (int) $id)->all() : [];

    return response()->json([
        'success'            => true,
        'attendance_enabled' => (bool) $session->attendance_enabled,
        'users'              => $this->usersForPanel($catalog['people'], $assigned),
    ]);
}

/** Lista para el panel "Asignar Usuarios": asignados primero. */
public function usersForPanel($people, array $assigned)
{
    return collect($people)->map(fn ($p) => [
        'id'       => $p['id'],
        'nombre'   => $p['name'],
        'detalle'  => $p['sub'],
        'assigned' => in_array((int) $p['id'], $assigned, true),
    ])->sortByDesc('assigned')->values();
}

/** Asigna o quita un usuario del horario (lista de participantes del grupo del horario). */
public function toggleSessionUser(Request $request, CourseSession $session)
{
    $data = $request->validate([
        'user_id'  => 'required|integer|exists:users,id',
        'assigned' => 'required|boolean',
    ]);

    $group = $session->groups()->first();
    if (! $group) {
        $group = Group::create([
            'type'           => 'cerrado',
            'institution_id' => (int) session('active_institution_id'),
        ]);
        $group->sessions()->attach($session->id);
    }

    if ($data['assigned']) {
        $group->participants()->syncWithoutDetaching([$data['user_id']]);
    } else {
        $group->participants()->detach($data['user_id']);
    }

    return response()->json([
        'success' => true,
        'total'   => $group->participants()->count(),
    ]);
}

/**
 * Lista de asistencia de un horario (botón gris de Horarios, se abre en ventana).
 * Regresa: total inscritos, asistieron, % y la lista (primero quienes asistieron).
 */
public function sessionAttendance(CourseSession $session)
{
    $group = $session->groups()->with(['participants.department', 'participants.workstation'])->first();
    $participants = $group ? $group->participants : collect();
    $esUniversidad = $this->isUniversity(Institution::find(($group->institution_id ?? null) ?: (int) session('active_institution_id')));

    $attendanceMap = DB::table('course_session_attendances')
        ->where('course_session_id', $session->id)
        ->get()
        ->keyBy(fn ($a) => strtoupper(trim($a->rfc)));

    $carreraDe = $esUniversidad
        ? DB::table('academic_profiles')
            ->join('careers', 'careers.id', '=', 'academic_profiles.career_id')
            ->whereIn('academic_profiles.user_id', $participants->pluck('id'))
            ->pluck('careers.name', 'academic_profiles.user_id')
        : collect();

    // Progreso de cada persona en todas las sesiones del curso (presencial por sesiones)
    $course = $session->course;
    $reglas = \App\Services\PresencialProgreso::reglas($course);
    $progreso = \App\Services\PresencialProgreso::paraRfcs(
        $course,
        $participants->map(fn ($u) => $u->RFC ?? $u->rfc ?? '')->merge($attendanceMap->keys())
    );

    $rows = $participants->map(function ($u) use ($attendanceMap, $esUniversidad, $carreraDe, $progreso, $reglas, $course) {
        $rfc = strtoupper(trim($u->RFC ?? $u->rfc ?? ''));
        $att = $attendanceMap[$rfc] ?? null;
        $hora = $att && $att->attended_at ? Carbon::parse($att->attended_at) : null;
        return [
            'calificacion'    => $att && ! is_null($att->grade) ? (float) $att->grade : null,
            'sesion_aprobada' => \App\Services\PresencialProgreso::sesionAprobada($att, $reglas['min_calif']),
            'progreso'        => $progreso[$rfc] ?? null,
            'certificado'     => ($progreso[$rfc]['aprobado'] ?? false)
                ? route('courses.certificate.user', [$course, $u->id]) : null,
            'nombre'  => trim("{$u->nombre} {$u->apellido_paterno} {$u->apellido_materno}"),
            'rfc'     => $rfc ?: 'Sin RFC',
            'area'    => $esUniversidad ? ($carreraDe[$u->id] ?? 'Sin carrera') : (optional($u->department)->name ?? 'Sin departamento'),
            'puesto'  => $esUniversidad ? null : (optional($u->workstation)->name ?? 'Sin puesto'),
            'asistio' => (bool) $att,
            'hora'    => $hora ? $hora->format('d/m/Y H:i') : null,
            '_orden'  => $hora ? '0' . $hora->format('YmdHis') : '1' . mb_strtolower(trim("{$u->nombre} {$u->apellido_paterno}")),
        ];
    })->sortBy('_orden')->values()->map(function ($r) { unset($r['_orden']); return $r; });

    // Curso abierto: solo se listan quienes asistieron
    $abierto = $group && ! empty(($group->filters ?? [])['abierto'] ?? null);
    if ($abierto) {
        $rows = $rows->where('asistio', true)->values();
    }

    $total = $rows->count();
    $asistieron = $rows->where('asistio', true)->count();

    // Duración del horario (fin - inicio); una sesión aún vacía no tiene duración
    $duracion = null;
    if ($session->tieneHorario()) {
        $minutos = Carbon::parse($session->start_time)->diffInMinutes(Carbon::parse($session->end_time));
        $duracion = intdiv($minutos, 60) . ' h' . ($minutos % 60 ? ' ' . ($minutos % 60) . ' min' : '');
    }

    $puedeCalificar = in_array(strtolower((string) session('active_role_name')), ['master', 'gerente_capacitacion', 'docente'], true);

    return response()->json([
        'abierto'     => $abierto,
        'duracion'    => $duracion,
        'universidad' => $esUniversidad,
        'total'       => $total,
        'asistieron'  => $asistieron,
        'porcentaje'  => $total ? round($asistieron * 100 / $total, 1) : 0,
        'rows'        => $rows,
        'pdf_url'     => route('groups.export.pdf', $session->id),
        // Sesiones y calificaciones
        'sesion'          => $session->session_number,
        'tiene_horario'   => $session->tieneHorario(),
        'total_sesiones'  => $reglas['total'],
        'min_sesiones'    => $reglas['min_sesiones'],
        'min_calif'       => $reglas['min_calif'],
        'puede_calificar' => $puedeCalificar,
        'calificar_url'   => route('sessions.grades.store', $session->id),
    ]);
}

/**
 * Guarda las calificaciones (0 a 100) de quienes asistieron a un horario/sesión.
 * Recibe: grades = { RFC: calificación | null }
 */
public function saveGrades(Request $request, CourseSession $session)
{
    if (! in_array(strtolower((string) session('active_role_name')), ['master', 'gerente_capacitacion', 'docente'], true)) {
        abort(403, 'No tienes permiso para capturar calificaciones.');
    }

    $data = $request->validate([
        'grades'   => 'required|array',
        'grades.*' => 'nullable|numeric|min:0|max:100',
    ], [
        'grades.*.numeric' => 'Las calificaciones deben ser números.',
        'grades.*.min'     => 'Las calificaciones no pueden ser menores a 0.',
        'grades.*.max'     => 'Las calificaciones no pueden ser mayores a 100.',
    ]);

    $guardadas = 0;
    foreach ($data['grades'] as $rfc => $grade) {
        // Solo se califica a quien asistió (tiene registro de asistencia en este horario)
        $vacia = is_null($grade) || $grade === '';
        $filas = DB::table('course_session_attendances')
            ->where('course_session_id', $session->id)
            ->whereRaw('UPPER(TRIM(rfc)) = ?', [strtoupper(trim((string) $rfc))])
            ->update([
                'grade'      => $vacia ? null : round((float) $grade, 2),
                'updated_at' => now(),
            ]);
        // El mensaje cuenta solo a quienes quedaron con calificación
        $guardadas += $vacia ? 0 : $filas;
    }

    return response()->json([
        'success' => true,
        'message' => 'Calificaciones guardadas (' . $guardadas . ').',
    ]);
}
}
