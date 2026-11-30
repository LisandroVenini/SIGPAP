<script setup lang="ts">
defineProps<{
    valor: number;
    descripcion: string;
}>();
</script>

<template>
    <span
        v-if="valor > 0"
        class="ml-1.5 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-teja px-1 text-[0.625rem] font-semibold text-white"
        data-testid="nav-badge"
    >
        <span aria-hidden="true">{{ valor > 9 ? '9+' : valor }}</span>
        <span class="sr-only">{{ valor }} {{ descripcion }}</span>
    </span>
</template>
