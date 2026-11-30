<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class Role {
 public function handle(Request $request, Closure $next, string $module) {
  $u=$request->user();
  $readMap=['payment'=>'payment_read','receipt'=>'receipt_read'];
  $allowed=$u && ($u->canAccess($module) || (isset($readMap[$module]) && $u->canAccess($readMap[$module])));
  abort_unless($u && $u->is_active && $allowed,403,'Anda tidak punya akses ke menu ini.');
  if(!$u->isAdmin() && isset($readMap[$module])) {
    abort_unless($request->isMethod('GET') && !str_contains($request->path(),'/create') && !str_contains($request->path(),'/edit'),403,'Akses hanya untuk melihat.');
  }
  return $next($request);
 }
}
