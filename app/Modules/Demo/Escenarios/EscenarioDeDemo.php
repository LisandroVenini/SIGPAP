<?php

namespace App\Modules\Demo\Escenarios;

use App\Modules\Usuarios\Models\Usuario;

/**
 * One demonstration scenario: it leaves the system in a known "before" state
 * and then triggers the real business event that the audience should see.
 *
 * Scenarios never fake results: they seed data and run the same services,
 * jobs and commands that run in production.
 */
interface EscenarioDeDemo
{
    /** URL-safe key, unique among scenarios. */
    public function clave(): string;

    public function titulo(): string;

    /** What the scenario demonstrates, in one sentence. */
    public function descripcion(): string;

    /**
     * Talking points in presentation order.
     *
     * @return array<int, string>
     */
    public function guion(): array;

    /**
     * Screens worth opening next.
     *
     * @return array<int, array{etiqueta: string, url: string}>
     */
    public function enlaces(): array;

    /**
     * Buttons of the scenario in presentation order. Empty when the audience
     * does the step live.
     *
     * @return array<int, array{clave: string, etiqueta: string}>
     */
    public function acciones(): array;

    /** Seed the "before" state. The database already holds the clean base. */
    public function preparar(Usuario $actor): void;

    /**
     * Run one business event and return a message for the presenter. It must
     * refuse, with a validation error, an action whose precondition is not met.
     */
    public function ejecutar(Usuario $actor, string $accion): string;
}
