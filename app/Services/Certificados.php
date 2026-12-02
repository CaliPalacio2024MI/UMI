<?php

namespace App\Services;

use App\Models\Cursos\Activities;
use App\Models\Cursos\Course;
use App\Models\Users\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Reconocimientos (antes "certificados") de los tres tipos de curso.
 * En la plataforma se muestran como "Reconocimiento" (reunión 23 nov); el nombre de la clase se conserva.
 *  - Al aprobar, el avance se muestra al 100 %; la calificación va aparte.
 *
 *  - Virtual: aprobado cuando la persona terminó el examen final (misma regla que ya tenía el curso virtual).
 *  - Presencial: aprobado con el mínimo de sesiones y la calificación mínima (PresencialProgreso).
 *  - Híbrido: aprobado cuando aprobó TODOS los cursos que lo conforman; la calificación y el avance
 *    se ponderan con el % virtual y el % presencial del híbrido.
 */
class Certificados
{
    /** Roles que administran cursos y ven los certificados emitidos. */
    public const ROLES_GESTION = ['master', 'gerente_capacitacion', 'docente'];

    /** Roles de solo consulta (ven los certificados emitidos, sin administrar cursos). */
    public const ROLES_CONSULTA = ['gerente_th'];

    /**
     * Estado de una persona en un curso.
     * @return array{modalidad:string, progreso:int, estado:string, calificacion:?float, aprobado:bool, inicio:?Carbon, fecha:?Carbon, detalle:?string}
     *  inicio = cuándo empezó el curso; fecha = cuándo lo terminó (fecha del reconocimiento).
     */
    public static function estado(Course $course, User $user): array
    {
        return match ($course->modality) {
            'presencial' => self::presencial($course, $user),
            'hibrida'    => self::hibrido($course, $user),
            default      => self::virtual($course, $user),
        };
    }

    private static function virtual(Course $course, User $user): array
    {
        $pivot = DB::table('course_user')->where('course_id', $course->id)->where('user_id', $user->id)->first();
        $examen = $course->finalExam;
        $completion = $examen
            ? $user->completions()->where('completable_type', Activities::class)->where('completable_id', $examen->id)->first()
            : null;

        $aprobado = (bool) $completion;
        $progreso = $aprobado ? 100 : min(100, (int) ($pivot->progress ?? 0));
        $inicio = $pivot && ($progreso > 0 || $pivot->started_at);

        return [
            'modalidad'    => 'virtual',
            'progreso'     => $progreso,
            'estado'       => $aprobado ? 'Aprobado' : ($inicio ? 'En progreso' : 'Sin iniciar'),
            'calificacion' => $completion ? round((float) $completion->score, 1) : null,
            'aprobado'     => $aprobado,
            'inicio'       => ($pivot->started_at ?? $pivot->created_at ?? null) ? Carbon::parse($pivot->started_at ?? $pivot->created_at) : null,
            'fecha'        => $completion?->created_at ? Carbon::parse($completion->created_at) : null,
            'detalle'      => $examen ? null : 'Sin examen final',
            'reprobado'    => false,
        ];
    }

    private static function presencial(Course $course, User $user): array
    {
        $rfc = $user->RFC ?? $user->rfc ?? null;
        $p = PresencialProgreso::paraRfc($course, $rfc);
        $aprobado = (bool) ($p['aprobado'] ?? false);

        // Inicio = primera asistencia registrada en el curso
        $primera = $rfc ? DB::table('course_session_attendances')
            ->whereIn('course_session_id', $course->sessions()->pluck('id'))
            ->whereRaw('UPPER(TRIM(rfc)) = ?', [strtoupper(trim($rfc))])
            ->min('attended_at') : null;

        return [
            'modalidad'    => 'presencial',
            'progreso'     => $aprobado ? 100 : ($p['porcentaje'] ?? 0),
            'estado'       => $p['estado'] ?? 'Sin iniciar',
            'calificacion' => $p['final'] ?? null,
            'aprobado'     => $aprobado,
            'inicio'       => $primera ? Carbon::parse($primera) : null,
            'fecha'        => ! empty($p['ultima']) ? Carbon::parse($p['ultima']) : null,
            'detalle'      => ($p && ! $aprobado) ? "{$p['asistidas']} de {$p['total']} sesiones" : null,
            'reprobado'    => ! $aprobado && self::yaNoAlcanza($course, $rfc),
        ];
    }

