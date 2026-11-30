<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import GanttTimeline from '@/Components/Cronograma/GanttTimeline.vue';
import type { FilaCronograma } from '@/Components/Cronograma/gantt';
import { lunesDe } from '@/Components/Cronograma/gantt';
import AplicarRecomendacionDialog from '@/Components/Predictivo/AplicarRecomendacionDialog.vue';
import AppLayout from '@/Layouts/AppLayout.vue';

interface Producto {
    id: number;
    codigo_sku: string;
    descripcion: string;
    unidad: string | null;
}

interface Retraso {
    orden_id: number;
    producto: string;
    fecha_entrega: string | null;
    dias_retraso: number;
}

interface Resultado {
    escenario_id: number | null;
    viable: boolean;
    motivo: string | null;
    pedido: {
        articulo_id: number;
        articulo: string | null;
        cantidad: number;
        fecha_limite: string;
        fecha_fin_proyectada: string | null;
        posicion: number;
    };
    retrasos: Retraso[];
    impacto_proyectado: number;
    cronograma: { inicio: string; hoy: string; dias: number; filas: FilaCronograma[] } | null;
}

interface Veredicto {
    veredicto: 'aceptar' | 'aceptar_con_condiciones' | 'rechazar' | 'no_evaluable';
    titulo: string;
    mensaje: string;
    posicion_evaluada: number;
    mejor_posicion: number | null;
    fecha_minima_viable: string | null;
    ordenes_a_renegociar: {
        orden_id: number;
        producto: string;
        fecha_entrega: string | null;
        dias_retraso: number;
    }[];
    impacto_dias: number;
    tolerancia_dias: number;
    recomendacion_id: number | null;
}

interface Filtros {
    articulo_id: number | string | null;
    cantidad: number | string | null;
    fecha_limite: string | null;
    posicion: number | string | null;
}

interface OrdenEnCola {
    posicion: number;
    orden_id: number;
    producto: string;
}

interface Reordenamiento {
    id: number;
    titulo: string;
    mensaje: string;
    urgencia: string;
    urgencia_etiqueta: string;
    impacto_dias: number | null;
    evidencia: {
        posicion_actual?: number;
        posicion_sugerida?: number;
        dias_retraso_antes?: number;
        dias_retraso_despues?: number;
        ordenes_perjudicadas?: { orden_id: number; producto: string; dias_extra: number }[];
    };
    motivos_al_aplicar: string[];
    puede_decidir: boolean;
}

const props = defineProps<{
    productos: Producto[];
    reordenamientos?: Reordenamiento[];
    resultado: Resultado | null;
    veredicto?: Veredicto | null;
    cola: OrdenEnCola[];
    filtros: Filtros;
}>();

const form = useForm({
    articulo_id: props.filtros.articulo_id ?? '',
    cantidad: props.filtros.cantidad ?? '',
    fecha_limite: props.filtros.fecha_limite ?? '',
    posicion: props.filtros.posicion ?? 1,
});

const formAplicar = useForm({ motivo: '', detalle: '' });
const aplicando = ref<Reordenamiento | null>(null);
const erroresAplicar = computed(() => Object.values(formAplicar.errors));

function abrirAplicar(reordenamiento: Reordenamiento): void {
    formAplicar.reset();
    formAplicar.clearErrors();
    formAplicar.motivo = reordenamiento.motivos_al_aplicar[0] ?? '';
    formAplicar.detalle = '';
    aplicando.value = reordenamiento;
}

function confirmarAplicar(): void {
    if (aplicando.value === null) {
        return;
    }

    formAplicar.post(`/predictivo/recomendaciones/${aplicando.value.id}/aplicar`, {
        preserveScroll: true,
        onSuccess: () => {
            aplicando.value = null;
        },
    });
}

function simular(): void {
    form.post('/predictivo/simulador', { preserveScroll: true });
}

const clasesDelVeredicto: Record<Veredicto['veredicto'], string> = {
    aceptar: 'border-pine/30 bg-pine-wash text-pine',
    aceptar_con_condiciones: 'border-amber-300 bg-amber-50 text-amber-800',
    rechazar: 'border-oxide/40 bg-oxide/5 text-oxide',
    no_evaluable: 'border-hairline bg-workshop text-steel',
};

