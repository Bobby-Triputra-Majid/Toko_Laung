<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** NFR-02: hak akses berbasis peran. Pemakaian: ->middleware('peran:owner') */
class CekPeran
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        if (! $request->user() || ! in_array($request->user()->peran, $peran, true)) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        return $next($request);
    }
}
