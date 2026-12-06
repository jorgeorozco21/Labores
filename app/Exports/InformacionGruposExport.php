<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

class InformacionGruposExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithEvents, WithChunkReading
{
    protected $idInstitucion;

    protected $mensajesLaboratorios = [];
    protected $mensajesAccesos = [];

    // Recibimos el ID de la institución por el constructor para evitar usar session() directo aquí
    public function __construct($idInstitucion)
    {
        $this->idInstitucion = $idInstitucion;
    }

    public function chunkSize(): int
    {
        return 200; 
    }

    /**
    * Retorna el Query Builder de la consulta (AHORA SÍ, SIN ->get())
    */
    public function query()
    {
        return DB::table('grupos as g')
            ->leftJoin('grupo_laboratorios as gl','gl.id_grupo','=','g.id')
            ->leftJoin('laboratorios as l','l.id','=','gl.id_laboratorio')
            ->leftJoin('grupo_accesos as ga','ga.id_grupo','=','g.id')
            ->leftJoin('accesos_operaciones as ao','ao.id','=','ga.id_acceso')
            ->select(
                'g.nombre',
                DB::raw("STRING_AGG(l.nombre::text, '\n- ') as lista_laboratorios"),
                DB::raw("STRING_AGG(ao.nombre::text, '\n- ') as lista_accesos")
            )
            ->where('g.id_institucion', '=', $this->idInstitucion)
            ->groupBy('g.id', 'g.nombre')
            ->orderBy('g.nombre','asc')
        ;
    }

    /**
    * Definición de los encabezados del reporte de Excel
    */
    public function headings(): array
    {
        return [
            'Nombre del Grupo',
            'Laboratorios',
            'Accesos Asignados'
        ];
    }

    /**
    * Transformación de cada fila de la consulta
    * @param mixed $grupo
    */
    public function map($grupo): array
    {
        $numeroFilaActual = count($this->mensajesLaboratorios) + 2;

        $laboratorios = $grupo->lista_laboratorios ? "- " . $grupo->lista_laboratorios : 'Ninguno asignado';
        $accesos = $grupo->lista_accesos ? "- " . $grupo->lista_accesos : 'Ninguno asignado';

        $this->mensajesLaboratorios[$numeroFilaActual] = "Laboratorios asignados a este grupo:\n" . $laboratorios;
        $this->mensajesAccesos[$numeroFilaActual] = "Accesos asignados a este grupo:\n" . $accesos;

        return [
            $grupo->nombre,
            'Ver laboratorios',
            'Ver accesos'
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event){
                $sheet = $event->sheet->getDelegate();
                $highestRow = $sheet->getHighestRow();

                for ($row = 2;$row<=$highestRow;$row++){
                    $this->aplicarMensajeCelda(
                        $sheet,
                        'B'.$row,
                        'Laboratorios con acceso',
                        $this->mensajesLaboratorios[$row] ?? 'No hay información disponible.'
                    );

                    $this->aplicarMensajeCelda(
                        $sheet,
                        'C'.$row,
                        'Accesos asignados',
                        $this->mensajesAccesos[$row] ?? 'No hay información disponible.'
                    );
                }
            },
        ];
    }

    private function aplicarMensajeCelda($sheet, string $coordenada, string $titulo, string $mensaje): void
    {
        $sheet->getStyle($coordenada)->getFont()->getColor()->setARGB('FF7B1FA3');

        $validation = $sheet->getCell($coordenada)->getDataValidation();
        $validation->setType(DataValidation::TYPE_NONE);
        $validation->setShowInputMessage(true);
        $validation->setPromptTitle($titulo);
        $validation->setPrompt(mb_substr($mensaje, 0, 255));
    }
}
