<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import DatePicker from '@/Components/DatePicker.vue';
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
    fecha_prevista_inicio: props.orden.fecha_prevista_inicio ?? '',
    liberar_reservas: false,
    motivo: '',
});

function guardar(): void {
    form.post(`/produccion/ordenes-de-produccion/${props.orden.id}/posponer`, {
        preserveScroll: true,
        onSuccess: () => {
            emit('cerrar');
        },
    });
}
</script>

<template>
    <form
        class="mt-4 flex flex-col gap-4"
        data-testid="posponer-orden-form"
        @submit.prevent="guardar"
    >
        <div class="flex flex-col gap-1.5">
            <label for="fecha_prevista_inicio" class="text-xs font-medium text-steel"
                >Nueva fecha prevista de inicio</label
            >
            <DatePicker
                id="fecha_prevista_inicio"
                v-model="form.fecha_prevista_inicio"
                :min="hoy"
            />
            <div v-if="form.errors.fecha_prevista_inicio" class="text-xs text-oxide">
                {{ form.errors.fecha_prevista_inicio }}
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm text-ink">
            <input
                v-model="form.liberar_reservas"
                type="checkbox"
                class="rounded border-hairline text-teja focus:ring-teja"
            />
            Devolver reservas vigentes al stock
        </label>

        <div class="flex flex-col gap-1.5">
            <label for="motivo_posponer" class="text-xs font-medium text-steel">Motivo</label>
            <textarea
                id="motivo_posponer"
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
            texto="Posponer"
            texto-procesando="Guardando…"
            @cancelar="emit('cerrar')"
        />
    </form>
</template>
