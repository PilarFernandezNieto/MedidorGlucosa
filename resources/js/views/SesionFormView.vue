<script setup>
/**
 * Alta de un control (con la 1.ª medición y la insulina opcionales) y edición de sus datos.
 * La insulina y la dosis se rellenan con la pauta actual de la ficha y se guardan en el control.
 */
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import api, { erroresValidacion, mensajeError } from '../api';
import { estado } from '../estado';
import { UNIDADES_GLUCOSA, aInputFechaHora, desdeInputFechaHora, formatoNumero, hoyYmd, normalizarDecimal } from '../formato';
import CabeceraVista from '../components/CabeceraVista.vue';

const props = defineProps({
    id: { type: String, default: null },
});

const router = useRouter();
const esEdicion = computed(() => Boolean(props.id));

const formulario = reactive({
    fecha_sesion: hoyYmd(),
    nombre_insulina: estado.gato.insulina_actual,
    dosis_insulina: String(estado.gato.dosis_actual),
    unidad_glucosa: estado.gato.unidad_glucosa,
    fecha_hora_insulina: '',
    fecha_hora_segunda_insulina: '',
    observaciones: '',
    valor_inicial: '',
    hora_inicial: aInputFechaHora(),
});

const cargando = ref(esEdicion.value);
const guardando = ref(false);
const errores = ref({});
const error = ref('');
// La insulina y la dosis vienen de la pauta (ficha o sesión guardada); solo se editan si se pide.
const cambiandoPauta = ref(false);

onMounted(async () => {
    if (!esEdicion.value) return;

    try {
        const { data } = await api.get(`/sesiones/${props.id}`);
        Object.assign(formulario, {
            fecha_sesion: data.sesion.fecha_sesion,
            nombre_insulina: data.sesion.nombre_insulina,
            dosis_insulina: String(data.sesion.dosis_insulina),
            unidad_glucosa: data.sesion.unidad_glucosa,
            fecha_hora_insulina: data.sesion.fecha_hora_insulina ? aInputFechaHora(data.sesion.fecha_hora_insulina) : '',
            fecha_hora_segunda_insulina: data.sesion.fecha_hora_segunda_insulina ? aInputFechaHora(data.sesion.fecha_hora_segunda_insulina) : '',
            observaciones: data.sesion.observaciones ?? '',
        });
    } catch (e) {
        error.value = mensajeError(e);
    } finally {
        cargando.value = false;
    }
});

function validar() {
    const e = {};
    if (!formulario.fecha_sesion) e.fecha_sesion = 'Indica la fecha del control.';
    if (!formulario.nombre_insulina.trim()) e.nombre_insulina = 'Indica la insulina.';
    if (!normalizarDecimal(formulario.dosis_insulina)) e.dosis_insulina = 'Indica la dosis administrada (por ejemplo 2 o 1,5).';
    if (!esEdicion.value && formulario.valor_inicial.trim() && !normalizarDecimal(formulario.valor_inicial)) {
        e['medicion_inicial.valor'] = 'Escribe el valor tal como aparece en el glucómetro (máximo 2 decimales).';
    }
    if (formulario.fecha_hora_segunda_insulina && !formulario.fecha_hora_insulina) {
        e.fecha_hora_segunda_insulina = 'Registra primero la hora de la 1.ª insulina.';
    } else if (formulario.fecha_hora_segunda_insulina && formulario.fecha_hora_segunda_insulina <= formulario.fecha_hora_insulina) {
        e.fecha_hora_segunda_insulina = 'La 2.ª insulina debe ser posterior a la 1.ª.';
    }
    errores.value = e;
    if (e.nombre_insulina || e.dosis_insulina) cambiandoPauta.value = true;
    return Object.keys(e).length === 0;
}

async function guardar() {
    error.value = '';
    if (!validar()) return;

    const datos = {
        fecha_sesion: formulario.fecha_sesion,
        nombre_insulina: formulario.nombre_insulina.trim(),
        dosis_insulina: normalizarDecimal(formulario.dosis_insulina),
        unidad_glucosa: formulario.unidad_glucosa,
        fecha_hora_insulina: desdeInputFechaHora(formulario.fecha_hora_insulina),
        fecha_hora_segunda_insulina: desdeInputFechaHora(formulario.fecha_hora_segunda_insulina),
        observaciones: formulario.observaciones.trim() || null,
    };

    if (!esEdicion.value && formulario.valor_inicial.trim()) {
        datos.medicion_inicial = {
            valor: normalizarDecimal(formulario.valor_inicial),
            fecha_hora_medicion: desdeInputFechaHora(formulario.hora_inicial),
        };
    }

    guardando.value = true;
    try {
        const { data } = esEdicion.value
            ? await api.put(`/sesiones/${props.id}`, datos)
            : await api.post('/sesiones', datos);
        router.replace({ name: 'sesion', params: { id: data.sesion.id } });
    } catch (e) {
        errores.value = erroresValidacion(e);
        error.value = mensajeError(e);
        if (errores.value.nombre_insulina || errores.value.dosis_insulina) cambiandoPauta.value = true;
    } finally {
        guardando.value = false;
    }
}
</script>

