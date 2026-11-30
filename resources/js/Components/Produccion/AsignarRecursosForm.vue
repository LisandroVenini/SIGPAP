<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import ErroresDeFormulario from '@/Components/Produccion/ErroresDeFormulario.vue';
import PieDeFormulario from '@/Components/Produccion/PieDeFormulario.vue';
import type {
    MaquinariaDisponible,
    OperarioDisponible,
    Orden,
} from '@/Components/Produccion/ordenes';

const props = defineProps<{
    orden: Orden;
    operarios: OperarioDisponible[];
    maquinarias: MaquinariaDisponible[];
}>();

const emit = defineEmits<{
    cerrar: [];
}>();

const form = useForm({
    operarios: [...props.orden.operario_ids],
    maquinarias: [...props.orden.maquinaria_ids],
});

function guardar(): void {
    form.put(`/produccion/ordenes-de-produccion/${props.orden.id}/recursos`, {
        preserveScroll: true,
        onSuccess: () => {
            emit('cerrar');
        },
    });
}
</script>

<template>
    <div>
        <ErroresDeFormulario :errors="form.errors" />

        <form
            class="mt-4 flex flex-col gap-4"
            data-testid="asignar-recursos-form"
            @submit.prevent="guardar"
        >
            <div
                v-if="orden.etapas.length > 0"
                class="flex flex-col gap-1.5 rounded-control border border-hairline bg-canvas p-3"
            >
                <span class="text-xs font-medium text-steel">Etapas de la hoja de ruta</span>
                <ul class="flex flex-wrap gap-1 text-sm text-ink">
                    <li
                        v-for="etapa in orden.etapas"
                        :key="etapa"
                        class="rounded-full bg-workshop px-2 py-0.5 text-xs"
                    >
                        {{ etapa }}
                    </li>
                </ul>
            </div>

            <div class="flex flex-col gap-2">
                <span class="text-xs font-medium text-steel">Operarios</span>
                <label
                    v-for="operario in props.operarios"
                    :key="operario.id"
                    class="flex items-center gap-2 text-sm text-ink"
                >
                    <input
                        v-model="form.operarios"
                        type="checkbox"
                        :value="operario.id"
                        class="text-teja focus:ring-teja"
                    />
                    {{ operario.nombre }}
                </label>
            </div>

            <div class="flex flex-col gap-2">
                <span class="text-xs font-medium text-steel">Maquinarias</span>
                <label
                    v-for="maquinaria in props.maquinarias"
                    :key="maquinaria.id"
                    class="flex items-center gap-2 text-sm"
                    :class="maquinaria.seleccionable ? 'text-ink' : 'text-clay/70'"
                >
                    <input
                        v-model="form.maquinarias"
                        type="checkbox"
                        :value="maquinaria.id"
                        :disabled="!maquinaria.seleccionable"
                        class="text-teja focus:ring-teja"
                    />
                    {{ maquinaria.nombre }}
                    <span class="text-xs text-steel">({{ maquinaria.estado }})</span>
                </label>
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
