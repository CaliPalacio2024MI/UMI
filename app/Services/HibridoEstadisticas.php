<?php

namespace App\Services;

use App\Models\Cursos\Course;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Estadísticas de un curso híbrido (reunión 13 nov).
 *
 *  - Por cada curso que lo conforma: quién está inscrito, si ya asistió/inició, estado,
 *    calificación y progreso (virtual: avance del curso; presencial: sesiones asistidas).
 *  - General: todas las personas con su progreso en cada curso y el avance final ponderado
 *    (promedio virtual × % virtual + promedio presencial × % presencial).
 *  - Filtro de fechas: virtual por periodo (o fecha de inicio); presencial por fecha de la sesión.
 *
 * Las personas se juntan por RFC (igual que la asistencia por QR); si no tienen RFC, por id.
 */
class HibridoEstadisticas
{
    public static function calcular(Course $hibrido, ?Carbon $desde = null, ?Carbon $hasta = null, bool $esUniversidad = false): array
    {
        $cursos = $hibrido->hybridCourses()->orderBy('title')->get();

        $bloques = $cursos->map(function (Course $c) use ($desde, $hasta) {
            $filas = $c->modality === 'presencial'
                ? self::presencial($c, $desde, $hasta)
                : self::virtual($c, $desde, $hasta);

            $total = $filas->count();
            $asistieron = $filas->where('asistio', true)->count();

            return [
                'id'         => $c->id,
                'titulo'     => $c->title,
                'modalidad'  => $c->modality === 'presencial' ? 'presencial' : 'virtual',
                'filas'      => $filas,
                'total'      => $total,
                'asistieron' => $asistieron,
                'porcentaje' => $total ? (int) round($asistieron * 100 / $total) : 0,
                'avance'     => $total ? (int) round($filas->avg('progreso')) : 0,
            ];
        })->values();

        // Área de cada persona (carrera en universidad; departamento en hoteles)
        $userIds = $bloques->flatMap(fn ($b) => $b['filas']->pluck('user_id'))->filter()->unique()->values();
        $areas = self::areas($userIds, $esUniversidad);
        $bloques = $bloques->map(function ($b) use ($areas) {
            $b['filas'] = $b['filas']->map(function ($f) use ($areas) {
                $f['area'] = $f['user_id'] ? ($areas[$f['user_id']] ?? '—') : '—';
                return $f;
            });
            return $b;
        });

        // Ponderación (si no se guardó, mitad y mitad; si falta un tipo de curso, el otro vale 100 %)
        $hayVirtual = $bloques->contains('modalidad', 'virtual');
        $hayPresencial = $bloques->contains('modalidad', 'presencial');
        $pv = $hibrido->virtual_percentage;
        $pp = $hibrido->presencial_percentage;
        if (is_null($pv) && is_null($pp)) {
            $pv = 50;
            $pp = 50;
        }
        $pv = (int) $pv;
        $pp = (int) $pp;
        if (! $hayVirtual) { $pv = 0; $pp = 100; }
        if (! $hayPresencial) { $pv = 100; $pp = 0; }

        // Lista general: una fila por persona, con su progreso en cada curso
        $personas = [];
        foreach ($bloques as $b) {
            foreach ($b['filas'] as $f) {
                $k = $f['clave'];
                $personas[$k] ??= ['nombre' => $f['nombre'], 'rfc' => $f['rfc'], 'area' => $f['area'], 'cursos' => [], 'asistio' => false, 'hechos' => 0];
                $personas[$k]['cursos'][$b['id']] = $f['progreso'];
                $personas[$k]['asistio'] = $personas[$k]['asistio'] || $f['asistio'];
                $personas[$k]['hechos'] += in_array($f['estado'], ['Completado', 'Aprobado'], true) ? 1 : 0;
                if ($personas[$k]['area'] === '—' && $f['area'] !== '—') {
                    $personas[$k]['area'] = $f['area'];
                }
            }
        }

        $idsVirtual = $bloques->where('modalidad', 'virtual')->pluck('id');
        $idsPresencial = $bloques->where('modalidad', 'presencial')->pluck('id');

        $numCursos = $bloques->count();
        $general = collect($personas)->map(function ($p) use ($idsVirtual, $idsPresencial, $pv, $pp, $numCursos) {
            // Un curso donde no está inscrito cuenta como 0 %: el híbrido pide todos
            $prom = fn (Collection $ids) => $ids->isEmpty() ? 0 : $ids->avg(fn ($id) => $p['cursos'][$id] ?? 0);
            $p['virtual'] = (int) round($prom($idsVirtual));
            $p['presencial'] = (int) round($prom($idsPresencial));
            $p['final'] = (int) round(($p['virtual'] * $pv + $p['presencial'] * $pp) / 100);
            // Completado: terminó (virtual) o aprobó (presencial) todos los cursos del híbrido
            $p['estado'] = $numCursos && $p['hechos'] >= $numCursos ? 'Completado' : ($p['asistio'] ? 'En progreso' : 'Sin iniciar');
            return $p;
        })
        ->sortBy(fn ($p) => sprintf('%03d', 100 - $p['final']) . mb_strtolower($p['nombre']))
        ->values();

        $total = $general->count();
        $asistieron = $general->where('asistio', true)->count();

        return [
            'bloques'   => $bloques,
            'general'   => $general,
            'ponderacion' => ['virtual' => $pv, 'presencial' => $pp],
            'resumen'   => [
                'total'       => $total,
                'asistieron'  => $asistieron,
                'porcentaje'  => $total ? (int) round($asistieron * 100 / $total) : 0,
                'completaron' => $general->where('estado', 'Completado')->count(),
            ],
        ];
    }

