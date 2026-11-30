<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import PieDeFormulario from '@/Components/Produccion/PieDeFormulario.vue';
import type { Orden } from '@/Components/Produccion/ordenes';

const props = defineProps<{
    orden: Orden;
}>();

const emit = defineEmits<{
    cerrar: [];
}>();

const page = usePage<{ errors: Record<string, string> }>();

const form = useForm({
    unidades_finales: props.orden.cantidad_requerida as string | number,
});

function guardar(): void {
    form.post(`/produccion/ordenes-de-produccion/${props.orden.id}/cerrar`, {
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
        data-testid="cerrar-orden-form"
        @submit.prevent="guardar"
    >
        <div
            class="flex flex-col gap-2 rounded-control border border-hairline bg-canvas p-3 text-sm text-ink"
        >
            <div class="flex justify-between">
                <span class="text-steel">Requerido</span>
                <span class="font-mono">{{ orden.cantidad_requerida }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-steel">Conformado última etapa</span>
                <span class="font-mono">{{ orden.conformado_ultima_etapa }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-steel">Aprobadas</span>
                <span class="font-mono">{{ orden.aprobadas_ultima_etapa ?? '—' }}</span>
            </div>
        </div>

        <div class="flex flex-col gap-1.5">
            <label for="unidades_finales" class="text-xs font-medium text-steel"
                >Unidades finales</label
            >
            <input
                id="unidades_finales"
                v-model="form.unidades_finales"
                type="number"
                step="0.01"
                min="0.01"
                required
                class="rounded-control border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:ring-2 focus:ring-teja/40 focus:outline-none"
            />
            <div v-if="form.errors.unidades_finales" class="text-xs text-oxide">
                {{ form.errors.unidades_finales }}
            </div>
            <div v-if="page.props.errors.calidad" class="text-xs text-oxide">
                {{ page.props.errors.calidad }}
            </div>
        </div>

        <PieDeFormulario
            :procesando="form.processing"
            texto="Cerrar orden"
            texto-procesando="Cerrando…"
            @cancelar="emit('cerrar')"
        />
    </form>
</template>
