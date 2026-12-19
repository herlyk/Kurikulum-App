<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller {
    public function showLogin() { return view('auth.login'); }
    public function login(Request $request) {
        $data = $request->validate(['login'=>'required|string','password'=>'required|string','role'=>'required|in:admin,guru']);
        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'nip';
        if (!Auth::attempt([$field => $data['login'], 'password' => $data['password'], 'role' => $data['role']], $request->boolean('remember'))) {
            return back()->withErrors(['login' => 'Kredensial atau peran tidak sesuai.'])->onlyInput('login');
        }
        $request->session()->regenerate();
        return redirect()->route('dashboard')->with('success', 'Selamat datang, '.Auth::user()->name.'!');
    }
    public function logout(Request $request) { Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return redirect()->route('home')->with('success','Anda telah logout.'); }
}
