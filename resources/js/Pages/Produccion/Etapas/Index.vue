<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '../../../Layouts/AppLayout.vue';
import { confirmar } from '@/composables/useConfirm';
import { useFiltrosEnVivo } from '@/composables/useFiltrosEnVivo';

interface MaquinariaDeEtapa {
    id: number;
    nombre: string;
}

interface Etapa {
    id: number;
    nombre: string;
    descripcion: string | null;
    asignaciones: number;
    maquinarias: MaquinariaDeEtapa[];
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedEtapas {
    data: Etapa[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
}

const props = defineProps<{
    etapas: PaginatedEtapas;
    maquinariasDisponibles: MaquinariaDeEtapa[];
    filtros: { buscar?: string | null };
}>();

const busqueda = ref(props.filtros.buscar ?? '');
const drawerOpen = ref(false);
const modo = ref<'crear' | 'editar'>('crear');
const etapaEditando = ref<Etapa | null>(null);

const form = useForm({
    nombre: '',
    descripcion: '',
    maquinarias: [] as number[],
});

function aplicarFiltros(): void {
    router.get(
        '/produccion/etapas',
        { buscar: busqueda.value || undefined },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

useFiltrosEnVivo(() => [busqueda.value], aplicarFiltros);

function abrirCrear(): void {
    modo.value = 'crear';
    etapaEditando.value = null;
    form.reset();
    form.clearErrors();
    drawerOpen.value = true;
}

function abrirEditar(etapa: Etapa): void {
    modo.value = 'editar';
    etapaEditando.value = etapa;
    form.clearErrors();
    form.nombre = etapa.nombre;
    form.descripcion = etapa.descripcion ?? '';
    form.maquinarias = etapa.maquinarias.map((maquinaria) => maquinaria.id);
    drawerOpen.value = true;
}

function cerrarDrawer(): void {
    drawerOpen.value = false;
}

function guardar(): void {
    if (modo.value === 'crear') {
        form.post('/produccion/etapas', {
            preserveScroll: true,
            onSuccess: () => {
                drawerOpen.value = false;
            },
        });

        return;
    }

    if (!etapaEditando.value) {
        return;
    }

    form.put(`/produccion/etapas/${etapaEditando.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            drawerOpen.value = false;
        },
    });
}

async function eliminar(etapa: Etapa): Promise<void> {
    const confirmado = await confirmar({
        titulo: 'Eliminar etapa',
        mensaje: `¿Eliminar la etapa "${etapa.nombre}"?`,
        confirmar: 'Eliminar',
        peligro: true,
    });

    if (!confirmado) {
        return;
    }

    router.delete(`/produccion/etapas/${etapa.id}`, { preserveScroll: true });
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
    <AppLayout title="Etapas de Producción">
        <Head title="Etapas de Producción" />

        <div class="flex flex-col gap-4">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="flex flex-col gap-1">
                    <h2 class="text-2xl font-semibold tracking-tight text-ink">
                        Etapas de producción
                    </h2>
                    <p class="text-sm text-steel">
                        Catálogo de etapas de la planta. El tiempo por unidad se define al asignar
                        la etapa a cada producto terminado.
                    </p>
                </div>
                <button
                    type="button"
                    class="rounded-control bg-teja px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-teja-deep active:scale-[0.98]"
                    @click="abrirCrear"
                >
                    Nueva etapa
                </button>
            </div>

            <div class="rounded-panel border border-hairline bg-surface p-4 shadow-diffused">
                <form class="flex flex-wrap items-end gap-2" @submit.prevent="aplicarFiltros">
                    <div class="flex flex-1 flex-col gap-1">
                        <label for="buscar" class="text-xs font-medium text-steel"
                            >Buscar etapa</label
                        >
                        <input
                            id="buscar"
                            v-model="busqueda"
                            type="text"
                            placeholder="Nombre o descripción..."
                            class="w-full rounded-control border border-hairline bg-surface px-3 py-2 text-sm text-ink placeholder:text-clay/70 focus:ring-2 focus:ring-teja/40 focus:outline-none"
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
                                    Nombre
                                </th>
                                <th
                                    class="px-4 py-2.5 text-[0.6875rem] font-semibold tracking-wider text-steel uppercase"
                                >
                                    Descripción
                                </th>
                                <th
                                    class="px-4 py-2.5 text-[0.6875rem] font-semibold tracking-wider text-steel uppercase"
                                >
                                    Maquinaria
                                </th>
                                <th
                                    class="px-4 py-2.5 text-right text-[0.6875rem] font-semibold tracking-wider text-steel uppercase"
                                >
                                    Productos
                                </th>
                                <th
                                    class="px-4 py-2.5 text-right text-[0.6875rem] font-semibold tracking-wider text-steel uppercase"
                                >
                                    Acciones
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline">
                            <tr
                                v-for="etapa in props.etapas.data"
                                :key="etapa.id"
                                class="hover:bg-teja-wash/30"
                            >
                                <td class="px-4 py-2.5 text-sm font-medium text-ink">
                                    {{ etapa.nombre }}
                                </td>
                                <td class="px-4 py-2.5 text-sm text-steel">
                                    {{ etapa.descripcion ?? '—' }}
                                </td>
                                <td
                                    class="px-4 py-2.5 text-sm text-steel"
                                    :data-testid="`maquinarias-etapa-${etapa.id}`"
                                >
                                    {{
                                        etapa.maquinarias.length > 0
                                            ? etapa.maquinarias.map((m) => m.nombre).join(', ')
                                            : 'Sin maquinaria'
                                    }}
                                </td>
                                <td class="px-4 py-2.5 text-right font-mono text-xs text-steel">
                                    {{ etapa.asignaciones }}
                                </td>
                                <td class="px-4 py-2.5 text-right text-xs">
                                    <button
                                        type="button"
                                        class="font-medium text-teja hover:underline"
                                        @click="abrirEditar(etapa)"
                                    >
                                        Editar
                                    </button>
                                    <span class="mx-2 text-clay/40">|</span>
                                    <button
                                        type="button"
                                        class="font-medium text-steel hover:text-oxide"
                                        @click="eliminar(etapa)"
                                    >
                                        Eliminar
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-if="props.etapas.data.length === 0"
                    class="px-4 py-10 text-center text-sm text-steel"
                >
                    No hay etapas de producción registradas.
                </div>

                <div
                    v-if="props.etapas.total > 0"
                    class="flex flex-wrap items-center justify-between gap-2 border-t border-hairline px-4 py-2.5 text-xs text-steel"
                >
                    <span
                        >Mostrando {{ props.etapas.from }}–{{ props.etapas.to }} de
                        {{ props.etapas.total }}</span
                    >
                    <div class="flex items-center gap-1">
                        <Link
                            v-for="link in props.etapas.links"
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
            v-if="drawerOpen"
            class="fixed inset-0 z-40 flex justify-end bg-ink/20"
            @click.self="cerrarDrawer"
        >
            <aside
                v-dialog="cerrarDrawer"
                class="flex h-full w-full max-w-[420px] flex-col overflow-y-auto border-l border-hairline bg-surface p-5 shadow-diffused"
            >
                <div class="flex items-center justify-between border-b border-hairline pb-3">
                    <h3 class="text-lg font-semibold text-ink">
                        {{ modo === 'crear' ? 'Nueva etapa' : 'Editar etapa' }}
                    </h3>
                    <button
                        type="button"
                        class="text-sm text-steel hover:text-ink"
                        @click="cerrarDrawer"
                    >
                        Cerrar
                    </button>
                </div>

                <form
                    class="mt-4 flex flex-col gap-4"
                    data-testid="drawer-form"
                    @submit.prevent="guardar"
                >
                    <div class="flex flex-col gap-1.5">
                        <label for="nombre" class="text-xs font-medium text-steel">Nombre</label>
                        <input
                            id="nombre"
                            v-model="form.nombre"
                            type="text"
                            required
                            class="rounded-control border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:ring-2 focus:ring-teja/40 focus:outline-none"
                        />
                        <p v-if="form.errors.nombre" class="text-xs text-oxide">
                            {{ form.errors.nombre }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="descripcion" class="text-xs font-medium text-steel"
                            >Descripción</label
                        >
                        <textarea
                            id="descripcion"
                            v-model="form.descripcion"
                            rows="3"
                            class="rounded-control border border-hairline bg-surface px-3 py-2 text-sm text-ink focus:ring-2 focus:ring-teja/40 focus:outline-none"
                        ></textarea>
                        <p v-if="form.errors.descripcion" class="text-xs text-oxide">
                            {{ form.errors.descripcion }}
                        </p>
                    </div>

                    <fieldset class="flex flex-col gap-1.5">
                        <legend class="text-xs font-medium text-steel">
                            Maquinaria de la etapa
                        </legend>
                        <p class="text-xs text-clay">
                            Una orden no puede iniciar sin maquinaria asignada para cada etapa de su
                            hoja de ruta.
                        </p>
                        <p
                            v-if="props.maquinariasDisponibles.length === 0"
                            class="text-xs text-steel"
                        >
                            No hay maquinaria registrada.
                        </p>
                        <label
                            v-for="maquinaria in props.maquinariasDisponibles"
                            :key="maquinaria.id"
                            class="flex items-center gap-2 text-sm text-ink"
                        >
                            <input
                                v-model="form.maquinarias"
                                type="checkbox"
                                :value="maquinaria.id"
                                :data-testid="`maquinaria-${maquinaria.id}`"
                                class="rounded border-hairline text-teja focus:ring-teja/40"
                            />
                            {{ maquinaria.nombre }}
                        </label>
                        <p v-if="form.errors.maquinarias" class="text-xs text-oxide">
                            {{ form.errors.maquinarias }}
                        </p>
                    </fieldset>

                    <div class="flex justify-end gap-2 border-t border-hairline pt-3">
                        <button
                            type="button"
                            class="rounded-control border border-hairline px-4 py-2 text-sm text-ink transition-colors hover:bg-canvas"
                            @click="cerrarDrawer"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-control bg-teja px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-teja-deep active:scale-[0.98] disabled:opacity-60"
                        >
                            {{ form.processing ? 'Guardando…' : 'Guardar' }}
                        </button>
                    </div>
                </form>
            </aside>
        </div>
    </AppLayout>
</template>
