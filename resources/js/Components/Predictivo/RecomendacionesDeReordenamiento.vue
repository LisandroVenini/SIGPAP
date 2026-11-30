<script setup lang="ts">
export interface Recomendacion {
    orden_id: number;
    producto: string;
    posicion_actual: number;
    posicion_sugerida: number;
    fecha_entrega: string | null;
    inicio_sugerido: string | null;
    dias_retraso_antes: number;
    dias_retraso_despues: number;
    dias_netos_recuperados: number;
    perjudicadas: { orden_id: number; producto: string; dias_extra: number }[];
    mensaje: string;
}

defineProps<{
    recomendaciones: Recomendacion[];
}>();
</script>

<template>
    <section class="rounded-lg border border-hairline bg-white p-4" data-testid="recomendaciones">
        <h2 class="text-sm font-semibold tracking-wider text-steel uppercase">
            Recomendaciones para mitigar retrasos
        </h2>

        <p v-if="recomendaciones.length === 0" class="mt-3 text-sm text-steel">
            No hay reordenamientos que reduzcan los retrasos actuales.
        </p>

        <ul v-else class="mt-3 space-y-3">
            <li
                v-for="recomendacion in recomendaciones"
                :key="recomendacion.orden_id"
                class="rounded-md border border-hairline p-3"
                data-testid="recomendacion"
            >
                <p class="text-sm text-ink">{{ recomendacion.mensaje }}</p>
                <p class="num mt-1 text-xs text-steel">
                    Posición {{ recomendacion.posicion_actual }} →
                    {{ recomendacion.posicion_sugerida }} · retraso
                    {{ recomendacion.dias_retraso_antes }} →
                    {{ recomendacion.dias_retraso_despues }} días
                </p>
            </li>
        </ul>
    </section>
</template>
