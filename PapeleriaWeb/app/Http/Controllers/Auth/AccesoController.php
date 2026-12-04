<?php
namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class AccesoController extends Controller
{
    public function formulario() { return view('auth.acceso-temporal'); }
    public function entrar(Request $request) {
        $datos = $request->validate(['usuario'=>'required|string|max:80','password'=>'required|string|max:255']);
        if (!Auth::attempt(['usuario'=>$datos['usuario'], 'password'=>$datos['password'], 'activo'=>true])) {
            return back()->withErrors(['usuario'=>'Credenciales incorrectas o cuenta inactiva.'])->onlyInput('usuario');
        }
        $request->session()->regenerate();
        return redirect()->route('prototipo.inicio');
    }
    public function salir(Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
    public function inicio() { return view('auth.inicio-temporal'); }
}
