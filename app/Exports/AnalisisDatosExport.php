<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AnalisisDatosExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles
{
    public function __construct(
        protected array $datos,
        protected string $tipoAnalisis
    ) {}

    public function headings(): array
    {
        return match ($this->tipoAnalisis){
            'errores-computo' => ['Tipo de Error', 'Cantidad de Errores'],
            'computadoras-inactivas' => ['Laboratorio', 'Cantidad de Computadoras Inactivas'],
            'estados-computadoras' => ['Estado de la Computadora', 'Cantidad de Computadoras'],
            'distribucion-materiales' => ['Material', 'Cantidad Total en Inventario'],
            'materiales-mas-reportes' => ['Material', 'Cantidad de Reportes de Fallas'],
            'distribucion-tipos-usuario' => ['Tipo de Usuario', 'Cantidad de Usuarios'],
            'distribucion-tipos-laboratorios' => ['Tipo de Laboratorio', 'Cantidad de Laboratorios'],
            'distribucion-equipos-computo' => ['Laboratorio', 'Equipos de Cómputo Activos', 'Clasificación'],
            'laboratorios-mas-menos-solicitudes' => ['Laboratorio', 'Total de Solicitudes de Préstamo', 'Clasificación'],
            'laboratorios-mas-menos-reportes' => ['Laboratorio', 'Total de Reportes de Cómputo', 'Clasificación'],
            'materiales-mas-menos-solicitados' => ['Material', 'Cantidad Total Solicitada', 'Clasificación'],
            'materiales-mas-menos-solicitados-laboratorio' => ['Material', 'Cantidad Total Solicitada', 'Clasificación'],
            'computadoras-mas-fallas' => ['Número de Computadora', 'Cantidad de Fallas Reportadas'],
            default => isset($this->datos['dosGraficos']) ? ['Categoría / Elemento', 'Cantidad Total', 'Clasificación'] : ['Categoría / Elemento', 'Cantidad'],
        };
    }

    public function array(): array
    {
        $filas = [];

        if (isset($this->datos['dosGraficos'])) {
            $labels = $this->datos['mas']['labels'] ?? [];
            $series = $this->datos['mas']['series'] ?? [];

            foreach ($labels as $index => $label) {
                $filas[] = [
                    $label,
                    $series[$index] ?? 0,
                    $index < 10 ? 'Top 10 Mayor' : 'General',
                ];
            }

            return $filas;
        }

        $labels = $this->datos['labels'] ?? [];
        $series = $this->datos['series'] ?? [];

        foreach ($labels as $index => $label) {
            $filas[] = [
                $label,
                $series[$index] ?? 0,
            ];
        }

        if (isset($this->datos['total'])) {
            $filas[] = ['TOTAL', $this->datos['total']];
        }

        return $filas;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}