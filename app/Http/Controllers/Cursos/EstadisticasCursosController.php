<?php

namespace App\Http\Controllers\Cursos;

use App\Exports\CursosEstadisticasExport;
use App\Http\Controllers\Controller;
use App\Models\Users\Institution;
use App\Services\Certificados;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Módulo "Estadísticas" (menú Cursos).
 * Resumen de los cursos que gestiona la persona (presenciales, virtuales e híbridos):
 * cuántos hay, de qué tipo, quiénes los toman, cuántos aprobaron y cuáles nadie ha tomado.
 *
 * Revisión del 2 de diciembre: gráficas, filtro por curso y por fechas, y el Excel
 * descarga exactamente lo que está filtrado (los filtros viajan en la dirección).
 *
 * Qué cursos ve: master y gerente de TH, todos los de la unidad; docente y gerente
 * de capacitación, solo los que crearon (Certificados::cursosQueGestiona).
 */
class EstadisticasCursosController extends Controller
{
    public function index(Request $request)
    {
        return view('layouts.Cursos.estadisticas_general', $this->datos($request));
    }

    public function excel(Request $request)
    {
        $datos = $this->datos($request);
        $archivo = 'Estadisticas_cursos_' . now()->format('Y-m-d') . '.xlsx';

        return Excel::download(new CursosEstadisticasExport($datos), $archivo);
    }

    private function datos(Request $request): array
    {
        $user = Auth::user();
        $inst = session('active_institution_id');
        $institucion = Institution::find((int) $inst);
        $esUniversidad = app(CourseSessionController::class)->isUniversity($institucion);

        // ---- Filtros (los mismos para la página y para el Excel) ----
        $f = [
            'q'     => trim((string) $request->query('q', '')),
            'curso' => (int) $request->query('curso', 0),
            'mod'   => in_array($request->query('mod'), ['presencial', 'virtual', 'hibrida'], true) ? $request->query('mod') : '',
            'part'  => in_array($request->query('part'), ['con', 'sin'], true) ? $request->query('part') : '',
            'desde' => $this->fecha($request->query('desde')),
            'hasta' => $this->fecha($request->query('hasta')),
        ];

        $todos = Certificados::cursosQueGestiona($user, $inst);   // para la lista de "Curso"
        $base = $todos
            ->when($f['curso'], fn ($c) => $c->where('id', $f['curso']))
            ->when($f['mod'], fn ($c) => $c->where('modality', $f['mod']))
            // Fechas: según la fecha en que se creó el curso
            ->when($f['desde'], fn ($c) => $c->filter(fn ($x) => $x->created_at && $x->created_at->toDateString() >= $f['desde']))
            ->when($f['hasta'], fn ($c) => $c->filter(fn ($x) => $x->created_at && $x->created_at->toDateString() <= $f['hasta']))
            ->values();

        $cursos = Certificados::resumenCursos($base)
            ->when($f['part'] === 'con', fn ($c) => $c->where('participantes', '>', 0))
            ->when($f['part'] === 'sin', fn ($c) => $c->where('participantes', 0))
            ->when($f['q'] !== '', function ($c) use ($f) {
                $q = mb_strtolower($f['q']);
                return $c->filter(function ($x) use ($q) {
                    if (str_contains(mb_strtolower($x['curso']->title), $q)) {
                        return true;
                    }
                    return $x['filas']->contains(fn ($fila) => str_contains(
                        mb_strtolower(Certificados::nombre($fila['persona']) . ' ' . ($fila['persona']->RFC ?? '')), $q));
                });
            })
            // Más tomados primero
            ->sortBy(fn ($c) => [-$c['participantes'], mb_strtolower($c['curso']->title)])
            ->values();

        // Departamento/puesto (propiedades) o carrera (universidad) de cada persona
        $personas = $cursos->flatMap(fn ($c) => $c['filas']->pluck('persona'))->unique('id')->values();
        $perfiles = Certificados::perfiles($personas, $esUniversidad);

        $porModalidad = [
            'presencial' => $cursos->where('modalidad', 'presencial')->count(),
            'virtual'    => $cursos->where('modalidad', 'virtual')->count(),
            'hibrida'    => $cursos->where('modalidad', 'hibrida')->count(),
        ];

        $participantes = $cursos->sum('participantes');
        $aprobados = $cursos->sum('aprobados');

        $totales = [
            'cursos'            => $cursos->count(),
            'con_participantes' => $cursos->where('participantes', '>', 0)->count(),
            'sin_participantes' => $cursos->where('participantes', 0)->count(),
            'personas'          => $personas->count(),
            'participantes'     => $participantes,
            'aprobados'         => $aprobados,
            'en_progreso'       => $cursos->sum('en_progreso'),
            'sin_iniciar'       => $cursos->sum('sin_iniciar'),
            'porcentaje'        => $participantes ? (int) round($aprobados * 100 / $participantes) : 0,
        ];

        return [
            'cursos'        => $cursos,
            'perfiles'      => $perfiles,
            'porModalidad'  => $porModalidad,
            'totales'       => $totales,
            'esUniversidad' => $esUniversidad,
            'institucion'   => $institucion,
            'filtros'       => $f,
            'listaCursos'   => $todos->sortBy(fn ($c) => mb_strtolower($c->title))->values(),
            'hayFiltros'    => (bool) array_filter($f),
        ];
    }

    /** Fecha válida en formato AAAA-MM-DD, o '' si no viene o no es válida. */
    private function fecha($valor): string
    {
        if (! is_string($valor) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)) {
            return '';
        }
        try {
            return Carbon::createFromFormat('Y-m-d', $valor)->toDateString();
        } catch (\Throwable $e) {
            return '';
        }
    }
}
