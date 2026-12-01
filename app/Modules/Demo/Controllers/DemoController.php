<?php

namespace App\Modules\Demo\Controllers;

use App\Modules\Demo\Requests\EscenarioRequest;
use App\Modules\Demo\Services\EscenariosDeDemoService;
use App\Modules\Usuarios\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DemoController
{
    public function __construct(private readonly EscenariosDeDemoService $demo) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Demo/Index', $this->demo->panel($this->actor($request)));
    }

    public function reiniciar(Request $request): RedirectResponse
    {
        $this->demo->reiniciar($this->actor($request), $request->ip());

        return back()->with('success', 'Datos de demostración reiniciados.');
    }

    public function preparar(EscenarioRequest $request): RedirectResponse
    {
        $mensaje = $this->demo->preparar($this->actor($request), $request->validated('escenario'), $request->ip());

        return back()->with('success', $mensaje);
    }

    public function ejecutar(EscenarioRequest $request): RedirectResponse
    {
        $mensaje = $this->demo->ejecutar(
            $this->actor($request),
            $request->validated('escenario'),
            (string) $request->route('accion'),
            $request->ip(),
        );

        return back()->with('success', $mensaje);
    }

    private function actor(Request $request): Usuario
    {
        /** @var Usuario $actor */
        $actor = $request->user();

        abort_unless($this->demo->disponiblePara($actor), 403);

        return $actor;
    }
}
