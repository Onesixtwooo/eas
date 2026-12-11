<?php

namespace App\Http\Middleware;

use App\Models\SystemSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSystemAvailable
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowedDuringMaintenance = in_array($request->route()?->getName(), [
            'login', 'login.attempt', 'password.request', 'password.email', 'password.reset', 'password.update',
        ], true);

        if (SystemSetting::valueFor('maintenance_mode', '0') === '1'
            && ! ($allowedDuringMaintenance || (auth()->check() && auth()->user()->hasRole('admin')))) {
            return response()->view('maintenance', status: 503);
        }

        return $next($request);
    }
}
