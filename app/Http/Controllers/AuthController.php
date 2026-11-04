<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
class AuthController extends Controller
{
    public function create() { return view('auth.login', ['titulo'=>'Acceso del personal']); }
    public function store(Request $request)
    {
        $data = $request->validate(['correo'=>'required|string|email|max:100','password'=>'required|string|max:255']);
        if (!Auth::attempt(['correo'=>$data['correo'],'password'=>$data['password'],'activo'=>1])) {
            throw ValidationException::withMessages(['correo'=>'El correo o la contraseña no son correctos.']);
        }
        $request->session()->regenerate();
        $request->session()->put('auth_version', Auth::user()->auth_version);
        return redirect()->intended(route('admin.inicio'))
            ->with('flash', ['ok'=>true,'mensaje'=>'Bienvenido, '.Auth::user()->nombres.'.']);
    }
    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
