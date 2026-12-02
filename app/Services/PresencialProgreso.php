<?php

namespace App\Services;

use App\Models\Cursos\Course;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Progreso de un curso presencial por sesiones (reunión 2).
 *
 *  - Una sesión está APROBADA si la persona asistió y su calificación es >= la mínima del curso.
 *    (Si el curso no tiene calificación mínima, basta con asistir.)
 *  - Progreso = sesiones asistidas / número de sesiones del curso (ej. 3 de 6 = 50 %).
 *  - El curso está APROBADO cuando tiene al menos el "mínimo de sesiones aprobadas".
 *    Hasta entonces se puede descargar su certificado.
 *  - Calificación final = promedio de las calificaciones de las sesiones a las que asistió.
 *    Es la que después tomará el curso híbrido.
 *
 * Las personas se identifican por RFC, igual que el registro de asistencia por QR.
 */
class PresencialProgreso
{
    /** Configuración del curso: total de sesiones, mínimo aprobadas y calificación mínima. */
    public static function reglas(Course $course): array
    {
        $sesiones = $course->sessions()->whereNotNull('session_number')->orderBy('session_number')->get();

        // Cursos anteriores (sin sesiones configuradas): cuentan todos sus horarios y basta asistir
        if ($sesiones->isEmpty()) {
            $sesiones = $course->sessions()->orderBy('date')->get();
        }

        $total = (int) ($course->sessions_count ?: $sesiones->count());
        $minSesiones = (int) ($course->min_sessions ?: $total);

        return [
            'sesiones'     => $sesiones,
            'total'        => $total,
            'min_sesiones' => min($minSesiones, max($total, 1)),
            'min_calif'    => is_null($course->min_grade) ? null : (int) $course->min_grade,
        ];
    }

    /** ¿Esta asistencia aprueba la sesión? */
    public static function sesionAprobada($asistencia, ?int $minCalif): bool
    {
        if (! $asistencia) {
            return false;
        }
        if (is_null($minCalif)) {
            return true;
        }
        return ! is_null($asistencia->grade) && (float) $asistencia->grade >= $minCalif;
    }

    /**
     * Progreso de varias personas (por RFC) en el curso.
     * Regresa [RFC => [asistidas, aprobadas, total, porcentaje, final, aprobado, estado, ultima]]
     */
    public static function paraRfcs(Course $course, Collection|array $rfcs): array
    {
        $reglas = self::reglas($course);
        $rfcs = collect($rfcs)->map(fn ($r) => strtoupper(trim((string) $r)))->filter()->unique()->values();
        if ($rfcs->isEmpty()) {
            return [];
        }

        $asistencias = DB::table('course_session_attendances')
            ->whereIn('course_session_id', $reglas['sesiones']->pluck('id'))
            ->get()
            ->filter(fn ($a) => $rfcs->contains(strtoupper(trim($a->rfc))))
            ->groupBy(fn ($a) => strtoupper(trim($a->rfc)));

        $resultado = [];
        foreach ($rfcs as $rfc) {
            $suyas = $asistencias[$rfc] ?? collect();
            $asistidas = $suyas->count();
            $aprobadas = $suyas->filter(fn ($a) => self::sesionAprobada($a, $reglas['min_calif']))->count();
            $califs = $suyas->pluck('grade')->filter(fn ($g) => ! is_null($g))->map(fn ($g) => (float) $g);
            $aprobado = $reglas['total'] > 0 && $aprobadas >= $reglas['min_sesiones'];

            $resultado[$rfc] = [
                'asistidas'  => $asistidas,
                'aprobadas'  => $aprobadas,
                'total'      => $reglas['total'],
                'porcentaje' => $reglas['total'] ? (int) round(min($asistidas, $reglas['total']) * 100 / $reglas['total']) : 0,
                'final'      => $califs->isNotEmpty() ? round($califs->avg(), 1) : null,
                'aprobado'   => $aprobado,
                'estado'     => $aprobado ? 'Aprobado' : ($asistidas ? 'En progreso' : 'Sin iniciar'),
                'ultima'     => $suyas->max('attended_at'),
            ];
        }

        return $resultado;
    }

    /** Progreso de una sola persona. */
    public static function paraRfc(Course $course, ?string $rfc): ?array
    {
        $rfc = strtoupper(trim((string) $rfc));
        return $rfc === '' ? null : (self::paraRfcs($course, [$rfc])[$rfc] ?? null);
    }
}
