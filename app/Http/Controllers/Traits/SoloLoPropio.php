<?php

namespace App\Http\Controllers\Traits;

use App\Models\User;
use Illuminate\Http\Request;
use App\Models\Portafolio\Nits;
use App\Models\Empresa\UsuarioEmpresa;

/** Para las pantallas que comparten propietarios y personal: cada quien ve y cambia lo suyo. */
trait SoloLoPropio
{
    /** El tercero del usuario en la empresa seleccionada, el mismo de su estado de cuenta. */
    protected function nitPropio(User $usuario): ?Nits
    {
        $idNit = UsuarioEmpresa::where('id_empresa', $usuario->id_empresa)
            ->where('id_usuario', $usuario->id)
            ->value('id_nit');

        return ($idNit ? Nits::find($idNit) : null)
            ?? ($usuario->email ? Nits::where('email', $usuario->email)->first() : null);
    }

    /** Lo creó, se lo asignaron o está a nombre de su tercero. */
    protected function esPropio($registro): bool
    {
        if (!$registro) {
            return false;
        }
        $usuario = request()->user();

        return $registro->created_by == $usuario->id
            || $registro->id_usuario == $usuario->id
            || ($registro->id_nit && $registro->id_nit == $this->nitPropio($usuario)?->id);
    }

    /** Quita campos que el usuario no puede decidir, también si llegan en la dirección. */
    protected function descartar(Request $request, array $campos): void
    {
        foreach ($campos as $campo) {
            $request->query->remove($campo);
        }
        $request->merge(array_fill_keys($campos, null));
    }

    protected function sinAcceso()
    {
        return response()->json([
            'success' => false,
            'data' => [],
            'message' => 'No tienes permiso para esta acción.',
        ], 403);
    }
}
