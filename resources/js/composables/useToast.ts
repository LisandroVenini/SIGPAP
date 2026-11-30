import { reactive } from 'vue';

export type TipoDeToast = 'exito' | 'error';

export interface Toast {
    id: number;
    tipo: TipoDeToast;
    mensaje: string;
}

const DURACION_POR_TIPO_MS: Record<TipoDeToast, number> = {
    exito: 4000,
    error: 8000,
};

const toasts = reactive<Toast[]>([]);
const temporizadores = new Map<number, ReturnType<typeof setTimeout>>();
let siguienteId = 1;

/**
 * Shows a transient message in the shared toast stack and hides it by itself.
 *
 * The stack is a single global instance mounted by the app layout, so any page
 * can report an outcome without owning markup or state.
 */
export function mostrarToast(tipo: TipoDeToast, mensaje: string, duracionMs?: number): number {
    const id = siguienteId++;

    toasts.push({ id, tipo, mensaje });
    temporizadores.set(
        id,
        setTimeout(() => quitarToast(id), duracionMs ?? DURACION_POR_TIPO_MS[tipo]),
    );

    return id;
}

export function quitarToast(id: number): void {
    const temporizador = temporizadores.get(id);

    if (temporizador !== undefined) {
        clearTimeout(temporizador);
        temporizadores.delete(id);
    }

    const indice = toasts.findIndex((toast) => toast.id === id);

    if (indice !== -1) {
        toasts.splice(indice, 1);
    }
}

export function toastsActivos(): readonly Toast[] {
    return toasts;
}

export function reiniciarToasts(): void {
    temporizadores.forEach((temporizador) => clearTimeout(temporizador));
    temporizadores.clear();
    toasts.splice(0, toasts.length);
}
