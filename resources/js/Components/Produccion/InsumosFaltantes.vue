<script setup lang="ts">
export interface InsumoFaltante {
    articulo: string;
    unidad: string | null;
    falta: number;
}

defineProps<{
    ordenId: number;
    insumos: InsumoFaltante[];
}>();
</script>

<template>
    <div
        :data-testid="`insumos-faltantes-${ordenId}`"
        class="mb-3 rounded border border-amber-200 bg-amber-50 px-3 py-2"
    >
        <p class="text-xs font-semibold text-amber-800">
            Insumos que faltan para producir esta orden
        </p>
        <ul class="mt-1 space-y-0.5">
            <li v-for="insumo in insumos" :key="insumo.articulo" class="text-sm text-ink">
                {{ insumo.articulo }}:
                <span class="num font-medium">{{ insumo.falta }} {{ insumo.unidad ?? '' }}</span>
            </li>
        </ul>
    </div>
</template>
