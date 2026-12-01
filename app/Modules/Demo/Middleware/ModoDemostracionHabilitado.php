<?php

namespace App\Modules\Demo\Middleware;

use App\Modules\Demo\Services\EscenariosDeDemoService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The demo panel resets transactional data, so it answers 404 unless it was
 * explicitly enabled in a local environment.
 */
class ModoDemostracionHabilitado
{
    public function __construct(private readonly EscenariosDeDemoService $demo) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->demo->habilitado(), 404);

        return $next($request);
    }
}
