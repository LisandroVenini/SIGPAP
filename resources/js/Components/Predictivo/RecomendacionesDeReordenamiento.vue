<script setup lang="ts">
export interface ResumenDeReordenamientos {
    cantidad: number;
    dias_recuperables: number;
}

defineProps<{
    resumen: ResumenDeReordenamientos;
}>();
</script>

<template>
    <section class="rounded-lg border border-hairline bg-white p-4" data-testid="recomendaciones">
        <h2 class="text-sm font-semibold tracking-wider text-steel uppercase">
            Recomendaciones para mitigar retrasos
        </h2>

        <p v-if="resumen.cantidad === 0" class="mt-3 text-sm text-steel">
            No hay reordenamientos que reduzcan los retrasos actuales.
        </p>

        <div v-else class="mt-3 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-ink" data-testid="resumen-reordenamientos">
                Hay {{ resumen.cantidad }}
                {{
                    resumen.cantidad === 1
                        ? 'reordenamiento recomendado'
                        : 'reordenamientos recomendados'
                }}
                que recuperarían {{ resumen.dias_recuperables }} días de retraso.
            </p>
            <a
                href="/predictivo/recomendaciones?tipo=reordenar_cola"
                data-testid="ver-reordenamientos"
                class="rounded-md border border-hairline bg-white px-3 py-1.5 text-sm text-ink hover:bg-workshop"
            >
                Ver en el Centro de recomendaciones
            </a>
        </div>
    </section>
</template>
