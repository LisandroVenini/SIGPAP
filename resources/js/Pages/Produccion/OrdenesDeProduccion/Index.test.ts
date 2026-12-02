import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { enableAutoUnmount, mount, type VueWrapper } from '@vue/test-utils';
import { nextTick, reactive } from 'vue';
import { hoyISO, sumarDias } from '../../../lib/fechas';

enableAutoUnmount(afterEach);

const hoisted = vi.hoisted(() => {
    const post = vi.fn();
    const put = vi.fn();
    const patch = vi.fn();
    const reset = vi.fn();
    const clearErrors = vi.fn();
    const routerGet = vi.fn();
    const routerPost = vi.fn();

    const page = {
        props: {
            flash: { success: null as string | null },
            errors: {} as Record<string, string>,
        },
    };

    return { post, put, patch, reset, clearErrors, routerGet, routerPost, page };
});

vi.mock('@inertiajs/vue3', () => ({
    Head: { template: '<div />' },
    Link: { props: ['href'], template: '<a :href="href"><slot /></a>' },
    useForm: (initial: Record<string, unknown>) => {
        const form: Record<string, unknown> = {
            ...initial,
            errors: {},
            processing: false,
            reset: hoisted.reset,
            clearErrors: hoisted.clearErrors,
        };

        const capture = (spy: typeof hoisted.post) => (url: string, options?: unknown) => {
            spy(url, options, JSON.parse(JSON.stringify(form)));
        };

        form.post = capture(hoisted.post);
        form.put = capture(hoisted.put);
        form.patch = capture(hoisted.patch);

        return reactive(form);
    },
    usePage: () => hoisted.page,
    router: { get: hoisted.routerGet, post: hoisted.routerPost },
}));

vi.mock('../../../Layouts/AppLayout.vue', () => ({
    default: { template: '<div><slot /></div>' },
}));

import Ordenes from './Index.vue';

const planificacion = { id: 1, nombre: 'Semana 12' };
const productoA = { id: 10, codigo_sku: 'PT-A', descripcion: 'Silla' };
const productoB = { id: 11, codigo_sku: 'PT-B', descripcion: 'Mesa' };
const operarioA = { id: 1, nombre: 'García, Ana' };
const operarioB = { id: 2, nombre: 'Fernández, Luis' };
const maquinariaDisponible = {
    id: 1,
    nombre: 'Lijadora orbital',
    estado: 'Disponible',
    seleccionable: true,
    etapas: ['Corte'],
};
const maquinariaMantenimiento = {
    id: 2,
    nombre: 'Cepilladora',
    estado: 'En Mantenimiento',
    seleccionable: false,
    etapas: [],
};

const etapasDetalle = [
    { etapa_id: 10, nombre: 'Corte', producida: 4, rechazadas: 0, faltante: 6, controlada: false },
    { etapa_id: 11, nombre: 'Lijado', producida: 10, rechazadas: 1, faltante: 0, controlada: true },
];

const ordenBase = {
    id: 1,
    producto: { id: 10, codigo_sku: 'PT-A', descripcion: 'Silla' },
    planificacion: 'Semana 12',
    estado: 'Pendiente de asignación',
    cantidad_requerida: 10,
    cantidad_producida: 0,
    fecha_entrega: '2026-11-15',
    fecha_inicio: null,
    fecha_prevista_inicio: null,
    prioridad_actual: 1,
    operarios: ['García, Ana'],
    operario_ids: [1],
    maquinarias: ['Lijadora orbital'],
    maquinaria_ids: [1],
    etapas: ['Corte', 'Lijado'],
    etapas_con_ids: [
        { id: 10, nombre: 'Corte' },
        { id: 11, nombre: 'Lijado' },
    ],
    etapas_detalle: etapasDetalle,
    insumos_faltantes: [],
    partes: [],
    controles: [],
    conformado_primera_etapa: 0,
    conformado_ultima_etapa: 0,
    aprobadas_ultima_etapa: null,
    tiene_control_calidad: false,
    avance: 0,
};

const props = {
    ordenes: {
        data: [ordenBase],
        links: [],
        from: 1,
        to: 1,
        total: 1,
    },
    planificaciones: [planificacion],
    productos: [productoA, productoB],
    estados: [
        'Pendiente de asignación',
        'Pendiente por Insumos',
        'Asignada',
        'En Curso',
        'Pendiente de control de calidad',
        'Pospuesta',
        'Cerrada',
        'Anulada',
    ],
    filtros: {},
    operariosDisponibles: [operarioA, operarioB],
    maquinariasDisponibles: [maquinariaDisponible, maquinariaMantenimiento],
};