    /** Curso virtual: inscritos por periodo y/o con avance; progreso = avance del curso. */
    private static function virtual(Course $c, ?Carbon $desde, ?Carbon $hasta): Collection
    {
        $avance = DB::table('course_user')->where('course_id', $c->id)->get()->keyBy('user_id');

        $periodos = DB::table('period_user')
            ->join('course_periods', 'course_periods.id', '=', 'period_user.period_id')
            ->where('period_user.course_id', $c->id)
            ->whereNotNull('period_user.user_id')
            ->get(['period_user.user_id', 'course_periods.start_date', 'course_periods.end_date'])
            ->groupBy('user_id');

        $ids = $avance->keys()->merge($periodos->keys())->map(fn ($id) => (int) $id)->unique();

        // Filtro de fechas: el periodo se cruza con el rango; sin periodo, que haya estado activo en el rango
        if ($desde || $hasta) {
            $ini = $desde ?? Carbon::create(1900);
            $fin = $hasta ?? Carbon::create(2999);
            $ids = $ids->filter(function ($id) use ($periodos, $avance, $ini, $fin) {
                if (isset($periodos[$id])) {
                    return $periodos[$id]->contains(fn ($p) => Carbon::parse($p->start_date)->lte($fin) && Carbon::parse($p->end_date)->gte($ini));
                }
                // Sin periodo: estuvo activo en el rango (inició antes del fin y no terminó antes del inicio)
                $a = $avance[$id] ?? null;
                $inicio = $a->started_at ?? $a->created_at ?? null;
                if (! $inicio || Carbon::parse($inicio)->gt($fin)) {
                    return false;
                }
                return ! $a->completed_at || Carbon::parse($a->completed_at)->gte($ini);
            });
        }

        $usuarios = DB::table('users')->whereIn('id', $ids)->get()->keyBy('id');

        $examen = $c->finalExam;
        $notas = $examen
            ? DB::table('completions')
                ->where('completable_type', \App\Models\Cursos\Activities::class)
                ->where('completable_id', $examen->id)
                ->whereIn('user_id', $ids)
                ->pluck('score', 'user_id')
            : collect();

        return $ids->filter(fn ($id) => isset($usuarios[$id]))->map(function ($id) use ($usuarios, $avance, $notas) {
            $u = $usuarios[$id];
            $a = $avance[$id] ?? null;
            $progreso = min(100, (int) ($a->progress ?? 0));
            $inicio = $a && ($progreso > 0 || $a->started_at);
            $rfc = strtoupper(trim((string) ($u->RFC ?? '')));
            return [
                'clave'        => $rfc !== '' ? $rfc : 'u' . $id,
                'user_id'      => $id,
                'nombre'       => self::nombre($u),
                'rfc'          => $rfc ?: 'Sin RFC',
                'asistio'      => (bool) $inicio,
                'progreso'     => $progreso,
                'detalle'      => null,
                'calificacion' => isset($notas[$id]) ? round((float) $notas[$id], 1) : null,
                'estado'       => ($progreso >= 100 || ($a->completed_at ?? null)) ? 'Completado' : ($inicio ? 'En progreso' : 'Sin iniciar'),
            ];
        })->sortBy(fn ($f) => self::orden($f))->values();
    }

