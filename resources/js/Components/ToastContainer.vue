<script setup lang="ts">
import { quitarToast, toastsActivos } from '../composables/useToast';
import { useToastsDeInertia } from '../composables/useToastsDeInertia';

const toasts = toastsActivos();

useToastsDeInertia();
</script>

<template>
    <Teleport to="body">
        <div
            class="pointer-events-none fixed top-4 right-4 z-[60] flex w-80 max-w-[calc(100vw-2rem)] flex-col gap-2"
            data-testid="toast-container"
            aria-live="polite"
        >
            <TransitionGroup
                enter-active-class="motion-safe:transition motion-safe:duration-200"
                enter-from-class="motion-safe:translate-x-4 motion-safe:opacity-0"
                leave-active-class="motion-safe:transition motion-safe:duration-150"
                leave-to-class="motion-safe:opacity-0"
            >
                <div
                    v-for="toast in toasts"
                    :key="toast.id"
                    :role="toast.tipo === 'error' ? 'alert' : 'status'"
                    :data-testid="`toast-${toast.tipo}`"
                    class="pointer-events-auto flex items-start gap-3 rounded-control border border-l-4 border-hairline bg-surface px-3 py-2.5 text-sm text-ink shadow-[0_12px_28px_rgba(34,40,31,0.14)]"
                    :class="toast.tipo === 'error' ? 'border-l-oxide' : 'border-l-pine'"
                >
                    <p class="flex-1">{{ toast.mensaje }}</p>
                    <button
                        type="button"
                        aria-label="Cerrar mensaje"
                        class="text-steel transition-colors hover:text-ink"
                        @click="quitarToast(toast.id)"
                    >
                        ×
                    </button>
                </div>
            </TransitionGroup>
        </div>
    </Teleport>
</template>
