import { onBeforeUnmount, watch } from 'vue';

const ESPERA_POR_DEFECTO_MS = 300;

/**
 * Runs `aplicar` shortly after any of the watched filter values change, so the
 * list updates while the user types or picks a value without pressing a button.
 * Rapid consecutive changes are coalesced into a single call.
 */
export function useFiltrosEnVivo(
    valores: () => unknown,
    aplicar: () => void,
    esperaMs: number = ESPERA_POR_DEFECTO_MS,
): void {
    let temporizador: ReturnType<typeof setTimeout> | null = null;

    function cancelar(): void {
        if (temporizador !== null) {
            clearTimeout(temporizador);
            temporizador = null;
        }
    }

    watch(valores, () => {
        cancelar();
        temporizador = setTimeout(() => {
            temporizador = null;
            aplicar();
        }, esperaMs);
    });

    onBeforeUnmount(cancelar);
}
