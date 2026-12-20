<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class SadayaRequestTrace {
 public function handle(Request $request, Closure $next) {
  $method = $request->method(); $path = '/'.$request->path();
  $watch = in_array($path, ['/login','/register','/dashboard','/profil','/logout'], true);
  $start = microtime(true);
  if ($watch) error_log("[SADAYA TRACE] START $method $path");
  try {
   $response = $next($request);
   if ($watch) {
    $location = $response->headers->get('Location');
    $target = $location ? parse_url($location, PHP_URL_PATH) : '';
    $ms = round((microtime(true)-$start)*1000);
    error_log("[SADAYA TRACE] END $method $path HTTP ".$response->getStatusCode()." target=".$target." ms=".$ms);
   }
   return $response;
  } catch (\Throwable $e) {
   if ($watch) error_log("[SADAYA TRACE] EXCEPTION $method $path ".get_class($e));
   throw $e;
  }
 }
}
