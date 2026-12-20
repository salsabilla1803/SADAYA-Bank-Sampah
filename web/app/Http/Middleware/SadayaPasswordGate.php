<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class SadayaPasswordGate {
 public function handle(Request $r, Closure $next) {
  $public = $r->routeIs('home','login','login.submit','register','register.submit','logout');
  $id = $r->session()->get('sadaya_id');
  $stamp = $r->session()->get('sadaya_stamp');
  $u = ($id && is_string($stamp)) ? DB::table('users')->where('id',$id)->where('status_akun','aktif')->first() : null;
  $valid = $u && hash_equals(hash('sha256',(string)$u->password_hash.'|'.$u->session_version),$stamp);
  if (!$valid && ($id || $stamp)) {
   $r->session()->forget(['sadaya_id','sadaya_stamp']);
  }
  if (!$public && !$valid) {
   if ($r->expectsJson()) return response()->json(['success'=>false,'message'=>'Sesi berakhir. Masuk kembali.'],401);
   return redirect()->route('login')->with('notice','Silakan masuk terlebih dahulu.');
  }
  if ($valid && $u->wajib_ganti_password && !$r->routeIs('profile','profile.password','logout')) {
   if ($r->expectsJson()) return response()->json(['success'=>false,'message'=>'Ganti password sementara terlebih dahulu.'],403);
   return redirect()->route('profile')->with('notice','Ganti password sementara sebelum menggunakan SADAYA.');
  }
  $response = $next($r);
  if ($r->routeIs('login','register','login.submit','register.submit')) {
   $response->headers->set('Cache-Control','no-store, private');
  }
  return $response;
 }
}
