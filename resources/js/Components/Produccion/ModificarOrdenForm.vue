<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import DatePicker from '@/Components/DatePicker.vue';
import ErroresDeFormulario from '@/Components/Produccion/ErroresDeFormulario.vue';
import PieDeFormulario from '@/Components/Produccion/PieDeFormulario.vue';
import type { Orden } from '@/Components/Produccion/ordenes';
import { hoyISO } from '@/lib/fechas';

const props = defineProps<{
    orden: Orden;
}>();

const emit = defineEmits<{
    cerrar: [];
}>();

const hoy = hoyISO();

const form = useForm({
    cantidad: String(props.orden.cantidad_requerida),
    fecha_entrega: props.orden.fecha_entrega,
});

function guardar(): void {
    form.put(`/produccion/ordenes-de-produccion/${props.orden.id}`, {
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
            data-testid="modificar-orden-form"
            @submit.prevent="guardar"
        >
            <div class="flex flex-col gap-1.5">
                <label for="cantidad" class="text-xs font-medium text-steel">Cantidad</label>
                <input
                    id="cantidad"
                    v-model="form.cantidad"
                    type="number"
                    step="0.01"
                    min="0.01"
                    required
                    class="rounded-control border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:ring-2 focus:ring-teja/40 focus:outline-none"
                />
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="fecha_entrega_modificar" class="text-xs font-medium text-steel"
                    >Fecha de entrega</label
                >
                <DatePicker
                    id="fecha_entrega_modificar"
                    v-model="form.fecha_entrega"
                    :min="hoy"
                    required
                />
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
