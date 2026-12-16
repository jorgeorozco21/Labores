<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAccesoRuta
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $urlActual = '/'.trim($request->path(), '/');

        if ($urlActual === '/'){
            $urlActual = '/';
        }

        $accesos = session('accesos');

        $tieneAcceso = collect($accesos)->contains(function ($acceso) use ($urlActual) {
            $urlPermitida = '/' . trim($acceso['url'] ?? '', '/');

            return $urlActual === $urlPermitida;
        });

        if (!$tieneAcceso){
            if ($request->expectsJson()) {
                return response()->json(['message' => 'No tienes acceso a esta área.'], 403);
            }

            return redirect('/seleccionar-tipo-usuario')->with('error', 'No tienes acceso a esta área.');
        }

        return $next($request);
    }
}