function botonMenu(wrapper: VueWrapper, ordenId = 1) {
    return wrapper.find(`[data-testid="menu-orden-${ordenId}"]`);
}

async function abrirMenu(wrapper: VueWrapper, ordenId = 1): Promise<void> {
    await botonMenu(wrapper, ordenId).trigger('click');
}

async function elegirAccion(wrapper: VueWrapper, label: string): Promise<void> {
    const accion = wrapper.findAll('button').find((button) => button.text() === label);

    expect(accion).toBeDefined();
    await accion?.trigger('click');
}

async function ejecutarAccionDeOrden(
    wrapper: VueWrapper,
    label: string,
    ordenId = 1,
): Promise<void> {
    await abrirMenu(wrapper, ordenId);
    await elegirAccion(wrapper, label);
}

function ordenCon(overrides: Record<string, unknown>) {
    return {
        ...props,
        ordenes: {
            ...props.ordenes,
            data: [{ ...ordenBase, ...overrides }],
        },
    };
}

describe('Produccion OrdenesDeProduccion page', () => {
    beforeEach(() => {
        hoisted.post.mockClear();
        hoisted.put.mockClear();
        hoisted.patch.mockClear();
        hoisted.routerGet.mockClear();
        hoisted.routerPost.mockClear();
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('renders the ordenes', () => {
        // Arrange / Act
        const wrapper = mount(Ordenes, { props });

        // Assert
        expect(wrapper.text()).toContain('Silla');
        expect(wrapper.text()).toContain('PT-A');
        expect(wrapper.text()).toContain('Pendiente de asignación');
    });

    it('opens the new-order drawer already filled in when it arrives from an accepted urgent order', async () => {
        // Arrange
        window.history.pushState(
            {},
            '',
            '/produccion/ordenes-de-produccion?nueva=1&articulo_id=10&cantidad=3&fecha_entrega=2026-12-10',
        );

        // Act
        const wrapper = mount(Ordenes, { props });
        await nextTick();
        window.history.pushState({}, '', '/');

        // Assert
        const form = wrapper.get('[data-testid="nueva-orden-form"]');
        expect((form.get('input[type="number"]').element as HTMLInputElement).value).toBe('3');
        expect((form.get('select:not(#planificacion)').element as HTMLSelectElement).value).toBe(
            '10',
        );
    });

    it('does not open the new-order drawer on its own without the marker', () => {
        // Arrange / Act
        const wrapper = mount(Ordenes, { props });

        // Assert
        expect(wrapper.find('[data-testid="nueva-orden-form"]').exists()).toBe(false);
    });

    it('renders assigned resources', () => {
        // Arrange / Act
        const wrapper = mount(Ordenes, { props });

        // Assert
        expect(wrapper.text()).toContain('García, Ana');
        expect(wrapper.text()).toContain('Lijadora orbital');
    });

    it('renders empty state when there are no orders', () => {
        // Arrange / Act
        const wrapper = mount(Ordenes, {
            props: { ...props, ordenes: { ...props.ordenes, data: [], total: 0 } },
        });

        // Assert
        expect(wrapper.text()).toContain('No hay órdenes de producción registradas.');
    });

    it('only accepts whole numbers for the quantity of a new order', async () => {
        // Arrange
        const wrapper = mount(Ordenes, { props, attachTo: document.body });

        // Act
        const nuevo = wrapper.findAll('button').find((button) => button.text() === 'Nueva orden');
        await nuevo?.trigger('click');

        // Assert
        const cantidad = wrapper.find('[data-testid="nueva-orden-form"] input[type="number"]');
        expect(cantidad.attributes('step')).toBe('1');
        expect(cantidad.attributes('min')).toBe('1');
    });

    it('posts a batch order with both lines and the chosen mode', async () => {
        // Arrange
        const wrapper = mount(Ordenes, { props, attachTo: document.body });

        // Act
        const nuevo = wrapper.findAll('button').find((button) => button.text() === 'Nueva orden');
        await nuevo?.trigger('click');

        const form = wrapper.find('[data-testid="nueva-orden-form"]');
        const fechaEntrega = sumarDias(hoyISO(), 5);
        await form.find('#fecha_entrega').setValue(fechaEntrega);

        const selects = form.findAll('select');
        await selects[1].setValue(String(productoA.id));
        await form.find('input[type="number"]').setValue('5');

        const agregar = wrapper
            .findAll('button')
            .find((button) => button.text() === 'Agregar línea');
        await agregar?.trigger('click');

        const selectsConDos = form.findAll('select');
        await selectsConDos[2].setValue(String(productoB.id));
        const cantidades = form.findAll('input[type="number"]');
        await cantidades[1].setValue('3');

        await form.trigger('submit.prevent');

        // Assert
        expect(hoisted.post).toHaveBeenCalledWith(
            '/produccion/ordenes-de-produccion',
            expect.objectContaining({ preserveScroll: true }),
            expect.any(Object),
        );

        const payload = hoisted.post.mock.calls[0][2];
        expect(payload.lineas).toHaveLength(2);
        expect(payload.lineas[0].articulo_id).toBe(productoA.id);
        expect(Number(payload.lineas[0].cantidad)).toBe(5);
        expect(payload.lineas[1].articulo_id).toBe(productoB.id);
        expect(Number(payload.lineas[1].cantidad)).toBe(3);
        expect(payload.modo).toBe('solo_disponibles');
        expect(payload.planificacion_de_produccion_id).toBe(planificacion.id);
        expect(payload.fecha_entrega).toBe(fechaEntrega);
    });

    it('preselects the assigned resources when opening the assignment drawer', async () => {
        // Arrange
        const wrapper = mount(Ordenes, { props, attachTo: document.body });

        // Act
        await ejecutarAccionDeOrden(wrapper, 'Asignar recursos');

        // Assert
        const marcados = wrapper
            .findAll('input[type="checkbox"]')
            .filter((checkbox) => (checkbox.element as HTMLInputElement).checked);

        expect(marcados).toHaveLength(2);
    });

    it('opens the edit drawer and puts the changes', async () => {
        // Arrange
        const wrapper = mount(Ordenes, { props, attachTo: document.body });

        // Act
        await ejecutarAccionDeOrden(wrapper, 'Modificar');

        // The date picker rejects past dates, so the target date is relative to today.
        const nuevaFecha = sumarDias(hoyISO(), 10);
        const form = wrapper.find('[data-testid="modificar-orden-form"]');
        await form.find('input[type="number"]').setValue('25');
        await form.find('#fecha_entrega_modificar').setValue(nuevaFecha);
        await form.trigger('submit.prevent');

        // Assert
        expect(wrapper.find('[data-testid="menu-acciones"]').exists()).toBe(false);

        const payload = hoisted.put.mock.calls[0][2];
        expect(Number(payload.cantidad)).toBe(25);
        expect(payload.fecha_entrega).toBe(nuevaFecha);
        expect(hoisted.put).toHaveBeenCalledWith(
            '/produccion/ordenes-de-produccion/1',
            expect.objectContaining({ preserveScroll: true }),
            expect.any(Object),
        );
    });

    it('opens the anular drawer and posts with motivo', async () => {
        // Arrange
        const wrapper = mount(Ordenes, { props, attachTo: document.body });

        // Act
        await ejecutarAccionDeOrden(wrapper, 'Anular');
        await wrapper.find('[data-testid="anular-orden-form"]').trigger('submit.prevent');

        // Assert
        expect(hoisted.post).toHaveBeenCalledWith(
            '/produccion/ordenes-de-produccion/1/anular',
            expect.objectContaining({ preserveScroll: true }),
            expect.any(Object),
        );
    });

    it('applies the filters through the router', async () => {
        // Arrange
        const wrapper = mount(Ordenes, { props });

        // Act
        await wrapper.find('[data-testid="filtros-form"]').trigger('submit.prevent');

        // Assert
        expect(hoisted.routerGet).toHaveBeenCalledWith(
            '/produccion/ordenes-de-produccion',
            expect.any(Object),
            expect.any(Object),
        );
    });

    it('opens the assignment drawer and puts the payload', async () => {
        // Arrange
        const wrapper = mount(Ordenes, { props, attachTo: document.body });

        // Act
        await ejecutarAccionDeOrden(wrapper, 'Asignar recursos');

        const form = wrapper.find('[data-testid="asignar-recursos-form"]');
        const checkboxes = form.findAll('input[type="checkbox"]');
        await checkboxes[0].setValue(true);
        await checkboxes[2].setValue(true);
        await form.trigger('submit.prevent');

        // Assert
        const payload = hoisted.put.mock.calls[0][2];
        expect(payload.operarios).toContain(operarioA.id);
        expect(payload.maquinarias).toContain(maquinariaDisponible.id);
        expect(hoisted.put).toHaveBeenCalledWith(
            '/produccion/ordenes-de-produccion/1/recursos',
            expect.objectContaining({ preserveScroll: true }),
            expect.any(Object),
        );
    });

    it('warns about the route stages that no selected machine covers', async () => {
        // Arrange
        const wrapper = mount(Ordenes, { props, attachTo: document.body });

        // Act
        await ejecutarAccionDeOrden(wrapper, 'Asignar recursos');

        // Assert
        const aviso = wrapper.find('[data-testid="etapas-sin-maquinaria"]');
        expect(aviso.exists()).toBe(true);
        expect(aviso.text()).toContain('Lijado');
        expect(aviso.text()).not.toContain('Corte');
    });

    it('posts iniciar through the router', async () => {
        // Arrange
        const wrapper = mount(Ordenes, {
            props: ordenCon({ estado: 'Asignada' }),
            attachTo: document.body,
        });

        // Act
        await ejecutarAccionDeOrden(wrapper, 'Iniciar');

        // Assert
        expect(hoisted.routerPost).toHaveBeenCalledWith(
            '/produccion/ordenes-de-produccion/1/iniciar',
            {},
            expect.objectContaining({ preserveScroll: true }),
        );
    });

    it('does not post iniciar twice while the first request is in flight', async () => {
        // Arrange
        const wrapper = mount(Ordenes, {
            props: ordenCon({ estado: 'Asignada' }),
            attachTo: document.body,
        });

        // Act
        await ejecutarAccionDeOrden(wrapper, 'Iniciar');
        await ejecutarAccionDeOrden(wrapper, 'Iniciar');

        // Assert
        expect(hoisted.routerPost).toHaveBeenCalledTimes(1);
    });

    it('disables unavailable machinery in the assignment drawer', async () => {
        // Arrange
        const wrapper = mount(Ordenes, { props, attachTo: document.body });

        // Act
        await ejecutarAccionDeOrden(wrapper, 'Asignar recursos');

        const form = wrapper.find('[data-testid="asignar-recursos-form"]');
        const checkboxes = form.findAll('input[type="checkbox"]');

        // Assert
        expect((checkboxes[2].element as HTMLInputElement).disabled).toBe(false);
        expect((checkboxes[3].element as HTMLInputElement).disabled).toBe(true);
    });

    it('renders the progress column with the advance text', () => {
        // Arrange
        const enCursoProps = ordenCon({
            estado: 'En Curso',
            partes: [
                {
                    id: 1,
                    etapa_id: 10,
                    etapa: 'Corte',
                    fecha: '2026-10-30',
                    cantidad: 4,
                    maquinaria: null,
                    observaciones: null,
                },
            ],
            avance: 40,
        });

        // Act
        const wrapper = mount(Ordenes, { props: enCursoProps });

        // Assert
        expect(wrapper.text()).toContain('40%');
        expect(wrapper.findAll('[data-testid="segmento-de-avance"]')).toHaveLength(2);
    });

    it('does not offer the cargar parte action anymore', async () => {
        // Arrange
        const wrapper = mount(Ordenes, {
            props: ordenCon({ estado: 'En Curso' }),
            attachTo: document.body,
        });

        // Act
        await abrirMenu(wrapper);

        // Assert
        expect(wrapper.text()).not.toContain('Cargar parte');
        expect(wrapper.find('[data-testid="parte-form"]').exists()).toBe(false);
        expect(wrapper.text()).toContain('Registrar calidad');
    });

    it('does not offer the modify action for an in-progress order', async () => {
        // Arrange
        const wrapper = mount(Ordenes, {
            props: ordenCon({ estado: 'En Curso' }),
            attachTo: document.body,
        });

        // Act
        await abrirMenu(wrapper);

        // Assert
        expect(wrapper.text()).not.toContain('Modificar');
        expect(wrapper.text()).toContain('Registrar calidad');
    });

    it('does not offer the actions menu for a closed order', () => {
        // Arrange / Act
        const wrapper = mount(Ordenes, {
            props: ordenCon({ estado: 'Cerrada' }),
            attachTo: document.body,
        });

        // Assert
        expect(botonMenu(wrapper).exists()).toBe(false);
        expect(wrapper.text()).not.toContain('Modificar');
        expect(wrapper.text()).toContain('Cerrada');
    });

    it('does not offer the actions menu for a cancelled order', () => {
        // Arrange / Act
        const wrapper = mount(Ordenes, {
            props: ordenCon({ estado: 'Anulada' }),
            attachTo: document.body,
        });

        // Assert
        expect(botonMenu(wrapper).exists()).toBe(false);
        expect(wrapper.text()).not.toContain('Modificar');
        expect(wrapper.text()).toContain('Anulada');
    });

    it('expands an order to show its etapas_detalle', async () => {
        // Arrange
        const conEtapasProps = ordenCon({
            estado: 'En Curso',
            etapas_detalle: [
                ...etapasDetalle,
                {
                    etapa_id: 12,
                    nombre: 'Pintura',
                    producida: 0,
                    rechazadas: 0,
                    faltante: 5,
                    controlada: false,
                },
            ],
        });
        const wrapper = mount(Ordenes, { props: conEtapasProps });
        const chevron = wrapper.find('[data-testid="expandir-orden-1"]');

        // Act
        expect(chevron.attributes('aria-expanded')).toBe('false');
        expect(chevron.attributes('aria-controls')).toBe('etapas-orden-1');
        await chevron.trigger('click');

        // Assert
        const subtabla = wrapper.find('[data-testid="etapas-orden-1"]');
        expect(chevron.attributes('aria-expanded')).toBe('true');
        expect(subtabla.exists()).toBe(true);
        expect(subtabla.text()).toContain('Corte');
        expect(subtabla.text()).toContain('4');
        expect(subtabla.text()).toContain('6');
        expect(subtabla.text()).toContain('En curso');
        expect(subtabla.text()).toContain('Completada');
        expect(subtabla.text()).toContain('Sin iniciar');
        expect(subtabla.text()).toContain('5');
    });

    it('lists the missing supplies of an order pending for them', async () => {
        // Arrange
        const wrapper = mount(Ordenes, {
            props: ordenCon({
                estado: 'Pendiente por Insumos',
                insumos_faltantes: [
                    { articulo: 'Barniz poliuretánico', unidad: 'Litro', falta: 153 },
                ],
            }),
        });

        // Act
        await wrapper.find('[data-testid="expandir-orden-1"]').trigger('click');

        // Assert
        const faltantes = wrapper.find('[data-testid="insumos-faltantes-1"]');
        expect(faltantes.exists()).toBe(true);
        expect(faltantes.text()).toContain('Barniz poliuretánico');
        expect(faltantes.text()).toContain('153');
        expect(faltantes.text()).toContain('Litro');
    });

    it('shows no missing supplies block when nothing is missing', async () => {
        // Arrange
        const wrapper = mount(Ordenes, { props });

        // Act
        await wrapper.find('[data-testid="expandir-orden-1"]').trigger('click');

        // Assert
        expect(wrapper.find('[data-testid="insumos-faltantes-1"]').exists()).toBe(false);
    });

    it('shows rejected units per stage', async () => {
        // Arrange
        const wrapper = mount(Ordenes, { props });

        // Act
        await wrapper.find('[data-testid="expandir-orden-1"]').trigger('click');

        // Assert
        const subtabla = wrapper.find('[data-testid="etapas-orden-1"]');
        expect(subtabla.text()).toContain('Rechazadas');
        expect(subtabla.find('.text-oxide').text()).toBe('1');
    });

    it('collapses the expanded order when triggered again', async () => {
        // Arrange
        const wrapper = mount(Ordenes, { props });
        const chevron = wrapper.find('[data-testid="expandir-orden-1"]');

        // Act
        await chevron.trigger('click');
        expect(wrapper.find('[data-testid="etapas-orden-1"]').exists()).toBe(true);

        await chevron.trigger('click');

        // Assert
        expect(wrapper.find('[data-testid="etapas-orden-1"]').exists()).toBe(false);
    });

    it('keeps only one order expanded at a time', async () => {
        // Arrange
        const segundaOrden = {
            ...ordenBase,
            id: 2,
            producto: productoB,
            etapas_detalle: [
                {
                    etapa_id: 20,
                    nombre: 'Armado',
                    producida: 2,
                    rechazadas: 0,
                    faltante: 3,
                    controlada: false,
                },
            ],
        };
        const dosOrdenes = {
            ...props,
            ordenes: {
                ...props.ordenes,
                data: [ordenBase, segundaOrden],
                total: 2,
            },
        };
        const wrapper = mount(Ordenes, { props: dosOrdenes });

        // Act
        await wrapper.find('[data-testid="expandir-orden-1"]').trigger('click');
        await wrapper.find('[data-testid="expandir-orden-2"]').trigger('click');

        // Assert
        expect(wrapper.find('[data-testid="etapas-orden-1"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="etapas-orden-2"]').text()).toContain('Armado');
    });

    it('closes the action menu on Escape and returns focus to the trigger', async () => {
        // Arrange
        const wrapper = mount(Ordenes, { props, attachTo: document.body });
        const trigger = botonMenu(wrapper);

        await trigger.trigger('click');
        expect(trigger.attributes('aria-expanded')).toBe('true');
        expect(wrapper.find('[data-testid="etapas-orden-1"]').exists()).toBe(false);

        // Act
        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }));
        await nextTick();

        // Assert
        expect(trigger.attributes('aria-expanded')).toBe('false');
        expect(wrapper.find('[data-testid="menu-acciones"]').exists()).toBe(false);
        expect(document.activeElement).toBe(trigger.element);
    });

    it('keeps only one action menu open at a time', async () => {
        // Arrange
        const segundaOrden = { ...ordenBase, id: 2, producto: productoB };
        const dosOrdenes = {
            ...props,
            ordenes: {
                ...props.ordenes,
                data: [ordenBase, segundaOrden],
                total: 2,
            },
        };
        const wrapper = mount(Ordenes, { props: dosOrdenes, attachTo: document.body });

        // Act
        await abrirMenu(wrapper, 1);
        await abrirMenu(wrapper, 2);

        // Assert
        expect(wrapper.findAll('[data-testid="menu-acciones"]')).toHaveLength(1);
        expect(botonMenu(wrapper, 1).attributes('aria-expanded')).toBe('false');
        expect(botonMenu(wrapper, 2).attributes('aria-expanded')).toBe('true');
    });

    it('closes the action menu on an outside pointerdown', async () => {
        // Arrange
        const wrapper = mount(Ordenes, { props, attachTo: document.body });

        await abrirMenu(wrapper);
        expect(wrapper.find('[data-testid="menu-acciones"]').exists()).toBe(true);

        // Act
        document.body.dispatchEvent(new Event('pointerdown', { bubbles: true }));
        await nextTick();

        // Assert
        expect(wrapper.find('[data-testid="menu-acciones"]').exists()).toBe(false);
    });

    it('renders the pospuesta badge', () => {
        // Arrange / Act
        const wrapper = mount(Ordenes, { props: ordenCon({ estado: 'Pospuesta' }) });

        // Assert
        expect(wrapper.text()).toContain('Pospuesta');
    });

    it('shows registrar calidad and cerrar orden for en curso orders', async () => {
        // Arrange
        const wrapper = mount(Ordenes, {
            props: ordenCon({ estado: 'En Curso' }),
            attachTo: document.body,
        });

        // Act
        await abrirMenu(wrapper);

        // Assert
        expect(wrapper.text()).toContain('Registrar calidad');
        expect(wrapper.text()).toContain('Cerrar orden');
    });

    it('shows registrar calidad and cerrar orden while pending quality control', async () => {
        // Arrange
        const wrapper = mount(Ordenes, {
            props: ordenCon({ estado: 'Pendiente de control de calidad' }),
            attachTo: document.body,
        });

        // Act
        await abrirMenu(wrapper);

        // Assert
        expect(wrapper.text()).toContain('Pendiente de control de calidad');
        expect(wrapper.text()).toContain('Registrar calidad');
        expect(wrapper.text()).toContain('Cerrar orden');
    });

    it('shows posponer for allowed states', async () => {
        // Arrange
        const wrapper = mount(Ordenes, { props, attachTo: document.body });

        // Act
        await abrirMenu(wrapper);

        // Assert
        expect(wrapper.text()).toContain('Posponer');
    });

    it('shows reanudar for pospuesta orders', async () => {
        // Arrange
        const wrapper = mount(Ordenes, {
            props: ordenCon({ estado: 'Pospuesta' }),
            attachTo: document.body,
        });

        // Act
        await abrirMenu(wrapper);

        // Assert
        expect(wrapper.text()).toContain('Reanudar');
    });

    it('hides anular for started orders', async () => {
        // Arrange
        const wrapper = mount(Ordenes, {
            props: ordenCon({ fecha_inicio: '2026-11-01' }),
            attachTo: document.body,
        });

        // Act
        await abrirMenu(wrapper);

        // Assert
        expect(wrapper.text()).not.toContain('Anular');
    });

    it('hides anular for orders with partes', async () => {
        // Arrange
        const conPartesProps = ordenCon({
            partes: [
                {
                    id: 1,
                    etapa_id: 10,
                    etapa: 'Corte',
                    fecha: '2026-10-30',
                    cantidad: 4,
                    maquinaria: null,
                    observaciones: null,
                },
            ],
        });
        const wrapper = mount(Ordenes, {
            props: conPartesProps,
            attachTo: document.body,
        });

        // Act
        await abrirMenu(wrapper);

        // Assert
        expect(wrapper.text()).not.toContain('Anular');
    });

    it('approves a whole stage with a single click and no rejections', async () => {
        // Arrange
        const wrapper = mount(Ordenes, {
            props: ordenCon({ estado: 'En Curso' }),
            attachTo: document.body,
        });

        // Act
        await ejecutarAccionDeOrden(wrapper, 'Registrar calidad');

        const form = wrapper.find('[data-testid="calidad-form"]');
        const boton = form.find('[data-testid="registrar-calidad"]');
        await form.trigger('submit.prevent');

        // Assert
        expect(form.find('[data-testid="bloque-rechazos"]').exists()).toBe(false);
        expect(boton.text()).toContain('Aprobar las 4 unidades');
        expect(hoisted.post).toHaveBeenCalledWith(
            '/produccion/ordenes-de-produccion/1/calidad',
            expect.objectContaining({ preserveScroll: true }),
            expect.any(Object),
        );

        const payload = hoisted.post.mock.calls[0][2];
        expect(Number(payload.etapa_id)).toBe(10);
        expect(Number(payload.cantidad_rechazada)).toBe(0);
        expect(payload.motivo).toBe('');
    });

    it('loads rejections only after turning the switch on and requires a reason', async () => {
        // Arrange
        const wrapper = mount(Ordenes, {
            props: ordenCon({ estado: 'En Curso' }),
            attachTo: document.body,
        });

        // Act
        await ejecutarAccionDeOrden(wrapper, 'Registrar calidad');

        const form = wrapper.find('[data-testid="calidad-form"]');
        await form.find('#hay_rechazos').trigger('click');
        const boton = form.find('[data-testid="registrar-calidad"]');

        // Assert
        expect(form.find('[data-testid="bloque-rechazos"]').exists()).toBe(true);
        expect(boton.attributes('disabled')).toBeDefined();

        // Act
        await form.find('#cantidad_rechazada').setValue('2');
        const chip = form.findAll('button').find((boton) => boton.text() === 'Defecto de laca');
        await chip?.trigger('click');
        await form.find('#motivo_calidad').setValue('Patas flojas');

        // Assert
        expect(boton.attributes('disabled')).toBeUndefined();
        expect(boton.text()).toContain('Registrar con 2 rechazadas');

        // Act
        await form.trigger('submit.prevent');

        // Assert
        const payload = hoisted.post.mock.calls[0][2];
        expect(Number(payload.cantidad_rechazada)).toBe(2);
        expect(payload.motivo).toBe('Defecto de laca: Patas flojas');
    });

    it('offers to close the order once the quality control is registered', async () => {
        // Arrange
        hoisted.post.mockImplementation((_url: string, options: { onSuccess?: () => void }) => {
            options.onSuccess?.();
        });
        const wrapper = mount(Ordenes, {
            props: ordenCon({
                estado: 'Pendiente de control de calidad',
                etapas_detalle: [
                    {
                        etapa_id: 10,
                        nombre: 'Corte',
                        producida: 10,
                        rechazadas: 0,
                        faltante: 0,
                        controlada: false,
                    },
                ],
            }),
            attachTo: document.body,
        });

        // Act
        await ejecutarAccionDeOrden(wrapper, 'Registrar calidad');
        await wrapper.find('[data-testid="calidad-form"]').trigger('submit.prevent');

        // Assert
        expect(wrapper.text()).toContain('Control registrado');
        expect(wrapper.find('[data-testid="calidad-form"]').exists()).toBe(false);

        // Act
        await wrapper.find('[data-testid="cerrar-orden-desde-calidad"]').trigger('click');

        // Assert
        expect(wrapper.text()).toContain('Unidades finales');
    });

    it('computes the approved units from the units not rejected before', async () => {
        // Arrange
        const wrapper = mount(Ordenes, {
            props: ordenCon({
                estado: 'En Curso',
                etapas_detalle: [
                    {
                        etapa_id: 10,
                        nombre: 'Corte',
                        producida: 10,
                        rechazadas: 3,
                        faltante: 3,
                        controlada: true,
                    },
                ],
            }),
            attachTo: document.body,
        });

        // Act
        await ejecutarAccionDeOrden(wrapper, 'Registrar calidad');

        const form = wrapper.find('[data-testid="calidad-form"]');
        await form.find('#hay_rechazos').trigger('click');
        await form.find('#cantidad_rechazada').setValue('2');

        // Assert
        expect(form.find('[data-testid="aprobadas"]').text()).toBe('5');
        expect(form.find('#cantidad_rechazada').attributes('max')).toBe('7');
    });

    it('caps the rejected quantity at the conformed units of the stage', async () => {
        // Arrange
        const wrapper = mount(Ordenes, {
            props: ordenCon({ estado: 'En Curso' }),
            attachTo: document.body,
        });

        // Act
        await ejecutarAccionDeOrden(wrapper, 'Registrar calidad');

        const form = wrapper.find('[data-testid="calidad-form"]');
        await form.find('#hay_rechazos').trigger('click');
        await form.find('#cantidad_rechazada').setValue('50');

        // Assert
        expect(form.find('[data-testid="rechazadas"]').text()).toBe('4');
        expect(form.find('#cantidad_rechazada').attributes('max')).toBe('4');
    });

    it('shows the quality control history and its summary in the calidad drawer', async () => {
        // Arrange
        const conControlesProps = ordenCon({
            estado: 'En Curso',
            controles: [
                {
                    id: 5,
                    fecha: '2026-11-18',
                    etapa: 'Corte',
                    aprobada: 15,
                    rechazada: 1,
                    motivo: 'Detalle de laca en el borde.',
                },
            ],
        });
        const wrapper = mount(Ordenes, {
            props: conControlesProps,
            attachTo: document.body,
        });

        // Act
        await ejecutarAccionDeOrden(wrapper, 'Registrar calidad');

        // Assert
        const historial = wrapper.find('[data-testid="historial-calidad"]');
        expect(historial.exists()).toBe(true);
        expect(historial.text()).toContain('Detalle de laca en el borde.');
        expect(historial.text()).toContain('Corte');
        expect(historial.text()).toContain('6.25%');
    });

    it('lets a closed order with controls open the quality history without the form', async () => {
        // Arrange
        const cerradaConControles = ordenCon({
            estado: 'Cerrada',
            controles: [
                {
                    id: 7,
                    fecha: '2026-11-18',
                    etapa: null,
                    aprobada: 9,
                    rechazada: 1,
                    motivo: 'Defecto final',
                },
            ],
        });
        const wrapper = mount(Ordenes, {
            props: cerradaConControles,
            attachTo: document.body,
        });

        // Act
        await ejecutarAccionDeOrden(wrapper, 'Ver calidad');

        // Assert
        const historial = wrapper.find('[data-testid="historial-calidad"]');
        expect(historial.exists()).toBe(true);
        expect(historial.text()).toContain('Defecto final');
        expect(historial.text()).toContain('Orden completa');
        expect(wrapper.find('[data-testid="calidad-form"]').exists()).toBe(false);
    });

    it('opens the cerrar drawer and posts unidades finales', async () => {
        // Arrange
        const enCursoProps = ordenCon({
            estado: 'En Curso',
            conformado_ultima_etapa: 10,
            aprobadas_ultima_etapa: 10,
            tiene_control_calidad: true,
        });
        const wrapper = mount(Ordenes, {
            props: enCursoProps,
            attachTo: document.body,
        });

        // Act
        await ejecutarAccionDeOrden(wrapper, 'Cerrar orden');

        const form = wrapper.find('[data-testid="cerrar-orden-form"]');
        expect(form.text()).toContain('10');
        await form.trigger('submit.prevent');

        // Assert
        expect(hoisted.post).toHaveBeenCalledWith(
            '/produccion/ordenes-de-produccion/1/cerrar',
            expect.objectContaining({ preserveScroll: true }),
            expect.any(Object),
        );

        const payload = hoisted.post.mock.calls[0][2];
        expect(Number(payload.unidades_finales)).toBe(10);
    });

    it('opens the posponer drawer and posts the payload', async () => {
        // Arrange
        const nuevaFecha = sumarDias(hoyISO(), 7);
        const wrapper = mount(Ordenes, { props, attachTo: document.body });

        // Act
        await ejecutarAccionDeOrden(wrapper, 'Posponer');

        const form = wrapper.find('[data-testid="posponer-orden-form"]');
        await form.find('#fecha_prevista_inicio').setValue(nuevaFecha);
        const checkbox = form.find('input[type="checkbox"]');
        await checkbox.setValue(true);
        await form.find('#motivo_posponer').setValue('Falta personal');
        await form.trigger('submit.prevent');

        // Assert
        expect(hoisted.post).toHaveBeenCalledWith(
            '/produccion/ordenes-de-produccion/1/posponer',
            expect.objectContaining({ preserveScroll: true }),
            expect.any(Object),
        );

        const payload = hoisted.post.mock.calls[0][2];
        expect(payload.fecha_prevista_inicio).toBe(nuevaFecha);
        expect(payload.liberar_reservas).toBe(true);
        expect(payload.motivo).toBe('Falta personal');
    });

    it('posts reanudar through the router for pospuesta orders', async () => {
        // Arrange
        const wrapper = mount(Ordenes, {
            props: ordenCon({ estado: 'Pospuesta' }),
            attachTo: document.body,
        });

        // Act
        await ejecutarAccionDeOrden(wrapper, 'Reanudar');
        const confirmar = wrapper
            .find('[data-testid="reanudar-orden-form"]')
            .findAll('button')
            .find((button) => button.text() === 'Reanudar');
        await confirmar?.trigger('click');

        // Assert
        expect(hoisted.routerPost).toHaveBeenCalledWith(
            '/produccion/ordenes-de-produccion/1/reanudar',
            {},
            expect.objectContaining({ preserveScroll: true }),
        );
    });
});
