<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { puedeRegistrarCalidad } from '@/Components/Produccion/ordenes';
import type { EtapaDetalle, Orden } from '@/Components/Produccion/ordenes';

const props = defineProps<{
    orden: Orden;
}>();

const emit = defineEmits<{
    'cerrar-orden': [];
}>();

const MOTIVOS = [
    'Falla de ensamble',
    'Defecto de laca',
    'Fuera de medida',
    'Rayón o golpe',
    'Otro',
];

interface Registro {
    etapa: string;
    aprobadas: number;
    rechazadas: number;
}

const form = useForm({
    etapa_id: '' as string | number,
    cantidad_rechazada: 0 as string | number,
    motivo: '',
});

const etapas = computed<EtapaDetalle[]>(() => props.orden.etapas_detalle);

const etapaElegida = ref<number | null>(etapaPorDefecto());
const hayRechazos = ref(false);
const cantidad = ref(1);
const motivoElegido = ref('');
const detalle = ref('');
const registro = ref<Registro | null>(null);

function etapaPorDefecto(): number | null {
    const candidatas = props.orden.etapas_detalle.filter((etapa) => etapa.producida > 0);
    const sinControl = candidatas.filter((etapa) => !etapa.controlada);
    const elegida = sinControl.at(-1) ?? candidatas.at(-1);

    return elegida?.etapa_id ?? null;
}

const etapaActual = computed<EtapaDetalle | null>(
    () => etapas.value.find((etapa) => etapa.etapa_id === etapaElegida.value) ?? null,
);

const maximoRechazadas = computed<number>(() => {
    const etapa = etapaActual.value;

    return etapa ? Math.max(0, etapa.producida - etapa.rechazadas) : 0;
});

const rechazadas = computed<number>(() => (hayRechazos.value ? cantidad.value : 0));
const aprobadas = computed<number>(() => Math.max(0, maximoRechazadas.value - rechazadas.value));
const porcentajeRechazo = computed<number>(() => {
    const producida = etapaActual.value?.producida ?? 0;

    return producida > 0 ? Math.round((rechazadas.value / producida) * 100) : 0;
});

const motivoCompleto = computed<string>(() => {
    const extra = detalle.value.trim();

    return extra === '' ? motivoElegido.value : `${motivoElegido.value}: ${extra}`;
});

const puedeEnviar = computed<boolean>(
    () =>
        etapaActual.value !== null &&
        aprobadas.value + rechazadas.value > 0 &&
        (!hayRechazos.value || (rechazadas.value > 0 && motivoElegido.value !== '')),
);

const textoDelBoton = computed<string>(() => {
    if (!hayRechazos.value) {
        return `Aprobar las ${aprobadas.value} unidades`;
    }

    return `Registrar con ${rechazadas.value} rechazadas`;
});

const listaParaCerrar = computed<boolean>(
    () =>
        puedeRegistrarCalidad(props.orden.estado) &&
        etapas.value.every((etapa) => etapa.faltante <= 0),
);

const resumen = computed(() => {
    const controles = props.orden.controles;
    const rechazadasTotales = controles.reduce((total, control) => total + control.rechazada, 0);
    const ultimo = controles[0] ?? null;
    const unidadesDelUltimo = ultimo ? ultimo.aprobada + ultimo.rechazada : 0;
    const porcentajeDelUltimo =
        ultimo && unidadesDelUltimo > 0
            ? Math.round((ultimo.rechazada / unidadesDelUltimo) * 10000) / 100
            : 0;

    return {
        controles: controles.length,
        rechazadas: rechazadasTotales,
        ultimoPorcentaje: porcentajeDelUltimo,
    };
});

function elegirEtapa(etapa: EtapaDetalle): void {
    if (etapa.producida <= 0) {
        return;
    }

    etapaElegida.value = etapa.etapa_id;
    cantidad.value = Math.min(cantidad.value, Math.max(1, etapa.producida - etapa.rechazadas));
}

function cambiarCantidad(valor: number): void {
    const entero = Number.isFinite(valor) ? Math.trunc(valor) : 1;

    cantidad.value = Math.min(Math.max(1, entero), Math.max(1, maximoRechazadas.value));
}

function alternarRechazos(): void {
    hayRechazos.value = !hayRechazos.value;
    cantidad.value = Math.min(Math.max(1, cantidad.value), Math.max(1, maximoRechazadas.value));
}

function guardar(): void {
    const etapa = etapaActual.value;

    if (!etapa || !puedeEnviar.value) {
        return;
    }

    form.etapa_id = etapa.etapa_id;
    form.cantidad_rechazada = rechazadas.value;
    form.motivo = hayRechazos.value ? motivoCompleto.value : '';

    const instantanea: Registro = {
        etapa: etapa.nombre,
        aprobadas: aprobadas.value,
        rechazadas: rechazadas.value,
    };

    form.post(`/produccion/ordenes-de-produccion/${props.orden.id}/calidad`, {
        preserveScroll: true,
        onSuccess: () => {
            registro.value = instantanea;
        },
    });
}

