<script setup>
import { useRoute } from 'vue-router';

const route = useRoute();

const secciones = [
    { id: 'inicio', texto: 'Inicio', to: { name: 'inicio' }, icono: 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z' },
    { id: 'curvas', texto: 'Curvas', to: { name: 'curvas' }, icono: 'M3 3v18h18M7 15l4-5 4 3 5-7' },
    { id: 'historial', texto: 'Historial', to: { name: 'historial' }, icono: 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01' },
    { id: 'ajustes', texto: 'Ajustes', to: { name: 'ficha' }, icono: 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z' },
];
</script>

<template>
    <nav
        class="fixed inset-x-0 bottom-0 z-20 border-t border-borde bg-superficie/95 backdrop-blur"
        style="padding-bottom: env(safe-area-inset-bottom)"
        aria-label="Navegación principal"
    >
        <ul class="mx-auto grid max-w-2xl grid-cols-4">
            <li v-for="seccion in secciones" :key="seccion.id">
                <RouterLink
                    :to="seccion.to"
                    class="flex min-h-16 flex-col items-center justify-center gap-1 text-sm font-medium"
                    :class="route.meta.seccion === seccion.id ? 'text-acento' : 'text-tinta-suave'"
                    :aria-current="route.meta.seccion === seccion.id ? 'page' : undefined"
                >
                    <span
                        class="flex h-8 w-14 items-center justify-center rounded-full transition-colors"
                        :class="route.meta.seccion === seccion.id ? 'bg-acento/10' : ''"
                    >
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path :d="seccion.icono" />
                        </svg>
                    </span>
                    {{ seccion.texto }}
                </RouterLink>
            </li>
        </ul>
    </nav>
</template>
