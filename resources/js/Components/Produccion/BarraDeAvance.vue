<script setup lang="ts">
import { computed } from 'vue';
import type { EtapaDetalle } from '@/Components/Produccion/ordenes';

const props = defineProps<{
    etapas: EtapaDetalle[];
    requerida: number;
    avance: number;
}>();

const segmentos = computed(() =>
    props.etapas.map((etapa) => ({
        id: etapa.etapa_id,
        titulo: `${etapa.nombre}: ${etapa.producida} de ${props.requerida}`,
        relleno: props.requerida > 0 ? Math.min(100, (etapa.producida / props.requerida) * 100) : 0,
    })),
);
</script>

<template>
    <div class="flex items-center justify-end gap-2" data-testid="barra-de-avance">
        <div
            class="flex h-2 w-24 gap-0.5 overflow-hidden rounded-full"
            role="progressbar"
            aria-label="Avance de la orden"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-valuenow="Math.round(avance)"
        >
            <div
                v-for="segmento in segmentos"
                :key="segmento.id"
                class="h-full flex-1 bg-workshop"
                :title="segmento.titulo"
                data-testid="segmento-de-avance"
            >
                <div class="h-full bg-teja" :style="{ width: `${segmento.relleno}%` }"></div>
            </div>
        </div>
        <span class="num w-10 text-right text-xs">{{ Math.round(avance) }}%</span>
    </div>
</template>
