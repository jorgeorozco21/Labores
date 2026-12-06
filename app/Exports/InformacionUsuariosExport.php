<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use Maatwebsite\Excel\Concerns\WithEvents;

class InformacionUsuariosExport implements FromQuery, WithHeadings, WithEvents, WithMapping, ShouldAutoSize, WithChunkReading
{
    protected $idInstitucion;
    protected $mensajesGrupos = [];

    // Recibimos el ID de la institución por el constructor para evitar usar session() directo aquí
    public function __construct($idInstitucion)
    {
        $this->idInstitucion = $idInstitucion;
    }

    public function chunkSize(): int
    {
        return 200; 
    }

    public function query()
    {
        $adminsGlobalesIds = 
            DB::table('grupo_usuarios as gu')
            ->join('grupos as g','g.id','=','gu.id_grupo')
            ->where('g.nombre','=','Admin')
            ->whereNull('g.id_institucion')
            ->pluck('gu.id_usuario')
            ->toArray()
        ;

        return DB::table('usuarios as u')
            ->leftJoin('grupo_usuarios as gu','gu.id_usuario','=','u.id')
            ->leftJoin('grupos as g','g.id','=','gu.id_grupo')
            ->select(
                'u.id',
                'u.nombre_usuario',
                'u.email',
                'u.nombre',
                DB::raw("COALESCE(STRING_AGG(DISTINCT g.nombre, '\n- ' ORDER BY g.nombre), 'Sin grupo') as grupos_asignados")
            )
            ->where('u.id_institucion','=',$this->idInstitucion)
            ->when(!empty($adminsGlobalesIds), function ($q) use ($adminsGlobalesIds){
                $q->whereNotIn('u.id', $adminsGlobalesIds);
            })
            ->groupBy('u.id','u.nombre_usuario','u.email','u.nombre')
            ->orderBy('u.nombre_usuario', 'asc');
    }

    /**
    * Definición de los encabezados del reporte de Excel
    */
    public function headings(): array
    {
        return [
            'Nombre de Usuario',
            'Email',
            'Nombre',
            'Grupos',
        ];
    }

    /**
    * Transformación de cada fila de la consulta
    * @param mixed $usuario
    */
    public function map($usuario): array
    {
        $numeroFilaActual = count($this->mensajesGrupos) + 2;

        $gruposTexto = $usuario->grupos_asignados && $usuario->grupos_asignados !== 'Sin grupo' ? "- ".$usuario->grupos_asignados: 'Sin grupo';

        $this->mensajesGrupos[$numeroFilaActual] = "Grupos asignados al usuario:\n" . $gruposTexto;

        return [
            $usuario->nombre_usuario,
            $usuario->email,
            $usuario->nombre,
            'Ver Grupos',
            'Coloca los IDs de los grupos separados por comas (1,2,3)'
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $highestRow = $sheet->getHighestRow();

                for ($row = 2; $row <= $highestRow; $row++) {
                    $cellCoordinate = 'D' . $row;

                    $sheet->getStyle($cellCoordinate)->getFont()->getColor()->setARGB('FF7B1FA3');

                    $validation = $sheet->getCell($cellCoordinate)->getDataValidation();
                    $validation->setType(DataValidation::TYPE_NONE);
                    $validation->setShowInputMessage(true);
                    $validation->setPromptTitle('Grupos del usuario');
                    $mensaje = $this->mensajesGrupos[$row] ?? 'No hay información disponible.';
                    $validation->setPrompt(mb_substr($mensaje, 0, 255));
                }
            },
        ];
    }
}