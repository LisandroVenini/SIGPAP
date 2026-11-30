<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';

interface Opcion {
    valor: string;
    etiqueta: string;
}

interface Recomendacion {
    id: number;
    tipo: string;
    tipo_etiqueta: string;
    estado: string;
    estado_etiqueta: string;
    urgencia: string;
    urgencia_etiqueta: string;
    titulo: string;
    mensaje: string;
    impacto_dias: number | null;
    evidencia: Record<string, unknown>;
    accion: Record<string, unknown>;
    motivos_al_aplicar: string[];
    vence_en: string;
    decidida_en: string | null;
    motivo_descarte: string | null;
    enlace: { etiqueta: string; url: string } | null;
    puede_decidir: boolean;
}

interface Contadores {
    nuevas: number;
    aceptadas_semana: number;
    descartadas_semana: number;
    dias_evitados: number;
}

const props = defineProps<{
    recomendaciones: Recomendacion[];
    contadores: Contadores;
    filtros: { tipo: string | null; urgencia: string | null; estado: string | null };
    tipos: Opcion[];
    urgencias: Opcion[];
    estados: Opcion[];
}>();

const motivosDeDescarte = ['No aplica ahora', 'Datos incorrectos', 'Ya resuelto', 'Otro'];

const filtrosActuales = reactive({
    tipo: props.filtros.tipo ?? '',
    urgencia: props.filtros.urgencia ?? '',
    estado: props.filtros.estado ?? '',
});

const evidenciaAbierta = ref<Recomendacion | null>(null);
const aplicando = ref<Recomendacion | null>(null);
const descartando = ref<Recomendacion | null>(null);

const formAplicar = useForm({ motivo: '', detalle: '' });
const formDescartar = useForm({ motivo: '', detalle: '' });

const erroresAplicar = computed(() => Object.values(formAplicar.errors));
const erroresDescartar = computed(() => Object.values(formDescartar.errors));

