<script setup lang="ts">
import InsumosFaltantes from '@/Components/Produccion/InsumosFaltantes.vue';
import type { InsumoFaltante } from '@/Components/Produccion/InsumosFaltantes.vue';
import type { EtapaDetalle } from '@/Components/Produccion/ordenes';

defineProps<{
    ordenId: number;
    etapas: EtapaDetalle[];
    insumosFaltantes: InsumoFaltante[];
}>();

function estadoEtapa(etapa: EtapaDetalle): string {
    if (etapa.producida === 0) {
        return 'Sin iniciar';
    }

    if (etapa.faltante === 0) {
        return 'Completada';
    }

    return 'En curso';
}

function claseBadgeEtapa(estado: string): string {
    const clases: Record<string, string> = {
        'Sin iniciar': 'bg-workshop text-steel',
        'En curso': 'bg-purple-100 text-purple-800',
        Completada: 'bg-pine-wash text-pine',
    };

    return clases[estado] ?? 'bg-workshop text-steel';
}
</script>

<template>
    <div>
        <InsumosFaltantes
            v-if="insumosFaltantes.length > 0"
            :orden-id="ordenId"
            :insumos="insumosFaltantes"
        />
        <table v-if="etapas.length > 0" class="w-full text-left">
            <thead>
                <tr>
                    <th
                        class="px-2 py-1.5 text-[0.625rem] font-semibold tracking-wider text-steel uppercase"
                    >
                        Etapa
                    </th>
                    <th
                        class="px-2 py-1.5 text-[0.625rem] font-semibold tracking-wider text-steel uppercase"
                    >
                        Estado
                    </th>
                    <th
                        class="px-2 py-1.5 text-right text-[0.625rem] font-semibold tracking-wider text-steel uppercase"
                    >
                        Producida
                    </th>
                    <th
                        class="px-2 py-1.5 text-right text-[0.625rem] font-semibold tracking-wider text-steel uppercase"
                    >
                        Rechazadas
                    </th>
                    <th
                        class="px-2 py-1.5 text-right text-[0.625rem] font-semibold tracking-wider text-steel uppercase"
                    >
                        Faltante
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-hairline">
                <tr v-for="etapa in etapas" :key="etapa.etapa_id">
                    <td class="px-2 py-1.5 text-sm text-ink">{{ etapa.nombre }}</td>
                    <td class="px-2 py-1.5 text-sm">
                        <span
                            class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium"
                            :class="claseBadgeEtapa(estadoEtapa(etapa))"
                        >
                            {{ estadoEtapa(etapa) }}
                        </span>
                    </td>
                    <td class="num px-2 py-1.5 text-right text-xs text-steel">
                        {{ etapa.producida }}
                    </td>
                    <td
                        class="num px-2 py-1.5 text-right text-xs"
                        :class="etapa.rechazadas > 0 ? 'text-oxide' : 'text-steel'"
                    >
                        {{ etapa.rechazadas }}
                    </td>
                    <td class="num px-2 py-1.5 text-right text-xs text-steel">
                        {{ etapa.faltante }}
                    </td>
                </tr>
            </tbody>
        </table>
        <p v-else class="px-2 py-1.5 text-sm text-steel">Sin etapas registradas.</p>
    </div>
</template>
