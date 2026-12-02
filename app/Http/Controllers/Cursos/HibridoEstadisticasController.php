<?php

namespace App\Http\Controllers\Cursos;

use App\Http\Controllers\Controller;
use App\Models\Cursos\Course;
use App\Models\Users\Institution;
use App\Services\HibridoEstadisticas;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Botón "Estadísticas" de los cursos híbridos (en lugar de Horarios). */
class HibridoEstadisticasController extends Controller
{
    public function index(Request $request, Course $course)
    {
        if ($course->modality !== 'hibrida') {
            abort(404);
        }
        if (! $course->isAvailableIn(session('active_institution_id'))) {
            abort(403, 'No autorizado.');
        }
        $this->authorize('update', $course);

        $request->validate([
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date|after_or_equal:desde',
        ], ['hasta.after_or_equal' => 'La fecha final debe ser igual o posterior a la inicial.']);

        $desde = $request->filled('desde') ? Carbon::parse($request->desde)->startOfDay() : null;
        $hasta = $request->filled('hasta') ? Carbon::parse($request->hasta)->endOfDay() : null;

        $esUniversidad = app(CourseSessionController::class)
            ->isUniversity(Institution::find((int) session('active_institution_id')));

        $datos = HibridoEstadisticas::calcular($course, $desde, $hasta, $esUniversidad);

        return view('layouts.Cursos.estadisticas.index', [
            'course'        => $course,
            'datos'         => $datos,
            'desde'         => $desde?->toDateString(),
            'hasta'         => $hasta?->toDateString(),
            'esUniversidad' => $esUniversidad,
        ]);
    }
}
