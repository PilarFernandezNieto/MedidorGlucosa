<script setup>
import { computed } from "vue";
import {
    MEDICIONES,
    formatoFecha,
    formatoGlucosa,
    formatoNumero,
} from "../formato";

const props = defineProps({
    sesion: { type: Object, required: true },
});

const valores = computed(() =>
    [1, 2, 3].map((orden) => ({
        orden,
        medicion:
            props.sesion.mediciones.find((m) => m.orden === orden) ?? null,
    })),
);
</script>

<template>
    <RouterLink
        :to="{ name: 'sesion', params: { id: sesion.id } }"
        class="tarjeta block transition-colors hover:border-acento/40"
    >
        <div class="flex items-baseline justify-between gap-3">
            <p class="font-semibold text-tinta first-letter:uppercase">
                {{ formatoFecha(sesion.fecha_sesion) }}
            </p>
            <p class="shrink-0 text-sm text-tinta-suave">
                {{ formatoNumero(sesion.dosis_insulina) }} UI ·
                {{ sesion.nombre_insulina }}
            </p>
        </div>
        <dl class="mt-3 grid grid-cols-3 gap-2">
            <div
                v-for="{ orden, medicion } in valores"
                :key="orden"
                class="rounded-md bg-acento/5 px-2 py-2 text-center"
            >
                <dt class="text-xs text-tinta-suave">
                    {{ MEDICIONES[orden].corta }}
                </dt>
                <dd class="text-lg font-semibold text-tinta tabular-nums">
                    {{ medicion ? formatoGlucosa(medicion.valor) : "—" }}
                </dd>
            </div>
        </dl>
        <p class="mt-2 text-right text-xs text-tinta-suave">
            {{ sesion.unidad_glucosa }}
        </p>
    </RouterLink>
</template>
