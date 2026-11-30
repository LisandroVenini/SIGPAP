import { usePage } from '@inertiajs/vue3';
import { watch } from 'vue';
import { mostrarToast } from './useToast';

type PropsCompartidas = {
    flash?: { success?: string | null };
    errors?: Record<string, string>;
};

/**
 * Error keys that carry a business-rule message about the whole page (as
 * opposed to a form field), so they are reported as toasts.
 */
export const CLAVES_DE_ERROR_GLOBAL = [
    'solicitud',
    'cotizacion',
    'proveedor',
    'maquinaria',
    'planificacion',
    'etapa',
    'operario',
    'plan',
    'estado',
    'insumos',
    'recursos',
    'unidad',
    'articulo',
] as const;

/**
 * Turns the success flash message and the page-level business errors of every
 * Inertia response into toasts.
 */
export function useToastsDeInertia(): void {
    const page = usePage<PropsCompartidas>();

    watch(
        () => page.props.flash,
        (flash) => {
            if (flash?.success) {
                mostrarToast('exito', flash.success);
            }
        },
        { immediate: true },
    );

    watch(
        () => page.props.errors,
        (errores) => {
            CLAVES_DE_ERROR_GLOBAL.forEach((clave) => {
                const mensaje = errores?.[clave];

                if (mensaje) {
                    mostrarToast('error', mensaje);
                }
            });
        },
        { immediate: true },
    );
}
