<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Empresa\SuscripcionErpController;
//MODELS
use App\Models\Empresa\Empresa;
use App\Models\Sistema\Entorno;
use App\Models\Empresa\UsuarioEmpresa;
use App\Models\Empresa\ComponentesMenu;
use App\Models\Sistema\TerminosCondiciones;
use App\Models\Sistema\TerminosCondicionesUser;

class HomeController extends Controller
{
    /** PROPIETARIO, INQUILINO y PROPIETARIO RESIDENTE: en Inicio y en el lateral solo ven MENUS_PROPIETARIO. */
    private const ROLES_PROPIETARIO = [3, 5, 11];
    private const MENUS_PROPIETARIO = [
        'estadocuenta' => ['Factura', 'Estado de cuenta y pagos', 'fas fa-file-invoice-dollar'],
        'pqrsf' => ['PQRSF', 'Peticiones, quejas y reclamos', 'fas fa-comments'],
        'familia' => ['Familia', 'Residentes, vehículos y mascotas', 'fas fa-users'],
        'porteria' => ['Portería', 'Visitas, paquetes y domicilios', 'fas fa-user-shield'],
        'paz-y-salvo' => ['Paz y salvo', 'Descargar certificado', 'fas fa-scroll'],
    ];

    public function index(Request $request)
    {
        ini_set('upload_max_filesize', '100M');
        ini_set('post_max_size', '110M');
        ini_set('memory_limit', '512M');
        ini_set('max_execution_time', '300');
        
        $hasEmpresa = $request->user()->has_empresa;

        $empresa = Empresa::where('token_db_maximo', $hasEmpresa)
            ->first();

        $menus = ComponentesMenu::whereNotNull('id_componente')
            ->where('estado', 1)
            ->with('padre')
            ->orderBy('orden_menu', 'ASC')
            ->get();

        $usuarioEmpresa = UsuarioEmpresa::where('id_usuario', $request->user()->id)
            ->where('id_empresa', $request->user()->id_empresa)
            ->first();

        $terminosCondiciones = TerminosCondiciones::orderBy('id', 'DESC')->first();

        $obligarAceptarTerminos = Entorno::where('nombre', 'aceptar_terminos')->first();
        $obligarAceptarTerminos = $obligarAceptarTerminos ? intval($obligarAceptarTerminos->valor) : 0;

        $colegiosMaximo = Entorno::where('nombre', 'colegios_maximo')->first();
        $colegiosMaximo = $colegiosMaximo ? intval($colegiosMaximo->valor) : 0;
        // user_id
        // terminos_condiciones_id
        $mostrarModalTerminosCondicion = null;
        if ($terminosCondiciones) {
            $aceptoTerminos = TerminosCondicionesUser::where('user_id', $request->user()->id)
                ->where('terminos_condiciones_id', $terminosCondiciones->id)
                ->count();
            if (!$aceptoTerminos) {
                $mostrarModalTerminosCondicion = true;
            } 

            $terminosCondiciones = $terminosCondiciones->content;
        }

        

        $esPropietario = in_array($usuarioEmpresa?->id_rol, self::ROLES_PROPIETARIO);

        foreach ($menus as $key => $menu) {
            if ($esPropietario && !isset(self::MENUS_PROPIETARIO[$menu->url])) {
                unset($menus[$key]);
                continue;
            }
            if ($colegiosMaximo && $menu->id_componente == 1 && $menu->nombre == 'Inmuebles') {
                $menu->nombre = 'Alumnos';
            }
            if ($menu->code_name && !$request->user()->hasPermissionTo($menu->code_name.' read')) {
                unset($menus[$key]);
            }
        }

        $data = [
            'empresa' => $empresa,
            'menus' => $menus->groupBy('id_padre'),
            'rol_usuario' => $usuarioEmpresa?->id_rol,
            'is_owner' => Empresa::where('id_usuario_owner', $request->user()->id)->count(),
            'terminos_condiciones' => $terminosCondiciones,
            'obligar_aceptar_terminos' => $obligarAceptarTerminos,
            'mostrar_modal_terminos_condicion' => $mostrarModalTerminosCondicion,
            'pqrsf_responder' => $request->user()->can('pqrsf responder'),
            'turno_responder' => $request->user()->can('turnos responder'),
        ];

        return view('layouts.app', $data);
    }

    public function dashboard(Request $request)
    {
        $rol = UsuarioEmpresa::where('id_usuario', $request->user()->id)
            ->where('id_empresa', $request->user()->id_empresa)
            ->value('id_rol');

        return view('pages.dashboard', [
            'ver_suscripcion_erp' => in_array($rol, SuscripcionErpController::ROLES),
            'menus_propietario' => in_array($rol, self::ROLES_PROPIETARIO) ? $this->menusPropietario($request->user()) : null,
        ]);
    }

    private function menusPropietario($usuario): array
    {
        $menus = self::MENUS_PROPIETARIO;
        if ($usuario->has_empresa == 'maximo_pruebas_123456') unset($menus['estadocuenta']);

        return collect($menus)->map(fn ($m, $vista) => [
            'nombre' => $m[0],
            'texto' => $m[1],
            'icon' => $m[2],
            'abrir' => $vista === 'paz-y-salvo' ? "window.open('/paz-y-salvo', '_blank')" : "openNewItem('$vista', '{$m[0]}', '{$m[2]}', false)",
        ])->values()->all();
    }

    /** Agrega o quita un menú de los favoritos del usuario en Inicio. */
    public function favorito(Request $request)
    {
        $d = $request->validate(['menu' => ['required', 'regex:/^[A-Za-z0-9_-]{1,60}$/'], 'favorito' => 'required|boolean']);

        $favoritos = array_values(array_diff($request->user()->favoritos(), [$d['menu']]));
        if ($d['favorito']) $favoritos[] = $d['menu'];
        $request->user()->newQuery()->whereKey($request->user()->id)->update(['menus_favoritos' => json_encode(array_slice($favoritos, -40))]);

        return response()->json(['success' => true, 'data' => $favoritos]);
    }
}
