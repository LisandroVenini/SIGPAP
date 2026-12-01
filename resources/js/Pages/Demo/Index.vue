<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';

type EstadoDelEscenario = 'sin_preparar' | 'preparado' | 'disparado';

interface Escenario {
    clave: string;
    titulo: string;
    descripcion: string;
    guion: string[];
    enlaces: { etiqueta: string; url: string }[];
    acciones: { clave: string; etiqueta: string; ejecutada: boolean }[];
    estado: EstadoDelEscenario;
    mensaje: string | null;
}

defineProps<{ escenarios: Escenario[] }>();

const etiquetasDeEstado: Record<EstadoDelEscenario, string> = {
    sin_preparar: 'Sin preparar',
    preparado: 'Preparado',
    disparado: 'Disparado',
};

const clasesDeEstado: Record<EstadoDelEscenario, string> = {
    sin_preparar: 'bg-workshop text-steel',
    preparado: 'bg-amber/15 text-ink',
    disparado: 'bg-pine/10 text-pine',
};

const procesando = ref<string | null>(null);
const confirmandoReinicio = ref(false);

function ejecutar(clave: string, ruta: string): void {
    procesando.value = clave;

    router.post(
        ruta,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                procesando.value = null;
                confirmandoReinicio.value = false;
            },
        },
    );
}

function preparar(clave: string): void {
    ejecutar(clave, `/demo/${clave}/preparar`);
}

function ejecutarAccion(escenario: string, accion: string): void {
    ejecutar(`${escenario}/${accion}`, `/demo/${escenario}/acciones/${accion}`);
}

function reiniciar(): void {
    ejecutar('reinicio', '/demo/reiniciar');
}
</script>

<template>
    <AppLayout title="Demostración">
        <Head title="Demostración" />

        <div class="space-y-6 p-6">
            <header class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-semibold text-pine">Demostración</h1>
                    <p class="mt-1 max-w-2xl text-sm text-steel">
                        Cada escenario deja el sistema en un estado conocido y luego provoca el
                        hecho real que queremos mostrar. Preparar un escenario reinicia los datos de
                        planta (usuarios, parámetros y auditoría se conservan).
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <template v-if="confirmandoReinicio">
                        <span class="text-sm text-steel">¿Vaciar los datos de planta?</span>
                        <button
                            type="button"
                            data-testid="confirmar-reinicio"
                            class="rounded-md bg-oxide px-3 py-1.5 text-sm font-medium text-white disabled:opacity-60"
                            :disabled="procesando !== null"
                            @click="reiniciar"
                        >
                            {{ procesando === 'reinicio' ? 'Reiniciando…' : 'Sí, reiniciar' }}
                        </button>
                        <button
                            type="button"
                            class="rounded-md border border-hairline px-3 py-1.5 text-sm text-ink hover:bg-workshop"
                            @click="confirmandoReinicio = false"
                        >
                            Cancelar
                        </button>
                    </template>
                    <button
                        v-else
                        type="button"
                        data-testid="reiniciar"
                        class="rounded-md border border-hairline px-3 py-1.5 text-sm text-ink hover:bg-workshop"
                        @click="confirmandoReinicio = true"
                    >
                        Reiniciar datos
                    </button>
                </div>
            </header>

            <p
                v-if="escenarios.length === 0"
                class="rounded-lg border border-hairline bg-white p-6 text-sm text-steel"
                data-testid="sin-escenarios"
            >
                Todavía no hay escenarios registrados.
            </p>

            <section class="grid gap-4 lg:grid-cols-2">
                <article
                    v-for="escenario in escenarios"
                    :key="escenario.clave"
                    class="flex flex-col gap-4 rounded-lg border border-hairline bg-white p-5"
                    data-testid="escenario"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-semibold text-ink">{{ escenario.titulo }}</h2>
                            <p class="mt-1 text-sm text-steel">{{ escenario.descripcion }}</p>
                        </div>
                        <span
                            class="rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
                            :class="clasesDeEstado[escenario.estado]"
                            data-testid="estado-escenario"
                        >
                            {{ etiquetasDeEstado[escenario.estado] }}
                        </span>
                    </div>

                    <ol class="list-decimal space-y-1 pl-5 text-sm text-ink">
                        <li v-for="paso in escenario.guion" :key="paso">{{ paso }}</li>
                    </ol>

                    <p
                        v-if="escenario.mensaje"
                        data-testid="mensaje-escenario"
                        class="rounded-md bg-workshop px-3 py-2 text-sm text-ink"
                    >
                        {{ escenario.mensaje }}
                    </p>

                    <div class="mt-auto flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            data-testid="preparar"
                            class="rounded-md border border-hairline px-3 py-1.5 text-sm text-ink hover:bg-workshop disabled:opacity-60"
                            :disabled="procesando !== null"
                            @click="preparar(escenario.clave)"
                        >
                            {{ procesando === escenario.clave ? 'Trabajando…' : 'Preparar' }}
                        </button>
                        <button
                            v-for="accion in escenario.acciones"
                            :key="accion.clave"
                            type="button"
                            data-testid="accion"
                            class="rounded-md bg-teja px-3 py-1.5 text-sm font-medium text-white hover:bg-teja-deep disabled:opacity-60"
                            :disabled="procesando !== null || escenario.estado === 'sin_preparar'"
                            @click="ejecutarAccion(escenario.clave, accion.clave)"
                        >
                            {{
                                procesando === `${escenario.clave}/${accion.clave}`
                                    ? 'Trabajando…'
                                    : accion.etiqueta
                            }}
                            <span v-if="accion.ejecutada" aria-label="Ya ejecutada">✓</span>
                        </button>
                        <Link
                            v-for="enlace in escenario.enlaces"
                            :key="enlace.url"
                            :href="enlace.url"
                            data-testid="enlace-escenario"
                            class="rounded-md px-2 py-1.5 text-sm text-teja-deep hover:underline"
                        >
                            {{ enlace.etiqueta }} →
                        </Link>
                    </div>
                </article>
            </section>
        </div>
    </AppLayout>
</template>