function controlarOtraEtapa(): void {
    registro.value = null;
    hayRechazos.value = false;
    motivoElegido.value = '';
    detalle.value = '';
    cantidad.value = 1;
    etapaElegida.value = etapaPorDefecto();
}
</script>

<template>
    <div>
        <div
            v-if="orden.estado === 'Pendiente de control de calidad' && !registro"
            class="mt-4 rounded-control bg-amber-50 px-3 py-2 text-xs text-amber-900"
            data-testid="aviso-pendiente-calidad"
        >
            Todas las etapas están producidas.
            <strong>Solo falta el control de calidad</strong> para poder cerrar la orden.
        </div>

        <section
            v-if="registro"
            class="mt-4 flex flex-col gap-3 rounded-control border border-emerald-200 bg-emerald-50 p-4"
            data-testid="calidad-registrada"
        >
            <h3 class="text-base font-semibold text-emerald-900">Control registrado</h3>
            <p class="text-xs text-emerald-900">{{ registro.etapa }}</p>
            <div class="grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-control border border-hairline bg-surface p-3">
                    <div class="text-xs text-steel">Aprobadas</div>
                    <div class="num text-2xl text-emerald-700">{{ registro.aprobadas }}</div>
                </div>
                <div class="rounded-control border border-hairline bg-surface p-3">
                    <div class="text-xs text-steel">Rechazadas</div>
                    <div
                        class="num text-2xl"
                        :class="registro.rechazadas > 0 ? 'text-oxide' : 'text-steel'"
                    >
                        {{ registro.rechazadas }}
                    </div>
                </div>
            </div>
            <div class="flex flex-col gap-2">
                <button
                    v-if="listaParaCerrar"
                    type="button"
                    data-testid="cerrar-orden-desde-calidad"
                    class="rounded-control bg-teja px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-teja-deep"
                    @click="emit('cerrar-orden')"
                >
                    Cerrar orden
                </button>
                <button
                    v-if="puedeRegistrarCalidad(orden.estado)"
                    type="button"
                    class="rounded-control border border-hairline px-4 py-2 text-sm text-ink transition-colors hover:bg-canvas"
                    @click="controlarOtraEtapa"
                >
                    Controlar otra etapa
                </button>
            </div>
        </section>

        <form
            v-else-if="puedeRegistrarCalidad(orden.estado)"
            class="mt-4 flex flex-col gap-4"
            data-testid="calidad-form"
            @submit.prevent="guardar"
        >
            <fieldset class="flex flex-col gap-2">
                <legend class="mb-1 text-xs font-semibold text-ink">¿Qué etapa controlás?</legend>
                <label
                    v-for="etapa in etapas"
                    :key="etapa.etapa_id"
                    class="flex items-center gap-3 rounded-control border px-3 py-2 text-sm"
                    :class="[
                        etapaElegida === etapa.etapa_id
                            ? 'border-teja bg-teja/10'
                            : 'border-hairline bg-surface',
                        etapa.producida <= 0 ? 'opacity-50' : 'cursor-pointer',
                    ]"
                >
                    <input
                        type="radio"
                        name="etapa_calidad"
                        class="accent-teja"
                        :value="etapa.etapa_id"
                        :checked="etapaElegida === etapa.etapa_id"
                        :disabled="etapa.producida <= 0"
                        @change="elegirEtapa(etapa)"
                    />
                    <span class="flex-1 font-medium text-ink">{{ etapa.nombre }}</span>
                    <span class="num text-xs text-steel">{{ etapa.producida }} u.</span>
                    <span
                        class="rounded-full px-2 py-0.5 text-[0.6875rem] font-medium"
                        :class="
                            etapa.controlada
                                ? 'bg-emerald-100 text-emerald-800'
                                : 'bg-amber-100 text-amber-900'
                        "
                    >
                        {{ etapa.controlada ? 'Controlada' : 'Sin control' }}
                    </span>
                </label>
                <div v-if="form.errors.etapa_id" class="text-xs text-oxide">
                    {{ form.errors.etapa_id }}
                </div>
            </fieldset>

            <section
                v-if="etapaActual"
                class="flex flex-col gap-3 rounded-control border border-hairline bg-canvas p-4"
            >
                <h3 class="text-xs font-semibold text-ink">
                    Resultado del control · {{ etapaActual.nombre }}
                </h3>
                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-control border border-hairline bg-surface p-3">
                        <div class="text-xs text-steel">Aprobadas</div>
                        <div class="num text-2xl text-emerald-700" data-testid="aprobadas">
                            {{ aprobadas }}
                        </div>
                    </div>
                    <div
                        class="rounded-control border bg-surface p-3"
                        :class="hayRechazos ? 'border-oxide' : 'border-hairline'"
                    >
                        <div class="text-xs text-steel">
                            Rechazadas<span v-if="hayRechazos"> · {{ porcentajeRechazo }}%</span>
                        </div>
                        <div
                            class="num text-2xl"
                            :class="hayRechazos ? 'text-oxide' : 'text-steel'"
                            data-testid="rechazadas"
                        >
                            {{ rechazadas }}
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3">
                    <label for="hay_rechazos" class="flex flex-col text-sm text-ink">
                        <span class="font-medium">Hay unidades rechazadas</span>
                        <span class="text-xs text-steel">Dejalo apagado si todo salió bien.</span>
                    </label>
                    <button
                        id="hay_rechazos"
                        type="button"
                        role="switch"
                        :aria-checked="hayRechazos"
                        class="relative h-6 w-11 shrink-0 rounded-full transition-colors"
                        :class="hayRechazos ? 'bg-oxide' : 'bg-steel/50'"
                        @click="alternarRechazos"
                    >
                        <span
                            class="absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform"
                            :class="hayRechazos ? 'translate-x-5' : ''"
                        ></span>
                    </button>
                </div>

                <div
                    v-if="hayRechazos"
                    class="flex flex-col gap-4 border-t border-hairline pt-4"
                    data-testid="bloque-rechazos"
                >
                    <div class="flex flex-col gap-1.5">
                        <label for="cantidad_rechazada" class="text-xs font-medium text-steel"
                            >Cantidad rechazada</label
                        >
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                aria-label="Restar una unidad"
                                class="h-10 w-10 rounded-control border border-hairline bg-surface text-ink hover:bg-canvas"
                                @click="cambiarCantidad(cantidad - 1)"
                            >
                                −
                            </button>
                            <input
                                id="cantidad_rechazada"
                                type="number"
                                step="1"
                                min="1"
                                :max="maximoRechazadas"
                                :value="cantidad"
                                class="num h-10 w-20 rounded-control border border-hairline bg-surface px-2 text-center text-base text-ink focus:ring-2 focus:ring-teja/40 focus:outline-none"
                                @input="
                                    cambiarCantidad(
                                        Number(($event.target as HTMLInputElement).value),
                                    )
                                "
                            />
                            <button
                                type="button"
                                aria-label="Sumar una unidad"
                                class="h-10 w-10 rounded-control border border-hairline bg-surface text-ink hover:bg-canvas"
                                @click="cambiarCantidad(cantidad + 1)"
                            >
                                +
                            </button>
                            <span class="text-xs text-steel"
                                >de
                                <span class="num">{{ maximoRechazadas }}</span> conformadas</span
                            >
                        </div>
                        <div v-if="form.errors.cantidad_rechazada" class="text-xs text-oxide">
                            {{ form.errors.cantidad_rechazada }}
                        </div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <span class="text-xs font-medium text-steel"
                            >Motivo del rechazo <span class="text-oxide">· obligatorio</span></span
                        >
                        <div
                            class="flex flex-wrap gap-2"
                            role="group"
                            aria-label="Motivo del rechazo"
                        >
                            <button
                                v-for="motivo in MOTIVOS"
                                :key="motivo"
                                type="button"
                                :aria-pressed="motivoElegido === motivo"
                                class="min-h-9 rounded-full border px-3 text-xs font-medium transition-colors"
                                :class="
                                    motivoElegido === motivo
                                        ? 'border-oxide bg-oxide text-white'
                                        : 'border-hairline bg-surface text-ink hover:bg-canvas'
                                "
                                @click="motivoElegido = motivo"
                            >
                                {{ motivo }}
                            </button>
                        </div>
                        <label for="motivo_calidad" class="text-xs text-steel"
                            >Detalle (opcional)</label
                        >
                        <textarea
                            id="motivo_calidad"
                            v-model="detalle"
                            rows="2"
                            maxlength="200"
                            class="rounded-control border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:ring-2 focus:ring-teja/40 focus:outline-none"
                        ></textarea>
                        <div v-if="form.errors.motivo" class="text-xs text-oxide">
                            {{ form.errors.motivo }}
                        </div>
                    </div>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing || !puedeEnviar"
                    class="rounded-control px-4 py-3 text-sm font-semibold text-white transition-colors active:scale-[0.98] disabled:opacity-60"
                    :class="
                        hayRechazos ? 'bg-oxide hover:bg-oxide/90' : 'bg-teja hover:bg-teja-deep'
                    "
                    data-testid="registrar-calidad"
                >
                    {{ form.processing ? 'Guardando…' : textoDelBoton }}
                </button>
            </section>

            <div v-else class="text-xs text-steel">
                Todavía no hay etapas con unidades producidas para controlar.
            </div>
        </form>

        <div class="mt-6 flex flex-col gap-3" data-testid="historial-calidad">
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
    </div>
</template>
