import { enProduccion } from '@/lib/estadosDeOrden';
import type { InsumoFaltante } from './InsumosFaltantes.vue';

export interface Producto {
    id: number;
    codigo_sku: string;
    descripcion: string;
}

export interface Planificacion {
    id: number;
    nombre: string;
}

export interface OperarioDisponible {
    id: number;
    nombre: string;
}

export interface MaquinariaDisponible {
    id: number;
    nombre: string;
    estado: string;
    seleccionable: boolean;
    etapas: string[];
}

export interface EtapaOpcion {
    id: number;
    nombre: string;
}

export interface EtapaDetalle {
    etapa_id: number;
    nombre: string;
    producida: number;
    rechazadas: number;
    faltante: number;
    controlada: boolean;
}

export interface Parte {
    id: number;
    etapa_id: number;
    etapa: string;
    fecha: string;
    cantidad: number;
    maquinaria: string | null;
    observaciones: string | null;
}

export interface ControlCalidad {
    id: number;
    fecha: string | null;
    etapa: string | null;
    aprobada: number;
    rechazada: number;
    motivo: string | null;
}

export interface Orden {
    id: number;
    producto: Producto | null;
    planificacion: string | null;
    estado: string;
    cantidad_requerida: number;
    cantidad_producida: number;
    fecha_entrega: string;
    fecha_inicio: string | null;
    fecha_prevista_inicio: string | null;
    prioridad_actual: number;
    operarios: string[];
    operario_ids: number[];
    maquinarias: string[];
    maquinaria_ids: number[];
    etapas: string[];
    etapas_con_ids: EtapaOpcion[];
    etapas_detalle: EtapaDetalle[];
    insumos_faltantes: InsumoFaltante[];
    partes: Parte[];
    controles: ControlCalidad[];
    conformado_primera_etapa: number;
    conformado_ultima_etapa: number;
    aprobadas_ultima_etapa: number | null;
    tiene_control_calidad: boolean;
    avance: number;
}

export function puedeRegistrarCalidad(estado: string): boolean {
    return enProduccion(estado);
}
