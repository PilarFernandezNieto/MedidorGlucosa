<script setup>
defineProps({
    titulo: { type: String, required: true },
    subtitulo: { type: String, default: "" },
    /** Ruta a la que vuelve la flecha; si no se indica, no se muestra. */
    atras: { type: [String, Object], default: null },
});
</script>

<template>
    <header class="flex items-start gap-2 px-4 pt-6 pb-4">
        <RouterLink
            v-if="atras"
            :to="atras"
            class="-ml-2 flex size-12 shrink-0 items-center justify-center rounded-md text-tinta-suave hover:bg-superficie"
            aria-label="Volver"
        >
            <svg
                class="size-6"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="M15 18l-6-6 6-6" />
            </svg>
        </RouterLink>
        <div class="min-w-0 flex-1 pt-1">
            <h1 class="text-2xl font-semibold text-tinta">{{ titulo }}</h1>
            <p v-if="subtitulo" class="mt-0.5 text-tinta-suave">
                {{ subtitulo }}
            </p>
        </div>
        <slot />
    </header>
</template>