<template>
    <main>
        <CabeceraVista
            :titulo="esEdicion ? 'Editar control' : 'Nuevo control'"
            :atras="esEdicion ? { name: 'sesion', params: { id } } : { name: 'inicio' }"
        />

        <p v-if="cargando" class="px-4 py-6 text-center text-tinta-suave">Cargando…</p>

        <form v-else class="space-y-4 px-4" novalidate @submit.prevent="guardar">
            <section class="tarjeta space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="fecha" class="etiqueta">Fecha</label>
                        <input id="fecha" v-model="formulario.fecha_sesion" type="date" class="campo" required>
                    </div>
                    <div>
                        <label for="unidad" class="etiqueta">Unidad</label>
                        <select id="unidad" v-model="formulario.unidad_glucosa" class="campo">
                            <option v-for="u in UNIDADES_GLUCOSA" :key="u" :value="u">{{ u }}</option>
                        </select>
                    </div>
                </div>
                <p v-if="errores.fecha_sesion" class="error-campo">{{ errores.fecha_sesion }}</p>
            </section>

            <section v-if="!esEdicion" class="tarjeta space-y-3">
                <div>
                    <h2 class="font-semibold text-tinta">1.ª medición</h2>
                    <p class="text-sm text-tinta-suave">Antes de la insulina. Puedes dejarla para después.</p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="valor-inicial" class="etiqueta">Valor ({{ formulario.unidad_glucosa }})</label>
                        <input id="valor-inicial" v-model="formulario.valor_inicial" type="text" inputmode="decimal" autocomplete="off" class="campo text-lg tabular-nums">
                    </div>
                    <div>
                        <label for="hora-inicial" class="etiqueta">Hora real</label>
                        <input id="hora-inicial" v-model="formulario.hora_inicial" type="datetime-local" class="campo">
                    </div>
                </div>
                <p v-if="errores['medicion_inicial.valor']" class="error-campo">{{ errores['medicion_inicial.valor'] }}</p>
            </section>

            <section class="tarjeta space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold text-tinta">Insulina</h2>
                        <p v-if="!cambiandoPauta" class="mt-1 text-lg font-semibold text-tinta">
                            {{ formulario.nombre_insulina }} · {{ formatoNumero(normalizarDecimal(formulario.dosis_insulina) ?? 0) }} UI
                        </p>
                        <p v-if="!cambiandoPauta" class="text-sm text-tinta-suave">
                            {{ esEdicion ? 'Pauta guardada en este control' : 'Pauta actual de la ficha' }} · igual en las dos puestas
                        </p>
                    </div>
                    <button
                        v-if="!cambiandoPauta"
                        type="button"
                        class="boton-secundario min-h-10 shrink-0 px-3 text-sm"
                        @click="cambiandoPauta = true"
                    >
                        Cambiar
                    </button>
                </div>

                <template v-if="cambiandoPauta">
                    <p class="text-sm text-tinta-suave">
                        Solo para este control. Si el veterinario ha cambiado la pauta, actualízala en la ficha.
                    </p>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="insulina" class="etiqueta">Nombre</label>
                            <input id="insulina" v-model="formulario.nombre_insulina" type="text" maxlength="100" class="campo" required>
                        </div>
                        <div>
                            <label for="dosis" class="etiqueta">Dosis (UI)</label>
                            <input id="dosis" v-model="formulario.dosis_insulina" type="text" inputmode="decimal" class="campo" required>
                        </div>
                    </div>
                    <p v-if="errores.nombre_insulina || errores.dosis_insulina" class="error-campo">
                        {{ errores.nombre_insulina || errores.dosis_insulina }}
                    </p>
                </template>

                <div>
                    <label for="hora-insulina" class="etiqueta">Hora real de la 1.ª insulina</label>
                    <div class="flex gap-2">
                        <input id="hora-insulina" v-model="formulario.fecha_hora_insulina" type="datetime-local" class="campo">
                        <button type="button" class="boton-secundario shrink-0 px-4" @click="formulario.fecha_hora_insulina = aInputFechaHora()">
                            Ahora
                        </button>
                    </div>
                    <p v-if="!esEdicion" class="mt-1 text-sm text-tinta-suave">Si aún no la has puesto, déjalo vacío y regístralo después.</p>
                    <p v-if="errores.fecha_hora_insulina" class="error-campo">{{ errores.fecha_hora_insulina }}</p>
                </div>

                <div v-if="esEdicion">
                    <label for="hora-segunda-insulina" class="etiqueta">Hora real de la 2.ª insulina</label>
                    <div class="flex gap-2">
                        <input id="hora-segunda-insulina" v-model="formulario.fecha_hora_segunda_insulina" type="datetime-local" class="campo">
                        <button type="button" class="boton-secundario shrink-0 px-4" @click="formulario.fecha_hora_segunda_insulina = aInputFechaHora()">
                            Ahora
                        </button>
                    </div>
                    <p v-if="errores.fecha_hora_segunda_insulina" class="error-campo">{{ errores.fecha_hora_segunda_insulina }}</p>
                </div>
            </section>

            <section class="tarjeta">
                <label for="observaciones" class="etiqueta">Observaciones (opcional)</label>
                <textarea
                    id="observaciones"
                    v-model="formulario.observaciones"
                    rows="3"
                    maxlength="2000"
                    class="campo"
                    placeholder="Ha comido menos, vómitos, actividad, incidencias…"
                />
            </section>

            <p v-if="error" class="error-campo" role="alert">{{ error }}</p>

            <button type="submit" class="boton w-full" :disabled="guardando">
                {{ guardando ? 'Guardando…' : esEdicion ? 'Guardar cambios' : 'Guardar control' }}
            </button>
        </form>
    </main>
</template>
