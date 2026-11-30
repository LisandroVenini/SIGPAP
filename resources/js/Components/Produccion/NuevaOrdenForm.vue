<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import DatePicker from '@/Components/DatePicker.vue';
import ErroresDeFormulario from '@/Components/Produccion/ErroresDeFormulario.vue';
import PieDeFormulario from '@/Components/Produccion/PieDeFormulario.vue';
import type { Planificacion, Producto } from '@/Components/Produccion/ordenes';
import { hoyISO } from '@/lib/fechas';

type Modo = 'solo_disponibles' | 'todas';

const props = defineProps<{
    planificaciones: Planificacion[];
    productos: Producto[];
    /** Values the form starts with, such as an accepted urgent order. */
    precarga?: { articulo_id: number | string; cantidad: number | string; fecha_entrega: string };
}>();

const emit = defineEmits<{
    cerrar: [];
}>();

const hoy = hoyISO();

const form = useForm({
    planificacion_de_produccion_id: props.planificaciones[0]?.id ?? '',
    fecha_entrega: props.precarga?.fecha_entrega ?? '',
    modo: 'solo_disponibles' as Modo,
    lineas: [
        {
            articulo_id: props.precarga?.articulo_id ?? '',
            cantidad: props.precarga?.cantidad ?? '',
        },
    ],
});

function agregarLinea(): void {
    form.lineas.push({ articulo_id: '', cantidad: '' });
}

function quitarLinea(indice: number): void {
    form.lineas.splice(indice, 1);

    if (form.lineas.length === 0) {
        agregarLinea();
    }
}

function guardar(): void {
    form.post('/produccion/ordenes-de-produccion', {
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
            data-testid="nueva-orden-form"
            @submit.prevent="guardar"
        >
            <div class="flex flex-col gap-1.5">
                <label for="planificacion" class="text-xs font-medium text-steel"
                    >Planificación</label
                >
                <select
                    id="planificacion"
                    v-model="form.planificacion_de_produccion_id"
                    required
                    class="rounded-control border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:ring-2 focus:ring-teja/40 focus:outline-none"
                >
                    <option v-for="p in props.planificaciones" :key="p.id" :value="p.id">
                        {{ p.nombre }}
                    </option>
                </select>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="fecha_entrega" class="text-xs font-medium text-steel"
                    >Fecha de entrega</label
                >
                <DatePicker id="fecha_entrega" v-model="form.fecha_entrega" :min="hoy" required />
            </div>

            <div class="flex flex-col gap-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-steel">Líneas</span>
                    <button
                        type="button"
                        class="text-xs font-medium text-teja hover:underline"
                        @click="agregarLinea"
                    >
                        Agregar línea
                    </button>
                </div>
                <div
                    v-for="(linea, indice) in form.lineas"
                    :key="indice"
                    class="flex items-start gap-2"
                >
                    <select
                        v-model="linea.articulo_id"
                        required
                        class="flex-1 rounded-control border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:ring-2 focus:ring-teja/40 focus:outline-none"
                    >
                        <option value="">Seleccionar producto</option>
                        <option v-for="p in props.productos" :key="p.id" :value="p.id">
                            {{ p.descripcion }}
                        </option>
                    </select>
                    <input
                        v-model="linea.cantidad"
                        type="number"
                        step="1"
                        min="1"
                        required
                        aria-label="Cantidad por artículo"
                        placeholder="Cantidad"
                        class="w-28 rounded-control border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:ring-2 focus:ring-teja/40 focus:outline-none"
                    />
                    <button
                        v-if="form.lineas.length > 1"
                        type="button"
                        class="text-sm text-oxide hover:text-oxide/80"
                        @click="quitarLinea(indice)"
                    >
                        Quitar
                    </button>
                </div>
            </div>

            <div class="flex flex-col gap-1.5">
                <span class="text-xs font-medium text-steel">Modo de creación</span>
                <label class="flex items-center gap-2 text-sm text-ink">
                    <input
                        v-model="form.modo"
                        name="modo-creacion"
                        type="radio"
                        value="solo_disponibles"
                        class="text-teja focus:ring-teja"
                    />
                    Crear solo las que tengan stock
                </label>
                <label class="flex items-center gap-2 text-sm text-ink">
                    <input
                        v-model="form.modo"
                        name="modo-creacion"
                        type="radio"
                        value="todas"
                        class="text-teja focus:ring-teja"
                    />
                    Crear todas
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
