<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import ErroresDeFormulario from '@/Components/Produccion/ErroresDeFormulario.vue';
import PieDeFormulario from '@/Components/Produccion/PieDeFormulario.vue';
import type { Orden } from '@/Components/Produccion/ordenes';

const props = defineProps<{
    orden: Orden;
}>();

const emit = defineEmits<{
    cerrar: [];
}>();

const form = useForm({
    motivo: '',
});

function confirmar(): void {
    form.post(`/produccion/ordenes-de-produccion/${props.orden.id}/anular`, {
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
            data-testid="anular-orden-form"
            @submit.prevent="confirmar"
        >
            <div class="flex flex-col gap-1.5">
                <label for="motivo" class="text-xs font-medium text-steel">Motivo</label>
                <textarea
                    id="motivo"
                    v-model="form.motivo"
                    rows="3"
                    maxlength="255"
                    class="rounded-control border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:ring-2 focus:ring-teja/40 focus:outline-none"
                ></textarea>
            </div>

            <PieDeFormulario
                :procesando="form.processing"
                peligro
                texto="Anular"
                texto-procesando="Anulando…"
                @cancelar="emit('cerrar')"
            />
        </form>
    </div>
</template>
