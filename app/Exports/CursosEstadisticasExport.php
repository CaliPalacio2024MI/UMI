<?php

namespace App\Exports;

use App\Services\Certificados;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Excel del módulo Estadísticas de cursos (reunión 1 dic). Tres hojas:
 *  1. Resumen        - totales y cursos por modalidad
 *  2. Cursos         - una fila por curso
 *  3. Participantes  - una fila por persona en cada curso
 */
class CursosEstadisticasExport implements WithMultipleSheets
{
    public function __construct(private array $datos)
    {
    }

    public function sheets(): array
    {
        return [
            new EstadisticaHoja('Resumen', $this->resumen(), [$this->celdaPorcentaje], $this->secciones),
            new EstadisticaHoja('Cursos', $this->cursos(), ['I', 'J']),
            new EstadisticaHoja('Participantes', $this->participantes(), [$this->datos['esUniversidad'] ? 'F' : 'G']),
        ];
    }

    private function modalidad(string $m): string
    {
        return ['presencial' => 'Presencial', 'hibrida' => 'Híbrido'][$m] ?? 'Virtual';
    }

    /** Filas de la hoja Resumen que son títulos de sección (se pintan en gris). */
    private array $secciones = [];
    /** Celda del % de aprobación (para darle formato de porcentaje). */
    private string $celdaPorcentaje = 'B2';

    /**
     * Hoja Resumen por secciones (revisión del 2 de diciembre):
     * datos del reporte, cursos y participantes.
     */
    private function resumen(): array
    {
        $t = $this->datos['totales'];
        $m = $this->datos['porModalidad'];
        $f = $this->datos['filtros'] ?? [];

        $filtros = [];
        if (! empty($f['curso'])) {
            $c = collect($this->datos['listaCursos'] ?? [])->firstWhere('id', $f['curso']);
            $filtros[] = 'Curso: ' . ($c->title ?? $f['curso']);
        }
        if (! empty($f['mod'])) {
            $filtros[] = 'Modalidad: ' . $this->modalidad($f['mod']);
        }
        if (! empty($f['part'])) {
            $filtros[] = $f['part'] === 'con' ? 'Con participantes' : 'Sin participantes';
        }
        if (! empty($f['desde']) || ! empty($f['hasta'])) {
            $d = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '…';
            $filtros[] = 'Creados del ' . $d($f['desde'] ?? '') . ' al ' . $d($f['hasta'] ?? '');
        }
        if (! empty($f['q'])) {
            $filtros[] = 'Búsqueda: ' . $f['q'];
        }

        $filas = [['Dato', 'Valor']];
        $seccion = function (string $titulo) use (&$filas) {
            $filas[] = [$titulo, ''];
            $this->secciones[] = count($filas);
        };

        $seccion('DATOS DEL REPORTE');
        $filas[] = ['Unidad', optional($this->datos['institucion'])->name ?? ''];
        $filas[] = ['Fecha', now()->format('d/m/Y H:i')];
        $filas[] = ['Filtros', $filtros ? implode(' · ', $filtros) : 'Sin filtros (todos los cursos)'];

        $seccion('CURSOS');
        $filas[] = ['Cursos', $t['cursos']];
        $filas[] = ['Presenciales', $m['presencial']];
        $filas[] = ['Virtuales', $m['virtual']];
        $filas[] = ['Híbridos', $m['hibrida']];
        $filas[] = ['Con participantes', $t['con_participantes']];
        $filas[] = ['Sin participantes', $t['sin_participantes']];

        $seccion('PARTICIPANTES');
        $filas[] = ['Participantes', $t['participantes']];
        $filas[] = ['Sin iniciar', $t['sin_iniciar']];
        $filas[] = ['En progreso', $t['en_progreso']];
        $filas[] = ['Aprobados (reconocimientos)', $t['aprobados']];
        $filas[] = ['% de aprobación', $t['porcentaje'] / 100];
        $this->celdaPorcentaje = 'B' . count($filas);

        return $filas;
    }

    private function cursos(): array
    {
        $filas = [['Curso', 'Modalidad', 'Instructor', 'Creado', 'Participantes', 'Sin iniciar', 'En progreso', 'Aprobados', '% de aprobación', 'Avance promedio']];

        foreach ($this->datos['cursos'] as $c) {
            $curso = $c['curso'];
            $filas[] = [
                $curso->title,
                $this->modalidad($c['modalidad']),
                $curso->instructor ? Certificados::nombre($curso->instructor) : '',
                $curso->created_at ? $curso->created_at->format('d/m/Y') : '',
                $c['participantes'],
                $c['sin_iniciar'],
                $c['en_progreso'],
                $c['aprobados'],
                $c['porcentaje'] / 100,
                $c['avance'] / 100,
            ];
        }

        return $filas;
    }

    private function participantes(): array
    {
        $uni = $this->datos['esUniversidad'];
        $encabezado = ['Curso', 'Modalidad', 'Nombre', 'RFC', $uni ? 'Carrera' : 'Departamento'];
        if (! $uni) {
            $encabezado[] = 'Puesto';
        }
        array_push($encabezado, 'Avance', 'Estado', 'Calificación', 'Fecha de inicio', 'Fecha de fin');
        $filas = [$encabezado];

        $fecha = fn ($f) => $f ? \Carbon\Carbon::parse($f)->format('d/m/Y') : '';

        foreach ($this->datos['cursos'] as $c) {
            foreach ($c['filas'] as $f) {
                $p = $f['persona'];
                $perfil = $this->datos['perfiles'][$p->id] ?? ['area' => '', 'puesto' => ''];
                $fila = [
                    $c['curso']->title,
                    $this->modalidad($c['modalidad']),
                    Certificados::nombre($p),
                    $p->RFC ?? '',
                    $perfil['area'] ?? '',
                ];
                if (! $uni) {
                    $fila[] = $perfil['puesto'] ?? '';
                }
                array_push(
                    $fila,
                    ((int) ($f['progreso'] ?? 0)) / 100,
                    $f['estado'] ?? '',
                    is_null($f['calificacion'] ?? null) ? '' : $f['calificacion'],
                    $fecha($f['inicio'] ?? null),
                    $f['aprobado'] ? $fecha($f['fecha'] ?? null) : ''
                );
                $filas[] = $fila;
            }
        }

        return $filas;
    }
}
