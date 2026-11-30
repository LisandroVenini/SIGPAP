<script setup lang="ts">
withDefaults(
    defineProps<{
        procesando: boolean;
        texto: string;
        textoProcesando: string;
        peligro?: boolean;
    }>(),
    { peligro: false },
);

defineEmits<{
    cancelar: [];
}>();
</script>

<template>
    <div class="flex justify-end gap-2 border-t border-hairline pt-3">
        <button
            type="button"
            class="rounded-control border border-hairline px-4 py-2 text-sm text-ink transition-colors hover:bg-canvas"
            @click="$emit('cancelar')"
        >
            Cancelar
        </button>
        <button
            type="submit"
            :disabled="procesando"
            class="rounded-control px-4 py-2 text-sm font-medium text-white transition-colors active:scale-[0.98] disabled:opacity-60"
            :class="peligro ? 'bg-oxide hover:bg-oxide/90' : 'bg-teja hover:bg-teja-deep'"
        >
            {{ procesando ? textoProcesando : texto }}
        </button>
    </div>
</template>
