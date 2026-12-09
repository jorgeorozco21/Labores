<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

class ConfiguracionAvanzada extends Component
{
    // Globales
    public $admin;
    public $configuracion;

    // Formulario
    public $limiteBloqueo = 'Sin limite';
    public $limiteSolicitudesPrestamos = 'Sin limite';
    public $limiteSolicitudesComputo = 'Sin limite';

    public function mount()
    {
        $this->configuracion =
            DB::table("configuracion_avanzada as ca")
            ->select(
                'ca.id',
                'ca.limite_solicitudes_prestamos',
                'ca.limite_solicitudes_computo',
                'ca.limite_bloqueo'
            )
            ->where('ca.id_institucion','=',session('id_institucion'))
            ->first()
        ;

        $this->limiteBloqueo = $this->configuracion->limite_bloqueo == -1 ? 'Sin limite' : (string) $this->configuracion->limite_bloqueo;
        $this->limiteSolicitudesPrestamos = $this->configuracion->limite_solicitudes_prestamos == -1 ? 'Sin limite' : (string) $this->configuracion->limite_solicitudes_prestamos;
        $this->limiteSolicitudesComputo = $this->configuracion->limite_solicitudes_computo == -1 ? 'Sin limite' : (string) $this->configuracion->limite_solicitudes_computo;

        $this->admin =
            DB::table('usuarios as u')
            ->select(
                'u.nombre_usuario',
                'u.email'
            )
            ->where('u.id','=',session('id_usuario'))
            ->first();
    }

    public function render()
    {
        return view('livewire.configuracion-avanzada');
    }

    protected function rules(): array
    {
        $reglaLimite = function ($attribute, $value, $fail) {
            if ($value === null || trim((string) $value) === '' || trim((string) $value) === 'Sin limite') {
                return;
            }

            if (!ctype_digit((string) $value) || (int) $value < 1) {
                $fail('Debe ser "Sin limite" o un número entero mayor o igual a 1.');
            }
        };

        return [
            'limiteBloqueo' => ['required', $reglaLimite],
            'limiteSolicitudesPrestamos' => ['required', $reglaLimite],
            'limiteSolicitudesComputo' => ['required', $reglaLimite],
        ];
    }

    private function normalizarLimiteParaBD($valor)
    {
        if ($valor === null || trim((string) $valor) === '' || trim((string) $valor) === 'Sin limite'){
            return -1;
        }

        return (int) $valor;
    }

    public function guardar()
    {
        $this->validate();

        $bloqueoBD = $this->normalizarLimiteParaBD($this->limiteBloqueo);
        $prestamosBD = $this->normalizarLimiteParaBD($this->limiteSolicitudesPrestamos);
        $computoBD = $this->normalizarLimiteParaBD($this->limiteSolicitudesComputo);

        $datos = [
            'limite_bloqueo' => $bloqueoBD,
            'limite_solicitudes_prestamos' => $prestamosBD,
            'limite_solicitudes_computo' => $computoBD,
            'updated_at' => now(),
        ];

        DB::table('configuracion_avanzada')->where('id_institucion','=',session('id_institucion'))->update($datos);

        $this->configuracion =
            DB::table("configuracion_avanzada as ca")
            ->select(
                'ca.id',
                'ca.limite_solicitudes_prestamos',
                'ca.limite_solicitudes_computo',
                'ca.limite_bloqueo'
            )
            ->where('ca.id_institucion','=',session('id_institucion'))
            ->first()
        ;

        $this->limiteBloqueo = $bloqueoBD == -1 ? 'Sin limite' : (string) $bloqueoBD;
        $this->limiteSolicitudesPrestamos = $prestamosBD == -1 ? 'Sin limite' : (string) $prestamosBD;
        $this->limiteSolicitudesComputo = $computoBD == -1 ? 'Sin limite' : (string) $computoBD;

        session()->flash('success', 'Configuración avanzada guardada correctamente.');
    }
}
