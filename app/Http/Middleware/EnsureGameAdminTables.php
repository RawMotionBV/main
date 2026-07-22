<?php

namespace App\Http\Middleware;

use App\Support\GameAdminSchema;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureGameAdminTables
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $missing = GameAdminSchema::missingTables();

        if ($missing !== []) {
            return response()->view('admin.setup-required', [
                'missing' => $missing,
            ], 503);
        }

        return $next($request);
    }
}
