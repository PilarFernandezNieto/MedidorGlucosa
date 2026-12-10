<script setup>
import { onMounted, reactive, ref } from 'vue';
import api, { descargarInformePdf, mensajeError } from '../api';
import { hoyYmd } from '../formato';
import CabeceraVista from '../components/CabeceraVista.vue';
import TarjetaSesion from '../components/TarjetaSesion.vue';

const sesiones = ref([]);
const cargando = ref(true);
const error = ref('');

const informe = reactive({ abierto: false, desde: hoyYmd(-30), hasta: hoyYmd(), incluirPeso: true, formato: 'controles', generando: false, error: '' });

onMounted(async () => {
    try {
        const { data } = await api.get('/sesiones');
        sesiones.value = data.sesiones;
    } catch (e) {
        error.value = mensajeError(e);
    } finally {
        cargando.value = false;
    }
});

async function generarInforme() {
    informe.error = '';
    if (!informe.desde || !informe.hasta || informe.hasta < informe.desde) {
        informe.error = 'La fecha final debe ser igual o posterior a la inicial.';
        return;
    }

    informe.generando = true;
    try {
        await descargarInformePdf({ desde: informe.desde, hasta: informe.hasta, incluir_peso: informe.incluirPeso ? 1 : 0, formato: informe.formato });
    } catch (e) {
        informe.error = mensajeError(e);
    } finally {
        informe.generando = false;
    }
}
</script>

<template>
    <main>
        <CabeceraVista titulo="Historial" subtitulo="Controles de glucosa, del más reciente al más antiguo">
            <button
                type="button"
                class="boton-secundario mt-1 min-h-10 px-4 text-sm"
                :aria-expanded="informe.abierto"
                @click="informe.abierto = !informe.abierto"
            >
                PDF
            </button>
        </CabeceraVista>

        <div class="space-y-3 px-4">
            <form v-if="informe.abierto" class="tarjeta space-y-3" novalidate @submit.prevent="generarInforme">
                <h2 class="font-semibold text-tinta">Informe para el veterinario</h2>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="desde" class="etiqueta">Desde</label>
                        <input id="desde" v-model="informe.desde" type="date" class="campo" required>
                    </div>
                    <div>
                        <label for="hasta" class="etiqueta">Hasta</label>
                        <input id="hasta" v-model="informe.hasta" type="date" class="campo" required>
                    </div>
                </div>
                <fieldset class="space-y-1">
                    <legend class="etiqueta">Gráficas de glucosa</legend>
                    <label class="flex min-h-12 items-center gap-3 text-tinta">
                        <input v-model="informe.formato" type="radio" name="formato" value="controles" class="size-5 accent-acento">
                        Una gráfica por control
                    </label>
                    <label class="flex min-h-12 items-center gap-3 text-tinta">
                        <input v-model="informe.formato" type="radio" name="formato" value="comparativa" class="size-5 accent-acento">
                        Comparativa (curvas superpuestas)
                    </label>
                </fieldset>
                <label class="flex min-h-12 items-center gap-3 text-tinta">
                    <input v-model="informe.incluirPeso" type="checkbox" class="size-5 accent-acento">
                    Incluir evolución del peso
                </label>
                <p v-if="informe.error" class="error-campo" role="alert">{{ informe.error }}</p>
                <button type="submit" class="boton w-full" :disabled="informe.generando">
                    {{ informe.generando ? 'Generando…' : 'Descargar PDF' }}
                </button>
            </form>

            <p v-if="cargando" class="py-6 text-center text-tinta-suave">Cargando…</p>
            <p v-else-if="error" class="error-campo" role="alert">{{ error }}</p>
            <div v-else-if="!sesiones.length" class="tarjeta text-center">
                <p class="text-tinta-suave">Todavía no hay controles registrados.</p>
                <RouterLink :to="{ name: 'sesion-nueva' }" class="boton mt-3 w-full">Nuevo control</RouterLink>
            </div>
            <template v-else>
                <TarjetaSesion v-for="sesion in sesiones" :key="sesion.id" :sesion="sesion" />
            </template>
        </div>
    </main>
</template>