function filtrar(): void {
    router.get(
        '/predictivo/recomendaciones',
        {
            tipo: filtrosActuales.tipo || undefined,
            urgencia: filtrosActuales.urgencia || undefined,
            estado: filtrosActuales.estado,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function recalcular(): void {
    router.post('/predictivo/recomendaciones/recalcular', {}, { preserveScroll: true });
}

function abrirAplicar(recomendacion: Recomendacion): void {
    formAplicar.reset();
    formAplicar.clearErrors();
    formAplicar.motivo = recomendacion.motivos_al_aplicar[0] ?? '';
    formAplicar.detalle = '';
    aplicando.value = recomendacion;
}

function confirmarAplicar(): void {
    if (aplicando.value === null) {
        return;
    }

    formAplicar.post(`/predictivo/recomendaciones/${aplicando.value.id}/aplicar`, {
        preserveScroll: true,
        onSuccess: () => {
            aplicando.value = null;
        },
    });
}

function abrirDescartar(recomendacion: Recomendacion): void {
    formDescartar.reset();
    formDescartar.clearErrors();
    descartando.value = recomendacion;
}

function confirmarDescartar(): void {
    if (descartando.value === null) {
        return;
    }

    formDescartar.post(`/predictivo/recomendaciones/${descartando.value.id}/descartar`, {
        preserveScroll: true,
        onSuccess: () => {
            descartando.value = null;
        },
    });
}

function fechaHora(valor: string): string {
    return new Date(valor).toLocaleString('es-AR', { dateStyle: 'short', timeStyle: 'short' });
}

function claseDeUrgencia(urgencia: string): string {
    if (urgencia === 'alta') {
        return 'bg-oxide/10 text-oxide';
    }

    return urgencia === 'media' ? 'bg-amber-100 text-amber-800' : 'bg-workshop text-steel';
}

function textoDeEvidencia(valor: unknown): string {
    return typeof valor === 'object' && valor !== null ? JSON.stringify(valor) : String(valor);
}
</script>

<template>
    <AppLayout title="Recomendaciones">
        <Head title="Recomendaciones" />

        <div class="space-y-6 p-6">
            <header class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-semibold text-pine">Centro de recomendaciones</h1>
                    <p class="mt-1 text-sm text-steel">
                        Acciones sugeridas por el sistema, con su motivo, su impacto y su evidencia.
                        Nada cambia hasta que una persona lo aplica.
                    </p>
                </div>
                <button
                    type="button"
                    data-testid="recalcular"
                    class="rounded-md border border-hairline px-3 py-1.5 text-sm text-ink hover:bg-workshop"
                    @click="recalcular"
                >
                    Recalcular
                </button>
            </header>

            <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4" data-testid="contadores">
                <div class="rounded-lg border border-hairline bg-white p-4">
                    <p class="text-xs tracking-wider text-steel uppercase">Nuevas</p>
                    <p
                        class="num mt-1 text-2xl font-semibold text-ink"
                        data-testid="contador-nuevas"
                    >
                        {{ contadores.nuevas }}
                    </p>
                </div>
                <div class="rounded-lg border border-hairline bg-white p-4">
                    <p class="text-xs tracking-wider text-steel uppercase">Aceptadas esta semana</p>
                    <p class="num mt-1 text-2xl font-semibold text-ink">
                        {{ contadores.aceptadas_semana }}
                    </p>
                </div>
                <div class="rounded-lg border border-hairline bg-white p-4">
                    <p class="text-xs tracking-wider text-steel uppercase">
                        Descartadas esta semana
                    </p>
                    <p class="num mt-1 text-2xl font-semibold text-ink">
                        {{ contadores.descartadas_semana }}
                    </p>
                </div>
                <div class="rounded-lg border border-hairline bg-white p-4">
                    <p class="text-xs tracking-wider text-steel uppercase">
                        Días de retraso evitados
                    </p>
                    <p
                        class="num mt-1 text-2xl font-semibold text-pine"
                        data-testid="contador-dias"
                    >
                        {{ contadores.dias_evitados }}
                    </p>
                </div>
            </section>

            <section
                class="flex flex-wrap items-end gap-4 rounded-lg border border-hairline bg-white p-4"
            >
                <label class="flex flex-col gap-1 text-sm text-steel">
                    Tipo
                    <select
                        v-model="filtrosActuales.tipo"
                        data-testid="filtro-tipo"
                        class="rounded-md border border-hairline px-2 py-1.5 text-sm"
                        @change="filtrar"
                    >
                        <option value="">Todos</option>
                        <option v-for="tipo in tipos" :key="tipo.valor" :value="tipo.valor">
                            {{ tipo.etiqueta }}
                        </option>
                    </select>
                </label>
                <label class="flex flex-col gap-1 text-sm text-steel">
                    Urgencia
                    <select
                        v-model="filtrosActuales.urgencia"
                        data-testid="filtro-urgencia"
                        class="rounded-md border border-hairline px-2 py-1.5 text-sm"
                        @change="filtrar"
                    >
                        <option value="">Todas</option>
                        <option
                            v-for="urgencia in urgencias"
                            :key="urgencia.valor"
                            :value="urgencia.valor"
                        >
                            {{ urgencia.etiqueta }}
                        </option>
                    </select>
                </label>
                <label class="flex flex-col gap-1 text-sm text-steel">
                    Estado
                    <select
                        v-model="filtrosActuales.estado"
                        data-testid="filtro-estado"
                        class="rounded-md border border-hairline px-2 py-1.5 text-sm"
                        @change="filtrar"
                    >
                        <option value="">Todos</option>
                        <option v-for="estado in estados" :key="estado.valor" :value="estado.valor">
                            {{ estado.etiqueta }}
                        </option>
                    </select>
                </label>
            </section>

            <p
                v-if="recomendaciones.length === 0"
                class="rounded-lg border border-dashed border-hairline bg-workshop px-6 py-10 text-center text-sm text-steel"
                data-testid="sin-recomendaciones"
            >
                No hay recomendaciones para estos filtros.
            </p>

            <ul v-else class="space-y-3">
                <li
                    v-for="recomendacion in recomendaciones"
                    :key="recomendacion.id"
                    class="rounded-lg border border-hairline bg-white p-4"
                    data-testid="recomendacion"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="rounded-full bg-workshop px-2 py-0.5 text-steel">
                                    {{ recomendacion.tipo_etiqueta }}
                                </span>
                                <span
                                    class="rounded-full px-2 py-0.5"
                                    :class="claseDeUrgencia(recomendacion.urgencia)"
                                    data-testid="urgencia"
                                >
                                    Urgencia {{ recomendacion.urgencia_etiqueta.toLowerCase() }}
                                </span>
                                <span v-if="recomendacion.estado !== 'nueva'" class="text-steel">
                                    {{ recomendacion.estado_etiqueta }}
                                    <template v-if="recomendacion.motivo_descarte">
                                        · {{ recomendacion.motivo_descarte }}
                                    </template>
                                </span>
                            </div>
                            <h2 class="mt-2 text-base font-semibold text-ink">
                                {{ recomendacion.titulo }}
                            </h2>
                            <p class="mt-1 text-sm text-steel">{{ recomendacion.mensaje }}</p>
                        </div>

                        <div class="text-right">
                            <p
                                v-if="recomendacion.impacto_dias !== null"
                                class="num text-lg font-semibold text-pine"
                                data-testid="impacto"
                            >
                                {{ recomendacion.impacto_dias }} d
                            </p>
                            <p v-if="recomendacion.estado === 'nueva'" class="text-xs text-steel">
                                Vigente hasta {{ fechaHora(recomendacion.vence_en) }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2">
                        <button
                            v-if="recomendacion.puede_decidir"
                            type="button"
                            data-testid="aplicar"
                            class="rounded-md bg-teja px-3 py-1.5 text-sm font-medium text-white hover:bg-teja-deep"
                            @click="abrirAplicar(recomendacion)"
                        >
                            Aplicar
                        </button>
                        <button
                            v-if="recomendacion.puede_decidir"
                            type="button"
                            data-testid="descartar"
                            class="rounded-md border border-hairline px-3 py-1.5 text-sm text-ink hover:bg-workshop"
                            @click="abrirDescartar(recomendacion)"
                        >
                            Descartar
                        </button>
                        <a
                            v-if="recomendacion.enlace"
                            :href="recomendacion.enlace.url"
                            data-testid="enlace-siguiente"
                            class="rounded-md bg-teja px-3 py-1.5 text-sm font-medium text-white hover:bg-teja-deep"
                        >
                            {{ recomendacion.enlace.etiqueta }}
                        </a>
                        <button
                            type="button"
                            data-testid="ver-evidencia"
                            class="rounded-md px-3 py-1.5 text-sm text-teja hover:underline"
                            @click="evidenciaAbierta = recomendacion"
                        >
                            Ver evidencia
                        </button>
                    </div>
                </li>
            </ul>
        </div>

        <aside
            v-if="evidenciaAbierta !== null"
            class="fixed inset-y-0 right-0 z-40 w-full max-w-md overflow-y-auto border-l border-hairline bg-white p-5 shadow-xl"
            data-testid="drawer-evidencia"
        >
            <div class="flex items-start justify-between gap-3">
                <h2 class="text-lg font-semibold text-pine">Evidencia</h2>
                <button
                    type="button"
                    class="text-sm text-steel hover:text-ink"
                    data-testid="cerrar-evidencia"
                    @click="evidenciaAbierta = null"
                >
                    Cerrar
                </button>
            </div>
            <p class="mt-2 text-sm text-ink">{{ evidenciaAbierta.titulo }}</p>
            <dl class="mt-4 space-y-3 text-sm">
                <div v-for="(valor, clave) in evidenciaAbierta.evidencia" :key="clave">
                    <dt class="text-xs tracking-wider text-steel uppercase">
                        {{ String(clave).replaceAll('_', ' ') }}
                    </dt>
                    <dd class="num mt-0.5 break-words text-ink">{{ textoDeEvidencia(valor) }}</dd>
                </div>
                <p v-if="Object.keys(evidenciaAbierta.evidencia).length === 0" class="text-steel">
                    Esta recomendación no tiene datos adicionales.
                </p>
            </dl>
        </aside>

        <div
            v-if="aplicando !== null"
            class="fixed inset-0 z-50 flex items-center justify-center bg-ink/30 p-4"
            data-testid="dialogo-aplicar"
        >
            <form
                class="w-full max-w-md space-y-3 rounded-panel border border-hairline bg-surface p-5"
                @submit.prevent="confirmarAplicar"
            >
                <h3 class="text-base font-semibold text-ink">Aplicar la recomendación</h3>
                <p class="text-sm text-steel">{{ aplicando.mensaje }}</p>

                <label
                    v-if="aplicando.motivos_al_aplicar.length > 0"
                    class="flex flex-col gap-1 text-sm text-steel"
                >
                    Motivo
                    <select
                        v-model="formAplicar.motivo"
                        data-testid="motivo-aplicar"
                        class="rounded-md border border-hairline px-2 py-1.5 text-sm"
                    >
                        <option
                            v-for="motivo in aplicando.motivos_al_aplicar"
                            :key="motivo"
                            :value="motivo"
                        >
                            {{ motivo }}
                        </option>
                    </select>
                </label>
                <label class="flex flex-col gap-1 text-sm text-steel">
                    Detalle (opcional)
                    <textarea
                        v-model="formAplicar.detalle"
                        rows="2"
                        class="rounded-md border border-hairline px-2 py-1.5 text-sm"
                    />
                </label>

                <ul
                    v-if="erroresAplicar.length > 0"
                    class="text-sm text-oxide"
                    data-testid="errores-aplicar"
                >
                    <li v-for="error in erroresAplicar" :key="error">{{ error }}</li>
                </ul>

                <div class="flex justify-end gap-2">
                    <button
                        type="button"
                        class="rounded-md border border-hairline px-3 py-1.5 text-sm"
                        @click="aplicando = null"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        data-testid="confirmar-aplicar"
                        class="rounded-md bg-teja px-3 py-1.5 text-sm font-medium text-white hover:bg-teja-deep disabled:opacity-60"
                        :disabled="formAplicar.processing"
                    >
                        Confirmar y aplicar
                    </button>
                </div>
            </form>
        </div>

        <div
            v-if="descartando !== null"
            class="fixed inset-0 z-50 flex items-center justify-center bg-ink/30 p-4"
            data-testid="dialogo-descartar"
        >
            <form
                class="w-full max-w-md space-y-3 rounded-panel border border-hairline bg-surface p-5"
                @submit.prevent="confirmarDescartar"
            >
                <h3 class="text-base font-semibold text-ink">Descartar la recomendación</h3>
                <p class="text-sm text-steel">{{ descartando.titulo }}</p>

                <label class="flex flex-col gap-1 text-sm text-steel">
                    Motivo (opcional)
                    <select
                        v-model="formDescartar.motivo"
                        data-testid="motivo-descarte"
                        class="rounded-md border border-hairline px-2 py-1.5 text-sm"
                    >
                        <option value="">Sin motivo</option>
                        <option v-for="motivo in motivosDeDescarte" :key="motivo" :value="motivo">
                            {{ motivo }}
                        </option>
                    </select>
                </label>
                <label class="flex flex-col gap-1 text-sm text-steel">
                    Detalle (opcional)
                    <textarea
                        v-model="formDescartar.detalle"
                        rows="2"
                        class="rounded-md border border-hairline px-2 py-1.5 text-sm"
                    />
                </label>

                <ul v-if="erroresDescartar.length > 0" class="text-sm text-oxide">
                    <li v-for="error in erroresDescartar" :key="error">{{ error }}</li>
                </ul>

                <div class="flex justify-end gap-2">
                    <button
                        type="button"
                        class="rounded-md border border-hairline px-3 py-1.5 text-sm"
                        @click="descartando = null"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        data-testid="confirmar-descartar"
                        class="rounded-md bg-teja px-3 py-1.5 text-sm font-medium text-white hover:bg-teja-deep disabled:opacity-60"
                        :disabled="formDescartar.processing"
                    >
                        Descartar
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
