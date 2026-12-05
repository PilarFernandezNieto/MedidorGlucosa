<script setup>
import { computed, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import api, { erroresValidacion, mensajeError } from '../api';
import { cerrarSesion, estado } from '../estado';
import { UNIDADES_GLUCOSA, hoyYmd, normalizarDecimal } from '../formato';
import CabeceraVista from '../components/CabeceraVista.vue';

const router = useRouter();
const esNueva = computed(() => !estado.gato);

const formulario = reactive({
    nombre: estado.gato?.nombre ?? '',
    fecha_nacimiento: estado.gato?.fecha_nacimiento ?? '',
    peso_inicial: estado.gato ? String(estado.gato.peso_inicial) : '',
    fecha_peso_inicial: estado.gato?.registro_peso_inicial?.fecha ?? hoyYmd(),
    insulina_actual: estado.gato?.insulina_actual ?? '',
    dosis_actual: estado.gato ? String(estado.gato.dosis_actual) : '',
    unidad_glucosa: estado.gato?.unidad_glucosa ?? 'mg/dL',
});

const errores = ref({});
const error = ref('');
const guardando = ref(false);

async function guardar() {
    errores.value = {};
    error.value = '';

    const peso = normalizarDecimal(formulario.peso_inicial);
    const dosis = normalizarDecimal(formulario.dosis_actual);
    if (!peso) errores.value.peso_inicial = 'Indica el peso en kg (por ejemplo 4,5).';
    if (!dosis) errores.value.dosis_actual = 'Indica la dosis pautada (por ejemplo 2 o 1,5).';
    if (!formulario.nombre.trim()) errores.value.nombre = 'Indica el nombre.';
    if (!formulario.insulina_actual.trim()) errores.value.insulina_actual = 'Indica la insulina.';
    if (Object.keys(errores.value).length) return;

    const datos = {
        ...formulario,
        fecha_nacimiento: formulario.fecha_nacimiento || null,
        peso_inicial: peso,
        dosis_actual: dosis,
    };

    guardando.value = true;
    try {
        const { data } = esNueva.value ? await api.post('/gato', datos) : await api.put('/gato', datos);
        estado.gato = data.gato;
        router.push({ name: 'inicio' });
    } catch (e) {
        errores.value = erroresValidacion(e);
        error.value = mensajeError(e);
    } finally {
        guardando.value = false;
    }
}

async function salir() {
    await cerrarSesion();
    router.replace({ name: 'login' });
}
</script>

<template>
    <main>
        <CabeceraVista
            :titulo="esNueva ? 'Ficha del gato' : `Ficha de ${estado.gato.nombre}`"
            :subtitulo="esNueva ? 'Configura los datos antes del primer control' : ''"
            :atras="esNueva ? null : { name: 'inicio' }"
        />

        <form class="space-y-4 px-4" novalidate @submit.prevent="guardar">
            <section class="tarjeta space-y-4">
                <div>
                    <label for="nombre" class="etiqueta">Nombre</label>
                    <input id="nombre" v-model="formulario.nombre" type="text" maxlength="100" class="campo" required>
                    <p v-if="errores.nombre" class="error-campo">{{ errores.nombre }}</p>
                </div>
                <div>
                    <label for="nacimiento" class="etiqueta">Fecha de nacimiento (opcional)</label>
                    <input id="nacimiento" v-model="formulario.fecha_nacimiento" type="date" :max="hoyYmd()" class="campo">
                    <p v-if="errores.fecha_nacimiento" class="error-campo">{{ errores.fecha_nacimiento }}</p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="peso" class="etiqueta">Peso inicial (kg)</label>
                        <input id="peso" v-model="formulario.peso_inicial" type="text" inputmode="decimal" class="campo" required>
                    </div>
                    <div>
                        <label for="fecha-peso" class="etiqueta">Fecha del peso</label>
                        <input id="fecha-peso" v-model="formulario.fecha_peso_inicial" type="date" :max="hoyYmd()" class="campo">
                    </div>
                </div>
                <p v-if="errores.peso_inicial || errores.fecha_peso_inicial" class="error-campo">
                    {{ errores.peso_inicial || errores.fecha_peso_inicial }}
                </p>
                <p class="text-sm text-tinta-suave">Es el primer punto de la evolución del peso.</p>
            </section>

            <section class="tarjeta space-y-4">
                <div>
                    <h2 class="font-semibold text-tinta">Pauta actual</h2>
                    <p class="text-sm text-tinta-suave">
                        La indicada por el veterinario. Se usará en los próximos controles;
                        los controles ya registrados conservan la insulina y dosis con las que se hicieron.
                    </p>
                </div>
                <div>
                    <label for="insulina" class="etiqueta">Insulina</label>
                    <input id="insulina" v-model="formulario.insulina_actual" type="text" maxlength="100" class="campo" required>
                    <p v-if="errores.insulina_actual" class="error-campo">{{ errores.insulina_actual }}</p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="dosis" class="etiqueta">Dosis (UI)</label>
                        <input id="dosis" v-model="formulario.dosis_actual" type="text" inputmode="decimal" class="campo" required>
                    </div>
                    <div>
                        <label for="unidad" class="etiqueta">Unidad del glucómetro</label>
                        <select id="unidad" v-model="formulario.unidad_glucosa" class="campo">
                            <option v-for="u in UNIDADES_GLUCOSA" :key="u" :value="u">{{ u }}</option>
                        </select>
                    </div>
                </div>
                <p v-if="errores.dosis_actual" class="error-campo">{{ errores.dosis_actual }}</p>
            </section>

            <p v-if="error" class="error-campo" role="alert">{{ error }}</p>

            <button type="submit" class="boton w-full" :disabled="guardando">
                {{ guardando ? 'Guardando…' : 'Guardar ficha' }}
            </button>
        </form>

        <div class="mt-8 px-4 pb-6">
            <button type="button" class="boton-secundario w-full" @click="salir">Cerrar sesión</button>
        </div>
    </main>
</template>
