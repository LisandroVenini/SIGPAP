<script setup lang="ts">
defineProps<{
    mensaje: string;
    motivos: string[];
    errores: string[];
    procesando: boolean;
}>();

defineEmits<{
    confirmar: [];
    cancelar: [];
}>();

const motivo = defineModel<string>('motivo', { required: true });
const detalle = defineModel<string>('detalle', { required: true });
</script>

<template>
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-ink/30 p-4"
        data-testid="dialogo-aplicar"
    >
        <form
            class="w-full max-w-md space-y-3 rounded-panel border border-hairline bg-surface p-5"
            @submit.prevent="$emit('confirmar')"
        >
            <h3 class="text-base font-semibold text-ink">Aplicar la recomendación</h3>
            <p class="text-sm text-steel">{{ mensaje }}</p>

            <label v-if="motivos.length > 0" class="flex flex-col gap-1 text-sm text-steel">
                Motivo
                <select
                    v-model="motivo"
                    data-testid="motivo-aplicar"
                    class="rounded-md border border-hairline px-2 py-1.5 text-sm"
                >
                    <option v-for="opcion in motivos" :key="opcion" :value="opcion">
                        {{ opcion }}
                    </option>
                </select>
            </label>
            <label class="flex flex-col gap-1 text-sm text-steel">
                Detalle (opcional)
                <textarea
                    v-model="detalle"
                    rows="2"
                    class="rounded-md border border-hairline px-2 py-1.5 text-sm"
                />
            </label>

            <ul v-if="errores.length > 0" class="text-sm text-oxide" data-testid="errores-aplicar">
                <li v-for="error in errores" :key="error">{{ error }}</li>
            </ul>

            <div class="flex justify-end gap-2">
                <button
                    type="button"
                    class="rounded-md border border-hairline px-3 py-1.5 text-sm"
                    @click="$emit('cancelar')"
                >
                    Cancelar
                </button>
                <button
                    type="submit"
                    data-testid="confirmar-aplicar"
                    class="rounded-md bg-teja px-3 py-1.5 text-sm font-medium text-white hover:bg-teja-deep disabled:opacity-60"
                    :disabled="procesando"
                >
                    Confirmar y aplicar
                </button>
            </div>
        </form>
    </div>
</template>