    /**
     * Presencial: ya no puede aprobar cuando sus sesiones aprobadas más las que aún faltan
     * (sin asistencia y que no han terminado, o sin horario todavía) no llegan al mínimo.
     */
    private static function yaNoAlcanza(Course $course, ?string $rfc): bool
    {
        $reglas = PresencialProgreso::reglas($course);
        $minimo = (int) ($reglas['min_sesiones'] ?? 0);
        $sesiones = $course->sessions()->get();
        if ($minimo <= 0 || $sesiones->isEmpty()) {
            return false;
        }

        $rfc = strtoupper(trim((string) $rfc));
        $asis = $rfc === '' ? collect() : DB::table('course_session_attendances')
            ->whereIn('course_session_id', $sesiones->pluck('id'))
            ->whereRaw('UPPER(TRIM(rfc)) = ?', [$rfc])
            ->get()->keyBy('course_session_id');

        $aprobadas = 0;
        $faltan = 0;
        foreach ($sesiones as $s) {
            $a = $asis[$s->id] ?? null;
            if ($a) {
                $aprobadas += PresencialProgreso::sesionAprobada($a, $reglas['min_calif'] ?? null) ? 1 : 0;
            } elseif (! $s->date || ! $s->end_time
                || Carbon::parse(Carbon::parse($s->date)->format('Y-m-d') . ' ' . $s->end_time)->isFuture()) {
                $faltan++;
            }
        }

        return $aprobadas + $faltan < $minimo;
    }

    private static function hibrido(Course $course, User $user): array
    {
        $hijos = $course->hybridCourses()->get();
        $estados = $hijos->map(fn (Course $c) => self::estado($c, $user) + ['curso' => $c]);

        [$pv, $pp] = self::ponderacion($course, $estados);
        $prom = fn (string $mod, string $campo) => ($x = $estados->where('modalidad', $mod)) ->isEmpty()
            ? 0 : $x->avg(fn ($e) => (float) ($e[$campo] ?? 0));

        $progreso = (int) round(($prom('virtual', 'progreso') * $pv + $prom('presencial', 'progreso') * $pp) / 100);
        $aprobado = $estados->isNotEmpty() && $estados->every(fn ($e) => $e['aprobado']);
        $calif = $aprobado
            ? round(($prom('virtual', 'calificacion') * $pv + $prom('presencial', 'calificacion') * $pp) / 100, 1)
            : null;
        $hechos = $estados->where('aprobado', true)->count();

        return [
            'modalidad'    => 'hibrida',
            'progreso'     => $aprobado ? 100 : $progreso,
            'estado'       => $aprobado ? 'Aprobado' : ($estados->contains(fn ($e) => $e['estado'] !== 'Sin iniciar') ? 'En progreso' : 'Sin iniciar'),
            'calificacion' => $calif,
            'aprobado'     => $aprobado,
            'inicio'       => $estados->pluck('inicio')->filter()->min(),
            'fecha'        => $aprobado ? $estados->pluck('fecha')->filter()->max() : null,
            'detalle'      => "{$hechos} de {$hijos->count()} cursos aprobados",
            'cursos'       => $estados,
            'reprobado'    => ! $aprobado && $estados->contains(fn ($e) => $e['reprobado'] ?? false),
        ];
    }

    /** % virtual y % presencial (si no se guardó, mitad y mitad; si falta un tipo, el otro vale 100 %). */
    private static function ponderacion(Course $hibrido, Collection $estados): array
    {
        $pv = $hibrido->virtual_percentage;
        $pp = $hibrido->presencial_percentage;
        if (is_null($pv) && is_null($pp)) {
            [$pv, $pp] = [50, 50];
        }
        if (! $estados->contains('modalidad', 'virtual')) {
            return [0, 100];
        }
        if (! $estados->contains('modalidad', 'presencial')) {
            return [100, 0];
        }
        return [(int) $pv, (int) $pp];
    }

