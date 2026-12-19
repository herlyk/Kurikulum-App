<?php
namespace App\Http\Middleware;
use Closure; use Illuminate\Http\Request; use Illuminate\Support\Facades\Auth;
class SessionTimeout { public function handle(Request $request, Closure $next) { if(Auth::check() && $request->session()->has('last_activity') && now()->diffInMinutes($request->session()->get('last_activity')) >= 30) { Auth::logout(); $request->session()->invalidate(); return redirect()->route('login')->withErrors(['login'=>'Sesi berakhir setelah 30 menit tidak aktif.']); } $request->session()->put('last_activity',now()); return $next($request); } }
