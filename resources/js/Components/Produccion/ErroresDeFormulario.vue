<script setup lang="ts">
defineProps<{
    errors: Record<string, string>;
}>();
</script>

<template>
    <div
        v-if="Object.keys(errors).length > 0"
        class="mb-4 flex flex-col gap-1 rounded-control border border-oxide/20 bg-oxide/5 px-3 py-2"
    >
        <p v-for="(error, campo) in errors" :key="campo" class="text-xs text-oxide">
            {{ error }}
        </p>
    </div>
</template>
