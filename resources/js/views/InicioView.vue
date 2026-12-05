<script setup>
import { computed, onMounted, ref } from 'vue';
import api, { mensajeError } from '../api';
import { estado } from '../estado';
import { MEDICIONES, formatoFecha, formatoHora, formatoNumero, hoyYmd } from '../formato';
import TarjetaSesion from '../components/TarjetaSesion.vue';

const sesiones = ref([]);
const ultimoPeso = ref(null);
const cargando = ref(true);
const error = ref('');

onMounted(async () => {
    try {
        const [respuestaSesiones, respuestaPesos] = await Promise.all([api.get('/sesiones'), api.get('/pesos')]);
        sesiones.value = respuestaSesiones.data.sesiones;
        ultimoPeso.value = respuestaPesos.data.registros.at(-1) ?? null;
    } catch (e) {
        error.value = mensajeError(e);
    } finally {
        cargando.value = false;
    }
});

/** Control "en curso": el más reciente, de hoy o ayer, al que le faltan mediciones. */
const controlEnCurso = computed(() => {
    const ultima = sesiones.value[0];
    if (!ultima || ultima.mediciones.length >= 3 || ultima.fecha_sesion < hoyYmd(-1)) {
        return null;
    }

    const orden = [1, 2, 3].find((o) => !ultima.mediciones.some((m) => m.orden === o));
    const prevista = { 2: ultima.hora_prevista_segunda, 3: ultima.hora_prevista_tercera }[orden] ?? null;

    return { sesion: ultima, orden, prevista };
});

const recientes = computed(() => sesiones.value.slice(0, 3));
</script>

<template>
    <main class="space-y-4 px-4 pt-6">
        <header class="flex items-start justify-between gap-3">
            <div>
                <p class="text-tinta-suave">Seguimiento de</p>
                <h1 class="text-3xl font-semibold text-tinta">{{ estado.gato.nombre }}</h1>
            </div>
            <RouterLink :to="{ name: 'ficha' }" class="boton-secundario min-h-10 px-4 text-sm">Ficha</RouterLink>
        </header>

        <section class="tarjeta">
            <h2 class="text-sm font-medium text-acento-oscuro">Pauta actual</h2>
            <p class="mt-1 text-xl font-semibold text-tinta">
                {{ formatoNumero(estado.gato.dosis_actual) }} UI · {{ estado.gato.insulina_actual }}
            </p>
            <p class="text-sm text-tinta-suave">Glucómetro en {{ estado.gato.unidad_glucosa }}</p>
        </section>

        <section v-if="controlEnCurso" class="tarjeta border-acento/40 bg-acento-claro">
            <h2 class="font-semibold text-acento-oscuro">Control en curso</h2>
            <p class="mt-1 text-tinta first-letter:uppercase">
                {{ formatoFecha(controlEnCurso.sesion.fecha_sesion) }} ·
                falta la {{ MEDICIONES[controlEnCurso.orden].titulo.toLowerCase() }}
                <template v-if="controlEnCurso.prevista">(prevista a las {{ formatoHora(controlEnCurso.prevista) }})</template>
            </p>
            <RouterLink :to="{ name: 'sesion', params: { id: controlEnCurso.sesion.id } }" class="boton mt-3 w-full">
                Continuar control
            </RouterLink>
        </section>

        <RouterLink
            :to="{ name: 'sesion-nueva' }"
            :class="controlEnCurso ? 'boton-secundario' : 'boton'"
            class="w-full"
        >
            Nuevo control de glucosa
        </RouterLink>

        <p v-if="cargando" class="py-6 text-center text-tinta-suave">Cargando…</p>
        <p v-else-if="error" class="error-campo" role="alert">{{ error }}</p>

        <template v-else>
            <section>
                <div class="mb-2 flex items-baseline justify-between">
                    <h2 class="font-semibold text-tinta">Últimos controles</h2>
                    <RouterLink v-if="sesiones.length" :to="{ name: 'historial' }" class="text-sm font-medium text-acento">Ver todos</RouterLink>
                </div>
                <p v-if="!sesiones.length" class="tarjeta text-tinta-suave">Todavía no hay controles registrados.</p>
                <div v-else class="space-y-3">
                    <TarjetaSesion v-for="sesion in recientes" :key="sesion.id" :sesion="sesion" />
                </div>
            </section>

            <RouterLink :to="{ name: 'peso' }" class="tarjeta flex items-center justify-between gap-3 hover:border-acento/40">
                <div>
                    <h2 class="text-sm font-medium text-tinta-suave">Peso</h2>
                    <p v-if="ultimoPeso" class="text-xl font-semibold text-tinta">
                        {{ formatoNumero(ultimoPeso.peso_kg) }} kg
                        <span class="text-sm font-normal text-tinta-suave">· {{ formatoFecha(ultimoPeso.fecha) }}</span>
                    </p>
                    <p v-else class="text-tinta">Sin registros</p>
                </div>
                <span class="text-sm font-medium text-acento">Registrar</span>
            </RouterLink>
        </template>
    </main>
</template>
