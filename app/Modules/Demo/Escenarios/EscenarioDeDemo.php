<?php

namespace App\Modules\Demo\Escenarios;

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

    /** Label of the trigger button, or null when the audience does the step live. */
    public function etiquetaDeDisparo(): ?string;

    /** Seed the "before" state. The database already holds the clean base. */
    public function preparar(): void;

    /**
     * Run the business event and return a message for the presenter.
     */
    public function disparar(): string;
}
