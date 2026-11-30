<?php

namespace App\Modules\Predictivo\Controllers;

use App\Modules\Predictivo\Models\Recomendacion;
use App\Modules\Predictivo\Requests\AplicarRecomendacionRequest;
use App\Modules\Predictivo\Requests\DescartarRecomendacionRequest;
use App\Modules\Predictivo\Requests\FiltrosRecomendacionesRequest;
use App\Modules\Predictivo\Services\ConsultarRecomendacionesService;
use App\Modules\Predictivo\Services\GenerarRecomendacionesService;
use App\Modules\Predictivo\Services\GestionRecomendacionesService;
use App\Modules\Usuarios\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RecomendacionController
{
    public function __construct(
        private readonly ConsultarRecomendacionesService $centro,
        private readonly GestionRecomendacionesService $gestion,
        private readonly GenerarRecomendacionesService $generador,
    ) {}

    public function index(FiltrosRecomendacionesRequest $request): Response
    {
        /** @var Usuario $actor */
        $actor = $request->user();

        abort_unless($this->gestion->puedeVer($actor), 403);

        $this->generador->generarSiCorresponde();

        return Inertia::render('Predictivo/Recomendaciones/Index', $this->centro->para($actor, $request->validated()));
    }

    public function recalcular(Request $request): RedirectResponse
    {
        /** @var Usuario $actor */
        $actor = $request->user();

        abort_unless($this->gestion->puedeVer($actor), 403);

        $this->generador->generar();

        return back()->with('success', 'Recomendaciones recalculadas.');
    }

    public function aplicar(AplicarRecomendacionRequest $request, Recomendacion $recomendacion): RedirectResponse
    {
        /** @var Usuario $actor */
        $actor = $request->user();

        abort_unless($this->gestion->puedeDecidir($actor, $recomendacion), 403);

        $this->gestion->aplicar($actor, $recomendacion, $request->validated(), $request->ip());

        // Applying changes the data the others were calculated on.
        $this->generador->generar();

        return back()->with('success', 'Recomendación aplicada.');
    }

    public function descartar(DescartarRecomendacionRequest $request, Recomendacion $recomendacion): RedirectResponse
    {
        /** @var Usuario $actor */
        $actor = $request->user();

        abort_unless($this->gestion->puedeDecidir($actor, $recomendacion), 403);

        $this->gestion->descartar(
            $actor,
            $recomendacion,
            $request->validated('motivo'),
            $request->validated('detalle'),
            $request->ip(),
        );

        return back()->with('success', 'Recomendación descartada.');
    }
}