    /** Cursos de la unidad activa en los que participa la persona (los tres tipos). */
    public static function cursosDe(User $user, $institutionId): Collection
    {
        $rfc = strtoupper(trim((string) ($user->RFC ?? $user->rfc ?? '')));

        $ids = DB::table('course_user')->where('user_id', $user->id)->pluck('course_id');
        if (Schema::hasTable('period_user')) {
            $ids = $ids->merge(DB::table('period_user')->where('user_id', $user->id)->whereNotNull('course_id')->pluck('course_id'));
        }
        // Presencial: está en el grupo de algún horario o registró asistencia
        $ids = $ids->merge(DB::table('group_participants')
            ->join('group_session', 'group_session.group_id', '=', 'group_participants.group_id')
            ->join('course_sessions', 'course_sessions.id', '=', 'group_session.course_session_id')
            ->where('group_participants.user_id', $user->id)
            ->pluck('course_sessions.course_id'));
        if ($rfc !== '') {
            $ids = $ids->merge(DB::table('course_session_attendances')
                ->join('course_sessions', 'course_sessions.id', '=', 'course_session_attendances.course_session_id')
                ->whereRaw('UPPER(TRIM(course_session_attendances.rfc)) = ?', [$rfc])
                ->pluck('course_sessions.course_id'));
        }
        $ids = $ids->unique()->values();

        // Híbridos que contienen alguno de esos cursos
        $ids = $ids->merge(DB::table('hybrid_course_items')->whereIn('course_id', $ids)->pluck('hybrid_course_id'))->unique();

        return Course::whereIn('id', $ids)->orderBy('title')->get()
            ->filter(fn (Course $c) => $c->isAvailableIn($institutionId))
            ->values();
    }

    /** Personas de un curso (para la lista de certificados emitidos). */
    public static function personasDe(Course $course): Collection
    {
        if ($course->modality === 'hibrida') {
            return $course->hybridCourses()->get()->flatMap(fn ($c) => self::personasDe($c))->unique('id')->values();
        }

        if ($course->modality === 'presencial') {
            $sesiones = $course->sessions()->pluck('id');
            $ids = DB::table('group_session')
                ->join('group_participants', 'group_participants.group_id', '=', 'group_session.group_id')
                ->whereIn('group_session.course_session_id', $sesiones)
                ->pluck('group_participants.user_id');
            $rfcs = DB::table('course_session_attendances')->whereIn('course_session_id', $sesiones)
                ->pluck('rfc')->map(fn ($r) => strtoupper(trim($r)))->filter()->unique();
            $q = User::whereIn('id', $ids);
            if ($rfcs->isNotEmpty()) {
                $q->orWhereIn(DB::raw('UPPER(TRIM(RFC))'), $rfcs);
            }
            return $q->get();
        }

        $ids = DB::table('course_user')->where('course_id', $course->id)->pluck('user_id');
        if (Schema::hasTable('period_user')) {
            $ids = $ids->merge(DB::table('period_user')->where('course_id', $course->id)->whereNotNull('user_id')->pluck('user_id'));
        }
        return User::whereIn('id', $ids->unique())->get();
    }

    /** Cursos cuyos certificados puede ver quien administra o consulta. */
    public static function cursosQueGestiona(User $user, $institutionId): Collection
    {
        $q = Course::query()->orderBy('title');
        // Master y Gerente de Talento Humano (consulta) ven todos; docente y gerente de capacitación, los suyos
        if (! $user->hasAnyActiveRole(['master', 'gerente_th'])) {
            $q->where('instructor_id', $user->id);
        }
        return $q->get()->filter(fn (Course $c) => $c->isAvailableIn($institutionId))->values();
    }

