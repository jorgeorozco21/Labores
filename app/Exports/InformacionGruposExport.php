<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

class InformacionGruposExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithEvents
{
    protected $idInstitucion;
    protected $esAdmin;
    protected $gruposPermitidosIds = [];

    protected $mensajesLaboratorios = [];
    protected $mensajesAccesos = [];

    public function __construct($idInstitucion, bool $esAdmin, array $gruposPermitidosIds = []){
        $this->idInstitucion = $idInstitucion;
        $this->esAdmin = $esAdmin;
        $this->gruposPermitidosIds = $gruposPermitidosIds;
    }

    /**
     * Consulta de grupos respetando la jerarquía.
     */
    public function query()
    {
        $query = 
            DB::table('grupos as g')
            ->select(
                'g.id',
                'g.nombre'
            )
            ->selectSub(function ($query) {
                $query->from('grupo_laboratorios as gl')
                    ->join('laboratorios as l','l.id','=','gl.id_laboratorio')
                    ->selectRaw("STRING_AGG(l.nombre::text, E'\n- ' ORDER BY l.nombre)")
                    ->whereColumn('gl.id_grupo','g.id');
            }, 'lista_laboratorios')
            ->selectSub(function ($query){
                $query->from('grupo_accesos as ga')
                    ->join('accesos_operaciones as ao','ao.id','=','ga.id_acceso')
                    ->selectRaw("
                        STRING_AGG(ao.nombre::text, E'\n- ' ORDER BY ao.nombre)
                    ")
                    ->whereColumn('ga.id_grupo','g.id');
            },'lista_accesos')
            ->where('g.id','!=',session('id_grupo'))
            ->where('g.id_institucion', $this->idInstitucion);

        // Los usuarios normales solamente exportan su rama jerárquica.
        if (!$this->esAdmin){
            $query->whereIn('g.id', $this->gruposPermitidosIds);
        }

        return $query->orderBy('g.nombre', 'asc');
    }

    /**
     * Encabezados del documento.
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
     * Transformación de cada fila.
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

    /**
     * Eventos de Excel.
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event){

                $sheet = $event->sheet->getDelegate();

                $highestRow = $sheet->getHighestRow();

                for ($row=2;$row<=$highestRow;$row++){

                    $this->aplicarMensajeCelda($sheet,'B'.$row,'Laboratorios con acceso',$this->mensajesLaboratorios[$row] ?? 'No hay información disponible.');

                    $this->aplicarMensajeCelda($sheet,'C'.$row,'Accesos asignados',$this->mensajesAccesos[$row] ?? 'No hay información disponible.');
                }
            },
        ];
    }

    /**
     * Configurar mensaje emergente de la celda.
     */
    private function aplicarMensajeCelda($sheet, string $coordenada, string $titulo, string $mensaje): void{

        $sheet->getStyle($coordenada)->getFont()->getColor()->setARGB('FF7B1FA3');

        $validation = $sheet->getCell($coordenada)->getDataValidation();

        $validation->setType(DataValidation::TYPE_NONE);
        $validation->setShowInputMessage(true);
        $validation->setPromptTitle($titulo);
        $validation->setPrompt(mb_substr($mensaje, 0, 255));
    }
}
