<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import type { ComponentPublicInstance } from 'vue';
import AppLayout from '../../../Layouts/AppLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import AnularOrdenForm from '@/Components/Produccion/AnularOrdenForm.vue';
import AsignarRecursosForm from '@/Components/Produccion/AsignarRecursosForm.vue';
import CalidadOrden from '@/Components/Produccion/CalidadOrden.vue';
import CerrarOrdenForm from '@/Components/Produccion/CerrarOrdenForm.vue';
import EtapasDeOrden from '@/Components/Produccion/EtapasDeOrden.vue';
import ModificarOrdenForm from '@/Components/Produccion/ModificarOrdenForm.vue';
import NuevaOrdenForm from '@/Components/Produccion/NuevaOrdenForm.vue';
import PosponerOrdenForm from '@/Components/Produccion/PosponerOrdenForm.vue';
import ReanudarOrdenForm from '@/Components/Produccion/ReanudarOrdenForm.vue';
import { puedeRegistrarCalidad } from '@/Components/Produccion/ordenes';
import type {
    MaquinariaDisponible,
    OperarioDisponible,
    Orden,
    Planificacion,
    Producto,
} from '@/Components/Produccion/ordenes';
import { useFiltrosEnVivo } from '@/composables/useFiltrosEnVivo';

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedOrdenes {
    data: Orden[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
}

type Drawer =
    | 'cerrado'
    | 'nueva'
    | 'modificar'
    | 'anular'
    | 'asignar'
    | 'calidad'
    | 'cerrar'
    | 'posponer'
    | 'reanudar';

type SharedProps = {
    flash: { success: string | null };
    errors: Record<string, string>;
};

const TITULOS_DRAWER: Record<Drawer, string> = {
    cerrado: '',
    nueva: 'Nueva orden',
    modificar: 'Modificar orden',
    anular: 'Anular orden',
    asignar: 'Asignar recursos',
    calidad: 'Calidad de la orden',
    cerrar: 'Cerrar orden',
    posponer: 'Posponer orden',
    reanudar: 'Reanudar orden',
};

const props = defineProps<{
    ordenes: PaginatedOrdenes;
    planificaciones: Planificacion[];
    productos: Producto[];
    estados: string[];
    filtros: {
        buscar?: string | null;
        estado?: string | null;
        fecha_desde?: string | null;
        fecha_hasta?: string | null;
    };
    operariosDisponibles: OperarioDisponible[];
    maquinariasDisponibles: MaquinariaDisponible[];
}>();

const page = usePage<SharedProps>();

const hayFiltros = computed(() =>
    Boolean(
        props.filtros.buscar ||
        props.filtros.estado ||
        props.filtros.fecha_desde ||
        props.filtros.fecha_hasta,
    ),
);

const busqueda = ref(props.filtros.buscar ?? '');
const estado = ref(props.filtros.estado ?? '');
const fechaDesde = ref(props.filtros.fecha_desde ?? '');
const fechaHasta = ref(props.filtros.fecha_hasta ?? '');

const drawerAbierto = ref<Drawer>('cerrado');
const accionEnVuelo = ref(false);
const ordenActiva = ref<Orden | null>(null);
const filaExpandida = ref<number | null>(null);
const menuAbierto = ref<number | null>(null);
const posicionMenu = ref<{ top: number; left: number } | null>(null);
const ANCHO_MENU_ACCIONES = 208;

const menusPorOrden = new Map<number, HTMLElement>();
const botonesMenuPorOrden = new Map<number, HTMLButtonElement>();

function toggleFila(ordenId: number): void {
    filaExpandida.value = filaExpandida.value === ordenId ? null : ordenId;
}

function toggleMenu(ordenId: number): void {
    if (menuAbierto.value === ordenId) {
        menuAbierto.value = null;

        return;
    }

    const boton = botonesMenuPorOrden.get(ordenId);
    const rect = boton?.getBoundingClientRect();

    posicionMenu.value = rect
        ? {
              top: rect.bottom + 4,
              left: Math.max(8, rect.right - ANCHO_MENU_ACCIONES),
          }
        : null;
    menuAbierto.value = ordenId;
}

function cerrarMenuPorScroll(): void {
    menuAbierto.value = null;
}

function ejecutarAccion(accion: Accion): void {
    menuAbierto.value = null;
    accion.onClick();
}

function registrarMenu(ordenId: number, elemento: Element | ComponentPublicInstance | null): void {
    if (elemento instanceof HTMLElement) {
        menusPorOrden.set(ordenId, elemento);
    } else {
        menusPorOrden.delete(ordenId);
    }
}

function registrarBotonMenu(
    ordenId: number,
    elemento: Element | ComponentPublicInstance | null,
): void {
    if (elemento instanceof HTMLButtonElement) {
        botonesMenuPorOrden.set(ordenId, elemento);
    } else {
        botonesMenuPorOrden.delete(ordenId);
    }
}

function cerrarMenuSiCorresponde(evento: Event): void {
    if (menuAbierto.value === null) {
        return;
    }

    const menu = menusPorOrden.get(menuAbierto.value);

    if (menu && !menu.contains(evento.target as Node)) {
        menuAbierto.value = null;
    }
}

function cerrarMenuConEscape(evento: KeyboardEvent): void {
    if (evento.key !== 'Escape' || menuAbierto.value === null) {
        return;
    }

    const ordenId = menuAbierto.value;
    menuAbierto.value = null;
    botonesMenuPorOrden.get(ordenId)?.focus();
}

onMounted(() => {
    document.addEventListener('pointerdown', cerrarMenuSiCorresponde);
    document.addEventListener('keydown', cerrarMenuConEscape);
    window.addEventListener('scroll', cerrarMenuPorScroll, true);
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', cerrarMenuSiCorresponde);
    document.removeEventListener('keydown', cerrarMenuConEscape);
    window.removeEventListener('scroll', cerrarMenuPorScroll, true);
    menusPorOrden.clear();
    botonesMenuPorOrden.clear();
});

function aplicarFiltros(): void {
    router.get(
        '/produccion/ordenes-de-produccion',
        {
            buscar: busqueda.value || undefined,
            estado: estado.value || undefined,
            fecha_desde: fechaDesde.value || undefined,
            fecha_hasta: fechaHasta.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

useFiltrosEnVivo(
    () => [busqueda.value, estado.value, fechaDesde.value, fechaHasta.value],
    aplicarFiltros,
);

function abrirDrawer(drawer: Drawer, orden: Orden | null = null): void {
    drawerAbierto.value = drawer;
    ordenActiva.value = orden;
}

function cerrarDrawer(): void {
    abrirDrawer('cerrado');
}

function iniciarOrden(orden: Orden): void {
    if (accionEnVuelo.value) {
        return;
    }

    accionEnVuelo.value = true;

    router.post(
        `/produccion/ordenes-de-produccion/${orden.id}/iniciar`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                accionEnVuelo.value = false;
            },
        },
    );
}

function puedeAsignar(estado: string): boolean {
    return ['Pendiente', 'Pendiente por Insumos', 'Asignada'].includes(estado);
}

function puedeCerrar(estado: string): boolean {
    return estado === 'En Curso';
}

function puedePosponer(estado: string): boolean {
    return ['Pendiente', 'Pendiente por Insumos', 'Asignada', 'En Curso'].includes(estado);
}

function puedeReanudar(estado: string): boolean {
    return estado === 'Pospuesta';
}

function puedeAnular(orden: Orden): boolean {
    return orden.fecha_inicio === null && orden.partes.length === 0;
}

function tieneAcciones(orden: Orden): boolean {
    return orden.controles.length > 0 || !['Cerrada', 'Anulada'].includes(orden.estado);
}

interface Accion {
    key: string;
    label: string;
    class?: string;
    disabled?: boolean;
    separada?: boolean;
    onClick: () => void;
}

function accionesDeOrden(orden: Orden): Accion[] {
    const acciones: Accion[] = [];

    if (['Pendiente', 'Pendiente por Insumos'].includes(orden.estado)) {
        acciones.push({
            key: 'modificar',
            label: 'Modificar',
            onClick: (): void => abrirDrawer('modificar', orden),
        });
    }

    if (puedeAnular(orden)) {
        acciones.push({
            key: 'anular',
            label: 'Anular',
            class: 'text-oxide hover:text-oxide/80',
            separada: true,
            onClick: (): void => abrirDrawer('anular', orden),
        });
    }

    acciones.push({
        key: 'asignar',
        label: 'Asignar recursos',
        disabled: !puedeAsignar(orden.estado),
        onClick: (): void => abrirDrawer('asignar', orden),
    });

    if (orden.estado === 'Asignada') {
        acciones.push({
            key: 'iniciar',
            label: 'Iniciar',
            class: 'text-purple-700 hover:text-purple-900',
            onClick: (): void => iniciarOrden(orden),
        });
    }

    if (puedeRegistrarCalidad(orden.estado) || orden.controles.length > 0) {
        acciones.push({
            key: 'calidad',
            label: puedeRegistrarCalidad(orden.estado) ? 'Registrar calidad' : 'Ver calidad',
            class: 'text-purple-700 hover:text-purple-900',
            onClick: (): void => abrirDrawer('calidad', orden),
        });
    }

    if (puedeCerrar(orden.estado)) {
        acciones.push({
            key: 'cerrar',
            label: 'Cerrar orden',
            class: 'text-teja hover:text-teja-deep',
            onClick: (): void => abrirDrawer('cerrar', orden),
        });
    }

    if (puedePosponer(orden.estado)) {
        acciones.push({
            key: 'posponer',
            label: 'Posponer',
            class: 'text-steel hover:text-ink',
            onClick: (): void => abrirDrawer('posponer', orden),
        });
    }

    if (puedeReanudar(orden.estado)) {
        acciones.push({
            key: 'reanudar',
            label: 'Reanudar',
            class: 'text-teja hover:text-teja-deep',
            onClick: (): void => abrirDrawer('reanudar', orden),
        });
    }

    return acciones;
}

function textoAvance(orden: Orden): string {
    const conformado = orden.partes.reduce((total, parte) => total + parte.cantidad, 0);

    return `${conformado.toFixed(0)} / ${orden.cantidad_requerida}`;
}

function claseBadge(estado: string): string {
    const clases: Record<string, string> = {
        Pendiente: 'bg-pine-wash text-pine',
        'Pendiente por Insumos': 'bg-amber-100 text-amber-800',
        Asignada: 'bg-blue-100 text-blue-800',
        'En Curso': 'bg-purple-100 text-purple-800',
        Pospuesta: 'bg-stone-100 text-stone-700',
        Cerrada: 'bg-workshop text-steel',
        Anulada: 'bg-oxide/10 text-oxide',
    };

    return clases[estado] ?? 'bg-workshop text-steel';
}

function labelDePagina(label: string): string {
    if (label.includes('Previous')) {
        return '‹';
    }

    if (label.includes('Next')) {
        return '›';
    }

    return label;
}
</script>

<template>
    <AppLayout title="Órdenes de Producción">
        <Head title="Órdenes de Producción" />

        <div class="flex flex-col gap-4">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="flex flex-col gap-1">
                    <h2 class="text-2xl font-semibold tracking-tight text-ink">
                        Órdenes de producción
                    </h2>
                    <p class="text-sm text-steel">
                        Órdenes generadas por planificación con reserva de insumos.
                    </p>
                </div>
                <button
                    type="button"
                    class="rounded-control bg-teja px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-teja-deep active:scale-[0.98]"
                    @click="abrirDrawer('nueva')"
                >
                    Nueva orden
                </button>
            </div>

            <div
                v-if="page.props.flash.success"
                class="rounded-control border border-pine/20 bg-pine-wash px-4 py-2.5 text-sm text-pine"
            >
                {{ page.props.flash.success }}
            </div>

            <div
                v-if="page.props.errors.estado"
                class="rounded-control border border-oxide/20 bg-oxide/5 px-4 py-2.5 text-sm text-oxide"
            >
                {{ page.props.errors.estado }}
            </div>

            <div
                v-if="page.props.errors.insumos"
                class="rounded-control border border-oxide/20 bg-oxide/5 px-4 py-2.5 text-sm text-oxide"
            >
                {{ page.props.errors.insumos }}
            </div>

            <div
                v-if="page.props.errors.recursos"
                class="rounded-control border border-oxide/20 bg-oxide/5 px-4 py-2.5 text-sm text-oxide"
            >
                {{ page.props.errors.recursos }}
            </div>

            <div class="rounded-panel border border-hairline bg-surface p-4 shadow-diffused">
                <form
                    class="flex flex-wrap items-end gap-2"
                    data-testid="filtros-form"
                    @submit.prevent="aplicarFiltros"
                >
                    <div class="flex flex-1 flex-col gap-1">
                        <label for="buscar" class="text-xs font-medium text-steel">Buscar</label>
                        <input
                            id="buscar"
                            v-model="busqueda"
                            type="text"
                            placeholder="SKU o descripción..."
                            class="w-full rounded-control border border-hairline bg-surface px-3 py-2 text-sm text-ink placeholder:text-clay/70 focus:ring-2 focus:ring-teja/40 focus:outline-none"
                        />
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="estado" class="text-xs font-medium text-steel">Estado</label>
                        <select
                            id="estado"
                            v-model="estado"
                            class="rounded-control border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:ring-2 focus:ring-teja/40 focus:outline-none"
                        >
                            <option value="">Todos</option>
                            <option v-for="e in props.estados" :key="e" :value="e">{{ e }}</option>
                        </select>
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="fecha_desde" class="text-xs font-medium text-steel"
                            >Desde</label
                        >
                        <DatePicker id="fecha_desde" v-model="fechaDesde" />
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="fecha_hasta" class="text-xs font-medium text-steel"
                            >Hasta</label
                        >
                        <DatePicker
                            id="fecha_hasta"
                            v-model="fechaHasta"
                            :min="fechaDesde || null"
                        />
                    </div>
                    <button
                        type="submit"
                        class="rounded-control border border-hairline bg-surface px-3 py-2 text-sm text-steel transition-colors hover:text-ink"
                    >
                        Buscar
                    </button>
                </form>
            </div>

            <div
                class="overflow-hidden rounded-panel border border-hairline bg-surface shadow-diffused"
            >
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="border-b border-hairline bg-workshop">
                            <tr>
                                <th
                                    class="px-4 py-2.5 text-[0.6875rem] font-semibold tracking-wider text-steel uppercase"
                                >
                                    Producto
                                </th>
                                <th
                                    class="px-4 py-2.5 text-[0.6875rem] font-semibold tracking-wider text-steel uppercase"
                                >
                                    Estado
                                </th>
                                <th
                                    class="px-4 py-2.5 text-right text-[0.6875rem] font-semibold tracking-wider text-steel uppercase"
                                >
                                    Requerida
                                </th>
                                <th
                                    class="px-4 py-2.5 text-right text-[0.6875rem] font-semibold tracking-wider text-steel uppercase"
                                >
                                    Producida
                                </th>
                                <th
                                    class="px-4 py-2.5 text-right text-[0.6875rem] font-semibold tracking-wider text-steel uppercase"
                                >
                                    Avance
                                </th>
                                <th
                                    class="px-4 py-2.5 text-right text-[0.6875rem] font-semibold tracking-wider text-steel uppercase"
                                >
                                    Entrega
                                </th>
                                <th
                                    class="px-4 py-2.5 text-[0.6875rem] font-semibold tracking-wider text-steel uppercase"
                                >
                                    Recursos
                                </th>
                                <th
                                    class="px-4 py-2.5 text-right text-[0.6875rem] font-semibold tracking-wider text-steel uppercase"
                                >
                                    Acciones
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline">
                            <template v-for="orden in props.ordenes.data" :key="orden.id">
                                <tr
                                    class="cursor-pointer hover:bg-teja-wash/30"
                                    @click="toggleFila(orden.id)"
                                >
                                    <td class="px-4 py-2.5 text-sm font-medium text-ink">
                                        <div class="flex items-start gap-2">
                                            <button
                                                type="button"
                                                :data-testid="`expandir-orden-${orden.id}`"
                                                :aria-expanded="filaExpandida === orden.id"
                                                :aria-controls="`etapas-orden-${orden.id}`"
                                                :aria-label="
                                                    filaExpandida === orden.id
                                                        ? 'Ocultar etapas'
                                                        : 'Mostrar etapas'
                                                "
                                                class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-control text-steel transition-colors hover:bg-workshop hover:text-ink"
                                                @click.stop="toggleFila(orden.id)"
                                            >
                                                <svg
                                                    class="h-4 w-4 transition-transform duration-150"
                                                    :class="
                                                        filaExpandida === orden.id
                                                            ? 'rotate-90'
                                                            : ''
                                                    "
                                                    viewBox="0 0 20 20"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    stroke-width="1.75"
                                                    aria-hidden="true"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="M7.5 4.5 13 10l-5.5 5.5"
                                                    />
                                                </svg>
                                            </button>
                                            <div class="min-w-0">
                                                <span class="block">{{
                                                    orden.producto?.descripcion ?? '—'
                                                }}</span>
                                                <span class="block text-xs text-steel">
                                                    <span class="num">{{
                                                        orden.producto?.codigo_sku ?? ''
                                                    }}</span>
                                                    <template v-if="orden.planificacion">
                                                        <span class="text-clay/70"> · </span
                                                        >{{ orden.planificacion }}
                                                    </template>
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-2.5 text-sm">
                                        <span
                                            class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium"
                                            :class="claseBadge(orden.estado)"
                                        >
                                            {{ orden.estado }}
                                        </span>
                                    </td>
                                    <td class="num px-4 py-2.5 text-right text-xs text-steel">
                                        {{ orden.cantidad_requerida }}
                                    </td>
                                    <td class="num px-4 py-2.5 text-right text-xs text-steel">
                                        {{ orden.cantidad_producida }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right text-xs text-steel">
                                        <div class="flex items-center justify-end gap-2">
                                            <div
                                                class="h-2 w-16 overflow-hidden rounded-full bg-workshop"
                                            >
                                                <div
                                                    class="h-full bg-teja"
                                                    :style="{
                                                        width: `${Math.min(100, orden.avance)}%`,
                                                    }"
                                                ></div>
                                            </div>
                                            <span class="num text-xs">{{
                                                textoAvance(orden)
                                            }}</span>
                                        </div>
                                    </td>
                                    <td class="num px-4 py-2.5 text-right text-xs text-steel">
                                        {{ orden.fecha_entrega }}
                                    </td>
                                    <td class="px-4 py-2.5 text-xs text-steel">
                                        <template
                                            v-if="
                                                orden.operarios.length > 0 ||
                                                orden.maquinarias.length > 0
                                            "
                                        >
                                            <div v-if="orden.operarios.length > 0">
                                                {{ orden.operarios.join(', ') }}
                                            </div>
                                            <div v-if="orden.maquinarias.length > 0">
                                                {{ orden.maquinarias.join(', ') }}
                                            </div>
                                        </template>
                                        <span v-else>—</span>
                                    </td>
                                    <td class="px-4 py-2.5 text-right text-xs" @click.stop>
                                        <span v-if="!tieneAcciones(orden)" class="text-clay"
                                            >—</span
                                        >
                                        <div
                                            v-else
                                            :ref="(elemento) => registrarMenu(orden.id, elemento)"
                                            class="relative inline-block text-left"
                                        >
                                            <button
                                                :ref="
                                                    (elemento) =>
                                                        registrarBotonMenu(orden.id, elemento)
                                                "
                                                type="button"
                                                :data-testid="`menu-orden-${orden.id}`"
                                                :aria-label="`Acciones de la orden ${orden.id}`"
                                                aria-haspopup="true"
                                                :aria-expanded="menuAbierto === orden.id"
                                                class="flex h-7 w-7 items-center justify-center rounded-control text-steel transition-colors hover:bg-workshop hover:text-ink"
                                                @click="toggleMenu(orden.id)"
                                            >
                                                <svg
                                                    class="h-4 w-4"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                    aria-hidden="true"
                                                >
                                                    <circle cx="4" cy="10" r="1.5" />
                                                    <circle cx="10" cy="10" r="1.5" />
                                                    <circle cx="16" cy="10" r="1.5" />
                                                </svg>
                                            </button>

                                            <div
                                                v-if="menuAbierto === orden.id && posicionMenu"
                                                data-testid="menu-acciones"
                                                class="fixed z-50 w-52 rounded-panel border border-hairline bg-surface p-1.5 text-left shadow-[0_12px_28px_rgba(34,40,31,0.14)]"
                                                :style="{
                                                    top: `${posicionMenu.top}px`,
                                                    left: `${posicionMenu.left}px`,
                                                }"
                                            >
                                                <button
                                                    v-for="accion in accionesDeOrden(orden)"
                                                    :key="accion.key"
                                                    type="button"
                                                    class="block w-full rounded px-2.5 py-1.5 text-left text-sm font-medium whitespace-nowrap disabled:text-clay/40 disabled:hover:text-clay/40"
                                                    :class="[
                                                        accion.class ??
                                                            'text-teja hover:text-teja-deep',
                                                        accion.separada
                                                            ? 'mt-1 border-t border-hairline pt-2'
                                                            : '',
                                                    ]"
                                                    :disabled="accion.disabled"
                                                    @click="ejecutarAccion(accion)"
                                                >
                                                    {{ accion.label }}
                                                </button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>

                                <tr
                                    v-if="filaExpandida === orden.id"
                                    :id="`etapas-orden-${orden.id}`"
                                    :data-testid="`etapas-orden-${orden.id}`"
                                    class="bg-workshop/40"
                                >
                                    <td colspan="8" class="px-4 py-3">
                                        <EtapasDeOrden
                                            :orden-id="orden.id"
                                            :etapas="orden.etapas_detalle"
                                            :insumos-faltantes="orden.insumos_faltantes"
                                        />
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div
                    v-if="props.ordenes.data.length === 0"
                    class="px-4 py-10 text-center text-sm text-steel"
                >
                    {{
                        hayFiltros
                            ? 'No hay órdenes para los filtros aplicados.'
                            : 'No hay órdenes de producción registradas.'
                    }}
                </div>

                <div
                    v-if="props.ordenes.total > 0"
                    class="flex flex-wrap items-center justify-between gap-2 border-t border-hairline px-4 py-2.5 text-xs text-steel"
                >
                    <span
                        >Mostrando {{ props.ordenes.from }}–{{ props.ordenes.to }} de
                        {{ props.ordenes.total }}</span
                    >
                    <div class="flex items-center gap-1">
                        <Link
                            v-for="link in props.ordenes.links"
                            :key="link.label"
                            :href="link.url ?? undefined"
                            :aria-current="link.active ? 'page' : undefined"
                            :aria-disabled="link.url === null ? 'true' : undefined"
                            :tabindex="link.url === null ? -1 : undefined"
                            class="rounded px-2 py-0.5"
                            :class="
                                link.active
                                    ? 'bg-workshop font-semibold text-ink'
                                    : 'hover:bg-workshop/50'
                            "
                        >
                            {{ labelDePagina(link.label) }}
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <div
            v-if="drawerAbierto !== 'cerrado'"
            class="fixed inset-0 z-40 flex justify-end bg-ink/20"
            @click.self="cerrarDrawer"
        >
            <aside
                v-dialog="cerrarDrawer"
                class="flex h-full w-full max-w-[460px] flex-col overflow-y-auto border-l border-hairline bg-surface p-5 shadow-diffused"
            >
                <div class="flex items-center justify-between border-b border-hairline pb-3">
                    <h3 class="text-lg font-semibold text-ink">
                        {{ TITULOS_DRAWER[drawerAbierto] }}
                    </h3>
                    <button
                        type="button"
                        class="text-sm text-steel hover:text-ink"
                        @click="cerrarDrawer"
                    >
                        Cerrar
                    </button>
                </div>

                <NuevaOrdenForm
                    v-if="drawerAbierto === 'nueva'"
                    :planificaciones="props.planificaciones"
                    :productos="props.productos"
                    @cerrar="cerrarDrawer"
                />
                <ModificarOrdenForm
                    v-else-if="drawerAbierto === 'modificar' && ordenActiva"
                    :orden="ordenActiva"
                    @cerrar="cerrarDrawer"
                />
                <AnularOrdenForm
                    v-else-if="drawerAbierto === 'anular' && ordenActiva"
                    :orden="ordenActiva"
                    @cerrar="cerrarDrawer"
                />
                <AsignarRecursosForm
                    v-else-if="drawerAbierto === 'asignar' && ordenActiva"
                    :orden="ordenActiva"
                    :operarios="props.operariosDisponibles"
                    :maquinarias="props.maquinariasDisponibles"
                    @cerrar="cerrarDrawer"
                />
                <CalidadOrden
                    v-else-if="drawerAbierto === 'calidad' && ordenActiva"
                    :orden="ordenActiva"
                    @cerrar="cerrarDrawer"
                />
                <CerrarOrdenForm
                    v-else-if="drawerAbierto === 'cerrar' && ordenActiva"
                    :orden="ordenActiva"
                    @cerrar="cerrarDrawer"
                />
                <PosponerOrdenForm
                    v-else-if="drawerAbierto === 'posponer' && ordenActiva"
                    :orden="ordenActiva"
                    @cerrar="cerrarDrawer"
                />
                <ReanudarOrdenForm
                    v-else-if="drawerAbierto === 'reanudar' && ordenActiva"
                    :orden="ordenActiva"
                    @cerrar="cerrarDrawer"
                />
            </aside>
        </div>
    </AppLayout>
</template>
