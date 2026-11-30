<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import type { Orden } from '@/Components/Produccion/ordenes';

const props = defineProps<{
    orden: Orden;
}>();

const emit = defineEmits<{
    cerrar: [];
}>();

const enVuelo = ref(false);

function reanudar(): void {
    if (enVuelo.value) {
        return;
    }

    enVuelo.value = true;

    router.post(
        `/produccion/ordenes-de-produccion/${props.orden.id}/reanudar`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                enVuelo.value = false;
            },
        },
    );
}
</script>

<template>
    <div class="mt-4 flex flex-col gap-4" data-testid="reanudar-orden-form">
        <p class="text-sm text-ink">
            ¿Reanudar la orden <span class="font-medium">#{{ orden.id }}</span
            >? Se recalcularán las reservas necesarias para la cantidad restante.
        </p>

        <div class="flex justify-end gap-2 border-t border-hairline pt-3">
            <button
                type="button"
                class="rounded-control border border-hairline px-4 py-2 text-sm text-ink transition-colors hover:bg-canvas"
                @click="emit('cerrar')"
            >
                Cancelar
            </button>
            <button
                type="button"
                class="rounded-control bg-teja px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-teja-deep active:scale-[0.98]"
                @click="reanudar"
            >
                Reanudar
            </button>
        </div>
    </div>
</template>