    /**
     * Datos de la persona para la lista de reconocimientos emitidos.
     * Hoteles: departamento y puesto. Universidad: carrera.
     */
    public static function perfiles(Collection $usuarios, bool $esUniversidad): Collection
    {
        $ids = $usuarios->pluck('id')->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }
        if ($esUniversidad) {
            $carreras = Schema::hasTable('academic_profiles') && Schema::hasTable('careers')
                ? DB::table('academic_profiles')->join('careers', 'careers.id', '=', 'academic_profiles.career_id')
                    ->whereIn('academic_profiles.user_id', $ids)->pluck('careers.name', 'academic_profiles.user_id')
                : collect();
            return $ids->mapWithKeys(fn ($id) => [$id => ['area' => $carreras[$id] ?? '—', 'puesto' => null]]);
        }
        $filas = DB::table('users')
            ->leftJoin('departments', 'departments.id', '=', 'users.department_id')
            ->leftJoin('workstations', 'workstations.id', '=', 'users.workstation_id')
            ->whereIn('users.id', $ids)
            ->get(['users.id', 'departments.name as depto', 'workstations.name as puesto']);
        return $filas->mapWithKeys(fn ($f) => [$f->id => ['area' => $f->depto ?: '—', 'puesto' => $f->puesto ?: '—']]);
    }

    /**
     * Estadística por curso (vista del gerente de capacitación / master):
     * participantes, avance promedio, aprobados, no aprobados y % de aprobación.
     * Solo cursos activos (con al menos un participante).
     */
    public static function estadisticaCursos(Collection $cursos): Collection
    {
        return self::resumenCursos($cursos)->filter(fn ($c) => $c['participantes'] > 0)->values();
    }

    /**
     * Igual que estadisticaCursos, pero incluye los cursos que nadie ha tomado
     * (módulo Estadísticas, reunión 1 dic) y cuenta "en progreso" y "sin iniciar".
     */
    public static function resumenCursos(Collection $cursos): Collection
    {
        return $cursos->map(function (Course $curso) {
            $personas = self::personasDe($curso);
            $filas = $personas->map(fn ($p) => ['persona' => $p] + self::estado($curso, $p))
                ->sortBy(fn ($f) => [$f['aprobado'] ? 0 : 1, mb_strtolower(self::nombre($f['persona']))])->values();
            $total = $filas->count();
            $aprobados = $filas->where('aprobado', true)->count();

            return [
                'curso'        => $curso,
                'modalidad'    => $curso->modality === 'presencial' ? 'presencial' : ($curso->modality === 'hibrida' ? 'hibrida' : 'virtual'),
                'participantes'=> $total,
                'aprobados'    => $aprobados,
                'no_aprobados' => $total - $aprobados,
                'en_progreso'  => $filas->where('aprobado', false)->where('estado', '!=', 'Sin iniciar')->count(),
                'sin_iniciar'  => $filas->where('aprobado', false)->where('estado', 'Sin iniciar')->count(),
                'avance'       => $total ? (int) round($filas->avg('progreso')) : 0,
                'porcentaje'   => $total ? (int) round($aprobados * 100 / $total) : 0,
                'filas'        => $filas,
            ];
        })->values();
    }

    public static function nombre(User $u): string
    {
        return trim(preg_replace('/\s+/', ' ', "{$u->nombre} {$u->apellido_paterno} {$u->apellido_materno}"));
    }

    /** PDF del certificado (mismo diseño para los tres tipos). */
    public static function pdf(Course $course, User $user, array $estado)
    {
        $fecha = $estado['fecha'] ?? now();

        return Pdf::loadView('layouts.Cursos.template_v1', [
            'course'           => $course,
            'user'             => $user,
            'score'            => $estado['calificacion'] ?? 100,
            'date'             => Carbon::parse($fecha)->locale('es')->isoFormat('D [de] MMMM [de] YYYY'),
            'institution_logo' => session('active_institution_logo'),
            'institution_name' => session('active_institution_name'),
        ])->setPaper('a4', 'landscape')
          ->download('Reconocimiento_' . Str::slug($course->title) . '_' . Str::slug(self::nombre($user)) . '.pdf');
    }
}
