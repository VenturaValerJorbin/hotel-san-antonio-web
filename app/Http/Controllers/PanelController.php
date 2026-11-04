<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
class PanelController extends Controller
{
    public function index(Request $request)
    {
        $request->session()->reflash();
        foreach (['reservas.ver'=>'admin.reservas', 'disponibilidad.ver'=>'admin.disponibilidad',
            'habitaciones.gestionar'=>'admin.habitaciones', 'mensajes.gestionar'=>'admin.mensajes',
            'usuarios.gestionar'=>'admin.usuarios.index', 'permisos.gestionar'=>'admin.permisos.index'] as $permiso=>$ruta) {
            if ($request->user()->can($permiso)) return redirect()->route($ruta);
        }
        return view('admin.sin_acceso', ['titulo'=>'Panel', 'activo'=>'']);
    }
}
