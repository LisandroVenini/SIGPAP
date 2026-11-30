<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import PieDeFormulario from '@/Components/Produccion/PieDeFormulario.vue';
import { puedeRegistrarCalidad } from '@/Components/Produccion/ordenes';
import type { Orden } from '@/Components/Produccion/ordenes';

const props = defineProps<{
    orden: Orden;
}>();

const emit = defineEmits<{
    cerrar: [];
}>();

const form = useForm({
    parte_diario_id: '' as string | number,
    cantidad_rechazada: '' as string | number,
    motivo: '',
});

const maximoRechazadas = computed<number | undefined>(() => {
    if (form.parte_diario_id !== '') {
        const parte = props.orden.partes.find(
            (registro) => String(registro.id) === String(form.parte_diario_id),
        );

        return parte ? Number(parte.cantidad) : undefined;
    }

    return Number(props.orden.conformado_ultima_etapa);
});

const resumen = computed(() => {
    const controles = props.orden.controles;
    const rechazadas = controles.reduce((total, control) => total + control.rechazada, 0);
    const ultimo = controles[0] ?? null;
    const unidadesDelUltimo = ultimo ? ultimo.aprobada + ultimo.rechazada : 0;
    const porcentajeDelUltimo =
        ultimo && unidadesDelUltimo > 0
            ? Math.round((ultimo.rechazada / unidadesDelUltimo) * 10000) / 100
            : 0;

    return {
        controles: controles.length,
        rechazadas,
        ultimoPorcentaje: porcentajeDelUltimo,
    };
});

function guardar(): void {
    form.post(`/produccion/ordenes-de-produccion/${props.orden.id}/calidad`, {
        preserveScroll: true,
        onSuccess: () => {
            emit('cerrar');
        },
    });
}
</script>

<template>
    <div>
        <div class="mt-4 flex flex-col gap-3" data-testid="historial-calidad">
            <div
                class="grid gap-2 rounded-control border border-hairline bg-canvas p-3 text-sm text-ink sm:grid-cols-3"
            >
                <div class="flex justify-between sm:flex-col">
                    <span class="text-steel">Controles</span>
                    <span class="font-mono">{{ resumen.controles }}</span>
                </div>
                <div class="flex justify-between sm:flex-col">
                    <span class="text-steel">Total rechazado</span>
                    <span class="font-mono" :class="resumen.rechazadas > 0 ? 'text-oxide' : ''">{{
                        resumen.rechazadas
                    }}</span>
                </div>
                <div class="flex justify-between sm:flex-col">
                    <span class="text-steel">Último rechazo</span>
                    <span class="font-mono">{{ resumen.ultimoPorcentaje }}%</span>
                </div>
            </div>

            <div
                v-if="orden.controles.length === 0"
                class="rounded-control border border-dashed border-hairline px-3 py-4 text-center text-xs text-steel"
            >
                Todavía no hay controles de calidad registrados para esta orden.
            </div>

            <div v-else class="overflow-x-auto rounded-control border border-hairline">
                <table class="w-full text-left" data-testid="controles-calidad-orden">
                    <thead class="border-b border-hairline bg-workshop">
                        <tr>
                            <th
                                class="px-3 py-2 text-[0.625rem] font-semibold tracking-wider text-steel uppercase"
                            >
                                Fecha
                            </th>
                            <th
                                class="px-3 py-2 text-[0.625rem] font-semibold tracking-wider text-steel uppercase"
                            >
                                Etapa
                            </th>
                            <th
                                class="px-3 py-2 text-right text-[0.625rem] font-semibold tracking-wider text-steel uppercase"
                            >
                                Aprobadas
                            </th>
                            <th
                                class="px-3 py-2 text-right text-[0.625rem] font-semibold tracking-wider text-steel uppercase"
                            >
                                Rechazadas
                            </th>
                            <th
                                class="px-3 py-2 text-[0.625rem] font-semibold tracking-wider text-steel uppercase"
                            >
                                Motivo
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline">
                        <tr v-for="control in orden.controles" :key="control.id">
                            <td class="num px-3 py-2 text-xs text-steel">
                                {{ control.fecha ?? '—' }}
                            </td>
                            <td class="px-3 py-2 text-sm text-ink">
                                {{ control.etapa ?? 'Orden completa' }}
                            </td>
                            <td class="num px-3 py-2 text-right text-xs text-steel">
                                {{ control.aprobada }}
                            </td>
                            <td
                                class="num px-3 py-2 text-right text-xs"
                                :class="control.rechazada > 0 ? 'text-oxide' : 'text-steel'"
                            >
                                {{ control.rechazada }}
                            </td>
                            <td class="px-3 py-2 text-xs text-steel">
                                {{ control.motivo ?? '—' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <form
            v-if="puedeRegistrarCalidad(orden.estado)"
            class="mt-4 flex flex-col gap-4"
            data-testid="calidad-form"
            @submit.prevent="guardar"
        >
            <div class="flex flex-col gap-1.5">
                <label for="parte_diario_id" class="text-xs font-medium text-steel">Parte</label>
                <select
                    id="parte_diario_id"
                    v-model="form.parte_diario_id"
                    class="rounded-control border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:ring-2 focus:ring-teja/40 focus:outline-none"
                >
                    <option value="">Orden completa</option>
                    <option v-for="parte in orden.partes" :key="parte.id" :value="parte.id">
                        {{ parte.etapa }} — {{ parte.cantidad }}
                    </option>
                </select>
                <div v-if="form.errors.parte_diario_id" class="text-xs text-oxide">
                    {{ form.errors.parte_diario_id }}
                </div>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="cantidad_rechazada" class="text-xs font-medium text-steel"
                    >Cantidad rechazada</label
                >
                <input
                    id="cantidad_rechazada"
                    v-model="form.cantidad_rechazada"
                    type="number"
                    step="0.01"
                    min="0"
                    :max="maximoRechazadas"
                    required
                    class="rounded-control border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:ring-2 focus:ring-teja/40 focus:outline-none"
                />
                <div v-if="form.errors.cantidad_rechazada" class="text-xs text-oxide">
                    {{ form.errors.cantidad_rechazada }}
                </div>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="motivo_calidad" class="text-xs font-medium text-steel"
                    >Motivo del rechazo</label
                >
                <textarea
                    id="motivo_calidad"
                    v-model="form.motivo"
                    rows="3"
                    maxlength="255"
                    class="rounded-control border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:ring-2 focus:ring-teja/40 focus:outline-none"
                ></textarea>
                <div v-if="form.errors.motivo" class="text-xs text-oxide">
                    {{ form.errors.motivo }}
                </div>
            </div>

            <PieDeFormulario
                :procesando="form.processing"
                texto="Guardar"
                texto-procesando="Guardando…"
                @cancelar="emit('cerrar')"
            />
        </form>
    </div>
</template>