function probarPosicion(posicion: number): void {
    form.posicion = posicion;
    simular();
}

function motivoInviable(resultado: Resultado): string {
    return resultado.motivo === 'articulo_sin_ruta'
        ? 'El artículo no tiene hoja de ruta configurada.'
        : 'El pedido no llega a la fecha límite pedida.';
}
</script>

<template>
    <AppLayout title="Simulador Predictivo">
        <Head title="Simulador Predictivo" />

        <div class="space-y-6 p-6">
            <header>
                <h1 class="text-2xl font-semibold text-pine">Simulador Predictivo</h1>
                <p class="mt-1 text-sm text-steel">
                    Simulá un pedido urgente con prioridad 1 y mirá el efecto dominó sobre el
                    cronograma. No modifica ninguna orden real.
                </p>
            </header>

            <section class="rounded-lg border border-hairline bg-white p-4">
                <form class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" @submit.prevent="simular">
                    <label class="flex flex-col gap-1 text-sm text-steel">
                        Artículo
                        <select
                            v-model="form.articulo_id"
                            class="rounded-md border border-hairline px-2 py-1.5 text-sm"
                        >
                            <option value="">Elegí un producto</option>
                            <option
                                v-for="producto in productos"
                                :key="producto.id"
                                :value="producto.id"
                            >
                                {{ producto.descripcion }}
                            </option>
                        </select>
                        <span v-if="form.errors.articulo_id" class="text-xs text-oxide">
                            {{ form.errors.articulo_id }}
                        </span>
                    </label>

                    <label class="flex flex-col gap-1 text-sm text-steel">
                        Cantidad
                        <input
                            v-model="form.cantidad"
                            type="number"
                            min="1"
                            step="1"
                            class="rounded-md border border-hairline px-2 py-1.5 text-sm"
                        />
                        <span v-if="form.errors.cantidad" class="text-xs text-oxide">
                            {{ form.errors.cantidad }}
                        </span>
                    </label>

                    <label class="flex flex-col gap-1 text-sm text-steel">
                        Fecha límite
                        <input
                            v-model="form.fecha_limite"
                            type="date"
                            class="rounded-md border border-hairline px-2 py-1.5 text-sm"
                        />
                        <span v-if="form.errors.fecha_limite" class="text-xs text-oxide">
                            {{ form.errors.fecha_limite }}
                        </span>
                    </label>

                    <label class="flex flex-col gap-1 text-sm text-steel">
                        Posición en la cola
                        <select
                            v-model="form.posicion"
                            data-testid="posicion"
                            class="rounded-md border border-hairline px-2 py-1.5 text-sm"
                        >
                            <option :value="1">Al principio (antes de todas)</option>
                            <option
                                v-for="orden in cola"
                                :key="orden.orden_id"
                                :value="orden.posicion + 1"
                            >
                                Después de #{{ orden.orden_id }} · {{ orden.producto }}
                            </option>
                        </select>
                        <span v-if="form.errors.posicion" class="text-xs text-oxide">
                            {{ form.errors.posicion }}
                        </span>
                    </label>

                    <div class="flex items-end">
                        <button
                            type="submit"
                            data-testid="simular"
                            class="rounded-md bg-teja px-4 py-1.5 text-sm font-medium text-white hover:bg-teja-deep disabled:opacity-60"
                            :disabled="form.processing"
                        >
                            Ejecutar simulación
                        </button>
                    </div>
                </form>
            </section>

            <section
                v-if="(reordenamientos ?? []).length > 0"
                class="rounded-lg border border-hairline bg-white p-4"
                data-testid="reordenamientos"
            >
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="text-sm font-semibold tracking-wider text-steel uppercase">
                        Reordenar la cola
                    </h2>
                    <a
                        href="/predictivo/recomendaciones?tipo=reordenar_cola"
                        class="text-xs text-steel underline"
                    >
                        Ver en el Centro de recomendaciones
                    </a>
                </div>

                <ul class="mt-3 space-y-3">
                    <li
                        v-for="reordenamiento in reordenamientos"
                        :key="reordenamiento.id"
                        class="rounded-md border border-hairline p-3"
                        data-testid="reordenamiento"
                    >
                        <p class="text-sm font-medium text-ink">{{ reordenamiento.titulo }}</p>
                        <p class="mt-1 text-sm text-steel">{{ reordenamiento.mensaje }}</p>
                        <p class="num mt-1 text-xs text-steel">
                            Posición {{ reordenamiento.evidencia.posicion_actual }} →
                            {{ reordenamiento.evidencia.posicion_sugerida }} · retraso
                            {{ reordenamiento.evidencia.dias_retraso_antes }} →
                            {{ reordenamiento.evidencia.dias_retraso_despues }} días
                        </p>
                        <p
                            v-if="(reordenamiento.evidencia.ordenes_perjudicadas ?? []).length > 0"
                            class="mt-1 text-xs text-oxide"
                            data-testid="perjudicadas"
                        >
                            Retrasa:
                            <span
                                v-for="otra in reordenamiento.evidencia.ordenes_perjudicadas"
                                :key="otra.orden_id"
                                class="mr-2"
                            >
                                #{{ otra.orden_id }} {{ otra.producto }} (+{{ otra.dias_extra }} d)
                            </span>
                        </p>
                        <div class="mt-2">
                            <button
                                v-if="reordenamiento.puede_decidir"
                                type="button"
                                data-testid="aplicar-reordenamiento"
                                class="rounded-md bg-teja px-3 py-1.5 text-sm font-medium text-white hover:bg-teja-deep"
                                @click="abrirAplicar(reordenamiento)"
                            >
                                Aplicar
                            </button>
                            <p
                                v-else
                                class="text-xs text-steel"
                                data-testid="sin-permiso-reordenar"
                            >
                                Lo aplica quien gestiona la producción.
                            </p>
                        </div>
                    </li>
                </ul>
            </section>

            <section
                v-if="resultado === null"
                class="rounded-lg border border-dashed border-hairline bg-workshop px-6 py-10 text-center"
            >
                <p class="text-sm text-steel">
                    Elegí un artículo, una cantidad y una fecha límite para ver el impacto.
                </p>
            </section>

            <template v-else>
                <section
                    data-testid="resultado"
                    class="rounded-lg border p-4"
                    :class="
                        resultado.viable
                            ? 'border-pine/30 bg-pine-wash'
                            : 'border-oxide/40 bg-oxide/5'
                    "
                >
                    <p
                        class="text-sm font-semibold"
                        :class="resultado.viable ? 'text-pine' : 'text-oxide'"
                    >
                        {{ resultado.viable ? 'Escenario viable' : 'Escenario inviable' }}
                    </p>
                    <p class="mt-1 text-sm text-steel">
                        <template v-if="resultado.viable">
                            El pedido se proyecta para el
                            {{ resultado.pedido.fecha_fin_proyectada }}, en la posición
                            {{ resultado.pedido.posicion }} de la cola.
                        </template>
                        <template v-else>
                            {{ motivoInviable(resultado) }}
                        </template>
                    </p>
                </section>

                <section
                    v-if="veredicto"
                    class="rounded-lg border p-4"
                    :class="clasesDelVeredicto[veredicto.veredicto]"
                    data-testid="veredicto"
                >
                    <p class="text-xs font-semibold tracking-wider uppercase">Veredicto</p>
                    <h2 class="mt-1 text-lg font-semibold" data-testid="veredicto-titulo">
                        {{ veredicto.titulo }}
                    </h2>
                    <p class="mt-1 text-sm text-ink">{{ veredicto.mensaje }}</p>

                    <p
                        v-if="veredicto.fecha_minima_viable"
                        class="num mt-2 text-sm text-ink"
                        data-testid="fecha-minima"
                    >
                        Fecha mínima viable: {{ veredicto.fecha_minima_viable }}
                    </p>

                    <ul
                        v-if="veredicto.ordenes_a_renegociar.length > 0"
                        class="mt-2 list-disc space-y-0.5 pl-5 text-sm text-ink"
                        data-testid="ordenes-a-renegociar"
                    >
                        <li v-for="orden in veredicto.ordenes_a_renegociar" :key="orden.orden_id">
                            #{{ orden.orden_id }} · {{ orden.producto }}: entrega
                            {{ orden.fecha_entrega }}, +{{ orden.dias_retraso }} d
                        </li>
                    </ul>

                    <div class="mt-3 flex flex-wrap gap-2">
                        <button
                            v-if="veredicto.mejor_posicion !== null"
                            type="button"
                            data-testid="probar-posicion"
                            class="rounded-md bg-teja px-3 py-1.5 text-sm font-medium text-white hover:bg-teja-deep disabled:opacity-60"
                            :disabled="form.processing"
                            @click="probarPosicion(veredicto.mejor_posicion)"
                        >
                            Probar la posición {{ veredicto.mejor_posicion }}
                        </button>
                        <a
                            v-if="veredicto.recomendacion_id !== null"
                            href="/predictivo/recomendaciones"
                            data-testid="ir-al-centro"
                            class="rounded-md border border-hairline bg-white px-3 py-1.5 text-sm text-ink hover:bg-workshop"
                        >
                            Decidir en el Centro de recomendaciones
                        </a>
                    </div>
                </section>

                <section
                    v-if="resultado.cronograma !== null"
                    class="rounded-lg border border-hairline bg-white p-4"
                    data-testid="cronograma-simulado"
                >
                    <h2 class="text-sm font-semibold tracking-wider text-steel uppercase">
                        Cronograma con el pedido simulado
                    </h2>
                    <p class="mt-1 text-xs text-steel">
                        El pedido simulado entra en la posición {{ resultado.pedido.posicion }}; las
                        órdenes siguientes se corren según su duración.
                    </p>
                    <div class="mt-3">
                        <GanttTimeline
                            :filas="resultado.cronograma.filas"
                            :desde="lunesDe(resultado.cronograma.hoy)"
                            :dias="14"
                            :hoy="resultado.cronograma.hoy"
                        />
                    </div>
                </section>

                <section class="rounded-lg border border-hairline bg-white p-4">
                    <h2 class="text-sm font-semibold tracking-wider text-steel uppercase">
                        Órdenes que se retrasarían
                    </h2>

                    <p v-if="resultado.retrasos.length === 0" class="mt-3 text-sm text-steel">
                        No se retrasa ninguna orden existente.
                    </p>

                    <div v-else class="mt-3 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr
                                    class="border-b border-hairline text-xs tracking-wider text-steel uppercase"
                                >
                                    <th class="px-2 py-2 font-medium">Orden</th>
                                    <th class="px-2 py-2 font-medium">Producto</th>
                                    <th class="px-2 py-2 font-medium">Entrega</th>
                                    <th class="px-2 py-2 font-medium">Días de retraso</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="retraso in resultado.retrasos"
                                    :key="retraso.orden_id"
                                    data-testid="fila-retraso"
                                    class="border-b border-hairline/60"
                                >
                                    <td class="num px-2 py-2 text-ink">#{{ retraso.orden_id }}</td>
                                    <td class="px-2 py-2 text-steel">{{ retraso.producto }}</td>
                                    <td class="num px-2 py-2 text-steel">
                                        {{ retraso.fecha_entrega ?? '—' }}
                                    </td>
                                    <td class="num px-2 py-2 font-medium text-oxide">
                                        {{ retraso.dias_retraso }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <p class="mt-3 text-sm text-steel">
                            Impacto acumulado: {{ resultado.impacto_proyectado }} días.
                        </p>
                    </div>
                </section>
            </template>
        </div>
        <AplicarRecomendacionDialog
            v-if="aplicando !== null"
            v-model:motivo="formAplicar.motivo"
            v-model:detalle="formAplicar.detalle"
            :mensaje="aplicando.mensaje"
            :motivos="aplicando.motivos_al_aplicar"
            :errores="erroresAplicar"
            :procesando="formAplicar.processing"
            @confirmar="confirmarAplicar"
            @cancelar="aplicando = null"
        />
    </AppLayout>
</template>
