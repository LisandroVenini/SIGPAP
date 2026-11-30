<script setup lang="ts">
import { computed } from 'vue';
import type { FilaCronograma } from '@/Components/Cronograma/gantt';

const props = defineProps<{
    filas: FilaCronograma[];
}>();

const DIA_MS = 86_400_000;

function finProyectado(fila: FilaCronograma): string | null {
    const fines = fila.etapas.map((etapa) => etapa.fin_en).filter((fin) => fin !== '');

    return fines.length > 0 ? (fines.sort().at(-1) ?? null) : null;
}

function diasDeRetraso(fila: FilaCronograma): number {
    const fin = finProyectado(fila);

    if (fin === null || fila.fecha_entrega === null) {
        return 0;
    }

    const diferencia = Date.parse(fin.slice(0, 10)) - Date.parse(fila.fecha_entrega.slice(0, 10));

    return Math.max(0, Math.ceil(diferencia / DIA_MS));
}

const ordenadas = computed(() =>
    props.filas
        .map((fila) => ({
            fila,
            fin: finProyectado(fila)?.slice(0, 10) ?? null,
            retraso: diasDeRetraso(fila),
        }))
        .sort((a, b) => b.retraso - a.retraso || a.fila.prioridad - b.fila.prioridad),
);
</script>

<template>
    <section
        class="rounded-lg border border-hairline bg-white p-4"
        data-testid="ordenes-con-riesgo"
    >
        <h2 class="text-sm font-semibold tracking-wider text-steel uppercase">
            Órdenes, avance y retraso proyectado
        </h2>

        <div class="mt-3 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr
                        class="border-b border-hairline text-xs tracking-wider text-steel uppercase"
                    >
                        <th class="px-2 py-2 font-medium">Orden</th>
                        <th class="px-2 py-2 font-medium">Producto</th>
                        <th class="px-2 py-2 font-medium">Etapa actual</th>
                        <th class="px-2 py-2 font-medium">Avance</th>
                        <th class="px-2 py-2 font-medium">Entrega</th>
                        <th class="px-2 py-2 font-medium">Fin proyectado</th>
                        <th class="px-2 py-2 text-right font-medium">Retraso</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="{ fila, fin, retraso } in ordenadas"
                        :key="fila.orden_id"
                        data-testid="fila-orden-riesgo"
                        class="border-b border-hairline/60"
                    >
                        <td class="num px-2 py-2 text-ink">#{{ fila.orden_id }}</td>
                        <td class="px-2 py-2 text-steel">{{ fila.producto }}</td>
                        <td class="px-2 py-2 text-steel">{{ fila.etapa_actual ?? '—' }}</td>
                        <td class="px-2 py-2">
                            <div class="flex items-center gap-2">
                                <div class="h-1.5 w-20 overflow-hidden rounded-full bg-workshop">
                                    <div
                                        class="h-full bg-teja"
                                        :style="{ width: `${Math.min(100, fila.avance)}%` }"
                                    ></div>
                                </div>
                                <span class="num text-xs text-steel"
                                    >{{ Math.round(fila.avance) }}%</span
                                >
                            </div>
                        </td>
                        <td class="num px-2 py-2 text-steel">{{ fila.fecha_entrega ?? '—' }}</td>
                        <td class="num px-2 py-2 text-steel">{{ fin ?? '—' }}</td>
                        <td class="px-2 py-2 text-right">
                            <span
                                class="num rounded-full px-2 py-0.5 text-xs font-medium"
                                :class="
                                    retraso > 0
                                        ? 'bg-oxide/10 text-oxide'
                                        : 'bg-pine-wash text-pine'
                                "
                                data-testid="retraso"
                            >
                                {{ retraso > 0 ? `+${retraso} d` : 'En fecha' }}
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
