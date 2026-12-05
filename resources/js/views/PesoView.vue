<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { confirmar } from '../confirmar';
import api, { erroresValidacion, mensajeError } from '../api';
import { formatoFecha, formatoNumero, hoyYmd, msDesdeYmd, normalizarDecimal } from '../formato';
import CabeceraVista from '../components/CabeceraVista.vue';
import GraficaLineas from '../components/GraficaLineas.vue';

const registros = ref([]); // ascendente por fecha (como lo devuelve la API)
const cargando = ref(true);
const error = ref('');

const vacio = () => ({ id: null, fecha: hoyYmd(), peso_kg: '', observaciones: '' });
const formulario = reactive(vacio());
const errores = ref({});
const guardando = ref(false);

async function cargar() {
    try {
        const { data } = await api.get('/pesos');
        registros.value = data.registros;
    } catch (e) {
        error.value = mensajeError(e);
    } finally {
        cargando.value = false;
    }
}

onMounted(cargar);

function editar(registro) {
    Object.assign(formulario, {
        id: registro.id,
        fecha: registro.fecha,
        peso_kg: String(registro.peso_kg),
        observaciones: registro.observaciones ?? '',
    });
    errores.value = {};
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function cancelar() {
    Object.assign(formulario, vacio());
    errores.value = {};
}

async function guardar() {
    errores.value = {};
    error.value = '';
    const peso = normalizarDecimal(formulario.peso_kg);
    if (!peso) {
        errores.value = { peso_kg: 'Indica el peso en kg (por ejemplo 4,35).' };
        return;
    }

    const datos = { fecha: formulario.fecha, peso_kg: peso, observaciones: formulario.observaciones.trim() || null };

    guardando.value = true;
    try {
        if (formulario.id) {
            await api.put(`/pesos/${formulario.id}`, datos);
        } else {
            await api.post('/pesos', datos);
        }
        cancelar();
        await cargar();
    } catch (e) {
        errores.value = erroresValidacion(e);
        error.value = mensajeError(e);
    } finally {
        guardando.value = false;
    }
}

async function eliminar(registro) {
    const confirmado = await confirmar({
        titulo: '¿Eliminar este peso?',
        mensaje: `Registro del ${formatoFecha(registro.fecha)}. No se puede deshacer.`,
    });
    if (!confirmado) return;

    try {
        await api.delete(`/pesos/${registro.id}`);
        if (formulario.id === registro.id) cancelar();
        await cargar();
    } catch (e) {
        error.value = mensajeError(e);
    }
}

const series = computed(() => [{
    id: 'peso',
    nombre: 'Peso',
    color: '#257de0',
    puntos: registros.value.map((r) => ({ x: msDesdeYmd(r.fecha), y: r.peso_kg, detalle: formatoFecha(r.fecha) })),
}]);

/** La evolución empieza en el peso inicial: no se admiten registros anteriores. */
const fechaInicial = computed(() => registros.value.find((r) => r.es_inicial)?.fecha ?? null);

const recientesPrimero = computed(() => [...registros.value].reverse());
</script>

<template>
    <main>
        <CabeceraVista titulo="Peso" :atras="{ name: 'inicio' }" />

        <div class="space-y-4 px-4">
            <form class="tarjeta space-y-3" novalidate @submit.prevent="guardar">
                <h2 class="font-semibold text-tinta">{{ formulario.id ? 'Corregir registro' : 'Nuevo registro' }}</h2>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="fecha" class="etiqueta">Fecha</label>
                        <input id="fecha" v-model="formulario.fecha" type="date" :min="fechaInicial" :max="hoyYmd()" class="campo" required>
                    </div>
                    <div>
                        <label for="peso" class="etiqueta">Peso (kg)</label>
                        <input id="peso" v-model="formulario.peso_kg" type="text" inputmode="decimal" autocomplete="off" class="campo text-lg tabular-nums" required>
                    </div>
                </div>
                <p v-if="errores.peso_kg || errores.fecha" class="error-campo">{{ errores.peso_kg || errores.fecha }}</p>
                <div>
                    <label for="obs" class="etiqueta">Observaciones (opcional)</label>
                    <input id="obs" v-model="formulario.observaciones" type="text" maxlength="1000" class="campo">
                </div>
                <p v-if="error" class="error-campo" role="alert">{{ error }}</p>
                <div class="flex gap-2">
                    <button type="submit" class="boton flex-1" :disabled="guardando">{{ guardando ? 'Guardando…' : 'Guardar' }}</button>
                    <button v-if="formulario.id" type="button" class="boton-secundario" @click="cancelar">Cancelar</button>
                </div>
            </form>

            <p v-if="cargando" class="py-6 text-center text-tinta-suave">Cargando…</p>

            <template v-else-if="registros.length">
                <section class="tarjeta">
                    <h2 class="mb-3 font-semibold text-tinta">Evolución</h2>
                    <GraficaLineas
                        :series="series"
                        :formato-x="(ms) => new Date(ms).toLocaleDateString('es-ES', { day: 'numeric', month: 'short' })"
                        unidad="kg"
                        :y-desde-cero="false"
                        :mostrar-valores="registros.length <= 8"
                        descripcion="Evolución del peso en kilogramos"
                    />
                </section>

                <ul class="space-y-2">
                    <li v-for="r in recientesPrimero" :key="r.id" class="tarjeta flex items-center gap-3 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-tinta tabular-nums">{{ formatoNumero(r.peso_kg) }} kg</p>
                            <p class="text-sm text-tinta-suave first-letter:uppercase">{{ formatoFecha(r.fecha) }}</p>
                            <p v-if="r.observaciones" class="truncate text-sm text-tinta-suave">{{ r.observaciones }}</p>
                        </div>
                        <RouterLink v-if="r.es_inicial" :to="{ name: 'ficha' }" class="shrink-0 text-right text-sm">
                            <span class="block rounded-lg bg-acento-claro px-2 py-1 font-medium text-acento-oscuro">Peso inicial</span>
                            <span class="mt-1 block text-tinta-suave">Se cambia en la ficha</span>
                        </RouterLink>
                        <template v-else>
                            <button type="button" class="boton-secundario min-h-10 px-3 text-sm" @click="editar(r)">Editar</button>
                            <button type="button" class="boton-peligro min-h-10 px-3 text-sm" @click="eliminar(r)">Borrar</button>
                        </template>
                    </li>
                </ul>
            </template>

            <p v-else class="tarjeta text-tinta-suave">Todavía no hay registros de peso.</p>
        </div>
    </main>
</template>
