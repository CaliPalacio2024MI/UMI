<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Una hoja del Excel de Estadísticas de cursos.
 * La primera fila es el encabezado (azul, letra blanca y en negritas).
 * WithStrictNullComparison: para que los 0 se vean como 0 (y no como celda vacía).
 * $porcentajes: columnas ("I") o celdas ("B15") que llevan números como 0.25 y se muestran como 25%.
 */
class EstadisticaHoja implements FromArray, WithTitle, ShouldAutoSize, WithStyles, WithStrictNullComparison
{
    public function __construct(private string $titulo, private array $filas, private array $porcentajes = [], private array $secciones = [])
    {
    }

    public function array(): array
    {
        return $this->filas;
    }

    public function title(): string
    {
        return $this->titulo;
    }

    public function styles(Worksheet $sheet)
    {
        $ultima = $sheet->getHighestColumn();
        $sheet->getStyle("A1:{$ultima}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'color' => ['rgb' => '2F4B7C']],
        ]);
        $sheet->freezePane('A2');

        // Títulos de sección (hoja Resumen): gris, en negritas
        foreach ($this->secciones as $fila) {
            $sheet->getStyle("A{$fila}:{$ultima}{$fila}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => '1E293B']],
                'fill' => ['fillType' => 'solid', 'color' => ['rgb' => 'E2E8F0']],
            ]);
        }

        $ultimaFila = max(2, count($this->filas));
        foreach ($this->porcentajes as $lugar) {
            $rango = preg_match('/\d/', $lugar) ? $lugar : "{$lugar}2:{$lugar}{$ultimaFila}";
            $sheet->getStyle($rango)->getNumberFormat()->setFormatCode('0%');
        }

        return [];
    }
}