    /** Curso presencial: participantes de sus horarios + quienes registraron asistencia. */
    private static function presencial(Course $c, ?Carbon $desde, ?Carbon $hasta): Collection
    {
        $sesiones = $c->sessions()->get();
        if ($desde || $hasta) {
            $sesiones = $sesiones->filter(fn ($s) => $s->date
                && (! $desde || Carbon::parse($s->date)->gte($desde->copy()->startOfDay()))
                && (! $hasta || Carbon::parse($s->date)->lte($hasta->copy()->endOfDay())));
        }
        $idsSesiones = $sesiones->pluck('id');

        $participantes = DB::table('group_session')
            ->join('group_participants', 'group_participants.group_id', '=', 'group_session.group_id')
            ->whereIn('group_session.course_session_id', $idsSesiones)
            ->pluck('group_participants.user_id')
            ->unique();

        $asistencias = DB::table('course_session_attendances')->whereIn('course_session_id', $idsSesiones)->get();
        $rfcsAsistieron = $asistencias->map(fn ($a) => strtoupper(trim($a->rfc)))->filter()->unique();

        $usuarios = DB::table('users')->whereIn('id', $participantes)->get();
        // Quien asistió por QR pero no estaba en la lista: se busca por RFC
        $rfcsConocidos = $usuarios->map(fn ($u) => strtoupper(trim((string) ($u->RFC ?? ''))));
        $faltan = $rfcsAsistieron->diff($rfcsConocidos)->values();
        if ($faltan->isNotEmpty()) {
            $extra = DB::table('users')->whereIn(DB::raw('UPPER(RFC)'), $faltan)->get();
            $usuarios = $usuarios->merge($extra)->unique('id');
        }

        $filas = $usuarios->map(function ($u) {
            $rfc = strtoupper(trim((string) ($u->RFC ?? '')));
            return ['user_id' => (int) $u->id, 'rfc' => $rfc, 'nombre' => self::nombre($u)];
        })->values();

        // RFC que asistió y no existe como usuario
        $sinUsuario = $rfcsAsistieron->diff($filas->pluck('rfc'));
        foreach ($sinUsuario as $rfc) {
            $filas->push(['user_id' => null, 'rfc' => $rfc, 'nombre' => $rfc]);
        }

        $progreso = PresencialProgreso::paraRfcs($c, $filas->pluck('rfc')->filter());

        return $filas->map(function ($f) use ($progreso, $rfcsAsistieron) {
            $p = $f['rfc'] !== '' ? ($progreso[$f['rfc']] ?? null) : null;
            return [
                'clave'        => $f['rfc'] !== '' ? $f['rfc'] : 'u' . $f['user_id'],
                'user_id'      => $f['user_id'],
                'nombre'       => $f['nombre'],
                'rfc'          => $f['rfc'] ?: 'Sin RFC',
                'asistio'      => $f['rfc'] !== '' && $rfcsAsistieron->contains($f['rfc']),
                'progreso'     => $p['porcentaje'] ?? 0,
                'detalle'      => $p ? "{$p['asistidas']}/{$p['total']}" : null,
                'calificacion' => $p['final'] ?? null,
                'estado'       => $p['estado'] ?? 'Sin iniciar',
            ];
        })->sortBy(fn ($f) => self::orden($f))->values();
    }

    private static function areas(Collection $userIds, bool $esUniversidad): Collection
    {
        if ($userIds->isEmpty()) {
            return collect();
        }
        if ($esUniversidad) {
            return DB::table('academic_profiles')
                ->join('careers', 'careers.id', '=', 'academic_profiles.career_id')
                ->whereIn('academic_profiles.user_id', $userIds)
                ->pluck('careers.name', 'academic_profiles.user_id');
        }
        return DB::table('users')
            ->join('departments', 'departments.id', '=', 'users.department_id')
            ->whereIn('users.id', $userIds)
            ->pluck('departments.name', 'users.id');
    }

    private static function nombre($u): string
    {
        return trim(preg_replace('/\s+/', ' ', "{$u->nombre} {$u->apellido_paterno} {$u->apellido_materno}"));
    }

    private static function orden(array $f): string
    {
        $o = ['Aprobado' => 0, 'Completado' => 0, 'En progreso' => 1, 'Sin iniciar' => 2][$f['estado']] ?? 3;
        return $o . mb_strtolower($f['nombre']);
    }
}
