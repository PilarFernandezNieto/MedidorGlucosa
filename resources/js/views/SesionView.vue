<script setup>
/**
 * Detalle de un control: las dos puestas de insulina, las tres mediciones (guardado progresivo),
 * su gráfica con horas reales, observaciones, informe PDF y borrado.
 */
import { computed, onMounted, ref } from "vue";
import { useRouter } from "vue-router";
import { confirmar } from '../confirmar';
import api, {
    descargarInformePdf,
    erroresValidacion,
    mensajeError,
} from "../api";
import {
    aInputFechaHora,
    desdeInputFechaHora,
    formatoFecha,
    formatoFechaHora,
    formatoGlucosa,
    formatoHora,
    formatoNumero,
    MEDICIONES,
} from "../formato";
import CabeceraVista from "../components/CabeceraVista.vue";
import FormMedicion from "../components/FormMedicion.vue";
import GraficaLineas from "../components/GraficaLineas.vue";

const props = defineProps({
    id: { type: String, required: true },
});

const router = useRouter();
const HORA_MS = 3_600_000;
const COLOR_SERIE = "#257de0";

const sesion = ref(null);
const cargando = ref(true);
const error = ref("");
const guardandoOrden = ref(null);
const erroresMedicion = ref({});
const horaInsulina = ref(aInputFechaHora());
const horaSegundaInsulina = ref(aInputFechaHora());
const guardandoInsulina = ref(false);
const generandoPdf = ref(false);

onMounted(async () => {
    try {
        const { data } = await api.get(`/sesiones/${props.id}`);
        sesion.value = data.sesion;
    } catch (e) {
        error.value =
            e.response?.status === 404
                ? "Este control no existe."
                : mensajeError(e);
    } finally {
        cargando.value = false;
    }
});

const medicionPorOrden = (orden) =>
    sesion.value.mediciones.find((m) => m.orden === orden) ?? null;
/**
 * Las horas deben crecer con el orden (1.ª < 2.ª < 3.ª). No se bloquea el guardado, porque
 * corregir varias horas mal una a una sería imposible; se avisa mientras sigan desordenadas.
 */
const horasDesordenadas = computed(() => {
    const horas = [...(sesion.value?.mediciones ?? [])]
        .sort((a, b) => a.orden - b.orden)
        .map((m) => new Date(m.fecha_hora_medicion).getTime());
    return horas.some((h, i) => i > 0 && h <= horas[i - 1]);
});

const previstas = computed(() => ({
    1: null,
    2: sesion.value?.hora_prevista_segunda ?? null,
    3: sesion.value?.hora_prevista_tercera ?? null,
}));

async function guardarMedicion(orden, datos) {
    guardandoOrden.value = orden;
    erroresMedicion.value = {};
    error.value = "";

    try {
        const { data } = await api.put(
            `/sesiones/${props.id}/mediciones/${orden}`,
            datos,
        );
        sesion.value = data.sesion;
    } catch (e) {
        erroresMedicion.value = { [orden]: erroresValidacion(e) };
        error.value = mensajeError(e);
    } finally {
        guardandoOrden.value = null;
    }
}

async function eliminarMedicion(orden) {
    guardandoOrden.value = orden;
    error.value = "";

    try {
        const { data } = await api.delete(
            `/sesiones/${props.id}/mediciones/${orden}`,
        );
        sesion.value = data.sesion;
    } catch (e) {
        error.value = mensajeError(e);
    } finally {
        guardandoOrden.value = null;
    }
}

/**
 * Registra la hora de una puesta de insulina sin salir del control.
 * campo: 'fecha_hora_insulina' o 'fecha_hora_segunda_insulina'. El PUT necesita la sesión completa.
 */
async function registrarInsulina(campo, valorInput) {
    if (!valorInput) return;

    guardandoInsulina.value = true;
    error.value = "";
    const s = sesion.value;

    try {
        const { data } = await api.put(`/sesiones/${props.id}`, {
            fecha_sesion: s.fecha_sesion,
            nombre_insulina: s.nombre_insulina,
            dosis_insulina: s.dosis_insulina,
            unidad_glucosa: s.unidad_glucosa,
            observaciones: s.observaciones,
            fecha_hora_insulina: s.fecha_hora_insulina,
            fecha_hora_segunda_insulina: s.fecha_hora_segunda_insulina,
            [campo]: desdeInputFechaHora(valorInput),
        });
        sesion.value = data.sesion;
    } catch (e) {
        error.value = mensajeError(e);
    } finally {
        guardandoInsulina.value = false;
    }
}

async function descargarPdf() {
    generandoPdf.value = true;
    error.value = "";

    try {
        await descargarInformePdf({ sesion_id: sesion.value.id });
    } catch (e) {
        error.value = mensajeError(e);
    } finally {
        generandoPdf.value = false;
    }
}

async function eliminarSesion() {
    const confirmado = await confirmar({
        titulo: '¿Eliminar este control?',
        mensaje: 'Se borrarán también sus mediciones. No se puede deshacer.',
    });
    if (!confirmado) return;

    try {
        await api.delete(`/sesiones/${props.id}`);
        router.replace({ name: "historial" });
    } catch (e) {
        error.value = mensajeError(e);
    }
}

/* ---- Gráfica: eje X en horas reales (ms) ---- */

const seriesGrafica = computed(() => {
    if (!sesion.value?.mediciones.length) return [];

    return [
        {
            id: "sesion",
            nombre: "Glucosa",
            color: COLOR_SERIE,
            puntos: sesion.value.mediciones.map((m) => ({
                x: new Date(m.fecha_hora_medicion).getTime(),
                y: Number(m.valor),
                etiqueta: formatoGlucosa(m.valor),
                detalle: `${MEDICIONES[m.orden].titulo} · ${formatoHora(m.fecha_hora_medicion)}`,
            })),
        },
    ];
});

const marcasInsulina = computed(() =>
    [
        { iso: sesion.value?.fecha_hora_insulina, texto: "Insulina" },
        {
            iso: sesion.value?.fecha_hora_segunda_insulina,
            texto: "2.ª insulina",
        },
    ]
        .filter((m) => m.iso)
        .map((m) => ({ x: new Date(m.iso).getTime(), texto: m.texto })),
);

/** Marcas en horas en punto que cubren las mediciones y la insulina (máx. ~5). */
const ticksHoras = computed(() => {
    const tiempos = [
        ...seriesGrafica.value.flatMap((s) => s.puntos.map((p) => p.x)),
        ...marcasInsulina.value.map((m) => m.x),
    ];
    if (!tiempos.length) return [];

    const inicio = Math.floor(Math.min(...tiempos) / HORA_MS) * HORA_MS;
    const fin = Math.max(
        Math.ceil(Math.max(...tiempos) / HORA_MS) * HORA_MS,
        inicio + HORA_MS,
    );
    const horas = (fin - inicio) / HORA_MS;
    const paso = [1, 2, 3, 4, 6].find((p) => horas / p <= 4) ?? 6;

    const ticks = [];
    for (let t = inicio; t <= fin; t += paso * HORA_MS) ticks.push(t);
    return ticks;
});

const descripcionGrafica = computed(() => {
    if (!sesion.value) return "";
    const valores = sesion.value.mediciones
        .map(
            (m) =>
                `${MEDICIONES[m.orden].titulo}: ${formatoGlucosa(m.valor)} ${sesion.value.unidad_glucosa} a las ${formatoHora(m.fecha_hora_medicion)}`,
        )
        .join("; ");
    return `Curva de glucosa del ${formatoFecha(sesion.value.fecha_sesion)}. ${valores}`;
});
</script>

<template>
    <main>
        <CabeceraVista
            :titulo="
                sesion
                    ? formatoFecha(sesion.fecha_sesion, {
                          day: 'numeric',
                          month: 'long',
                          year: 'numeric',
                      })
                    : 'Control'
            "
            subtitulo="Control de glucosa"
            :atras="{ name: 'historial' }"
        >
            <RouterLink
                v-if="sesion"
                :to="{ name: 'sesion-editar', params: { id } }"
                class="boton-secundario mt-1 min-h-10 px-4 text-sm"
            >
                Editar
            </RouterLink>
        </CabeceraVista>

        <p v-if="cargando" class="px-4 py-6 text-center text-tinta-suave">
            Cargando…
        </p>
        <p v-else-if="!sesion" class="mx-4 error-campo" role="alert">
            {{ error }}
        </p>

        <div v-else class="space-y-4 px-4">
            <section class="tarjeta">
                <dl class="grid grid-cols-2 gap-3">
                    <div>
                        <dt class="text-sm text-tinta-suave">Insulina</dt>
                        <dd class="font-semibold text-tinta">
                            {{ sesion.nombre_insulina }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-tinta-suave">Dosis</dt>
                        <dd class="font-semibold text-tinta">
                            {{ formatoNumero(sesion.dosis_insulina) }} UI
                        </dd>
                    </div>
                    <div
                        v-if="sesion.fecha_hora_insulina"
                        class="p-4 bg-borde/50 rounded-md"
                    >
                        <dt class="text-sm text-tinta-suave">1.ª insulina</dt>
                        <dd class="font-semibold text-tinta">
                            {{ formatoFechaHora(sesion.fecha_hora_insulina) }}
                        </dd>
                    </div>
                    <div
                        v-if="sesion.fecha_hora_segunda_insulina"
                        class="p-4 bg-borde/50 rounded-md"
                    >
                        <dt class="text-sm text-tinta-suave">2.ª insulina</dt>
                        <dd class="font-semibold text-tinta">
                            {{
                                formatoFechaHora(
                                    sesion.fecha_hora_segunda_insulina,
                                )
                            }}
                        </dd>
                    </div>
                </dl>

                <form
                    v-if="!sesion.fecha_hora_insulina"
                    class="mt-4 border-t border-borde pt-4"
                    @submit.prevent="
                        registrarInsulina('fecha_hora_insulina', horaInsulina)
                    "
                >
                    <label for="hora-insulina" class="etiqueta"
                        >Hora real de la 1.ª insulina</label
                    >
                    <div class="flex gap-2">
                        <input
                            id="hora-insulina"
                            v-model="horaInsulina"
                            type="datetime-local"
                            class="campo"
                            required
                        />
                        <button
                            type="submit"
                            class="boton shrink-0 px-4"
                            :disabled="guardandoInsulina"
                        >
                            {{ guardandoInsulina ? "…" : "Guardar" }}
                        </button>
                    </div>
                    <p class="mt-1 text-sm text-tinta-suave">
                        Con esta hora se calculan las horas previstas de la 2.ª
                        y 3.ª medición.
                    </p>
                </form>

                <form
                    v-else-if="!sesion.fecha_hora_segunda_insulina"
                    class="mt-4 border-t border-borde pt-4"
                    @submit.prevent="
                        registrarInsulina(
                            'fecha_hora_segunda_insulina',
                            horaSegundaInsulina,
                        )
                    "
                >
                    <label for="hora-segunda-insulina" class="etiqueta"
                        >Hora real de la 2.ª insulina</label
                    >
                    <div class="flex gap-2">
                        <input
                            id="hora-segunda-insulina"
                            v-model="horaSegundaInsulina"
                            type="datetime-local"
                            class="campo"
                            required
                        />
                        <button
                            type="submit"
                            class="boton shrink-0 px-4"
                            :disabled="guardandoInsulina"
                        >
                            {{ guardandoInsulina ? "…" : "Guardar" }}
                        </button>
                    </div>
                    <p class="mt-1 text-sm text-tinta-suave">
                        Misma insulina y dosis que la 1.ª puesta.
                    </p>
                </form>
            </section>

            <p v-if="error" class="error-campo" role="alert">{{ error }}</p>

            <p
                v-if="horasDesordenadas"
                class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-900"
                role="status"
            >
                Las horas de las mediciones no están en orden cronológico (1.ª, 2.ª y 3.ª). Revisa el día de cada una:
                la gráfica las dibuja según su hora real.
            </p>

            <FormMedicion
                v-for="orden in [1, 2, 3]"
                :key="orden"
                :orden="orden"
                :medicion="medicionPorOrden(orden)"
                :prevista="previstas[orden]"
                :unidad="sesion.unidad_glucosa"
                :guardando="guardandoOrden === orden"
                :errores="erroresMedicion[orden]"
                @guardar="(datos) => guardarMedicion(orden, datos)"
                @eliminar="eliminarMedicion(orden)"
            />

            <section v-if="seriesGrafica.length" class="tarjeta">
                <h2 class="mb-3 font-semibold text-tinta">Gráfica</h2>
                <GraficaLineas
                    :series="seriesGrafica"
                    :formato-x="(ms) => formatoHora(ms)"
                    :ticks-x="ticksHoras"
                    :marcas-x="marcasInsulina"
                    :unidad="sesion.unidad_glucosa"
                    :descripcion="descripcionGrafica"
                    mostrar-valores
                />
                <p class="mt-2 text-xs text-tinta-suave">
                    Puntos en la hora real de cada medición. Los segmentos solo
                    unen los puntos medidos.
                </p>
            </section>

            <section v-if="sesion.observaciones" class="tarjeta">
                <h2 class="text-sm font-medium text-tinta-suave">
                    Observaciones
                </h2>
                <p class="mt-1 whitespace-pre-line text-tinta">
                    {{ sesion.observaciones }}
                </p>
            </section>

            <button
                type="button"
                class="boton-secundario w-full"
                :disabled="generandoPdf"
                @click="descargarPdf"
            >
                {{
                    generandoPdf
                        ? "Generando informe…"
                        : "Descargar informe PDF"
                }}
            </button>
            <button
                type="button"
                class="boton-peligro w-full"
                @click="eliminarSesion"
            >
                Eliminar control
            </button>
        </div>
    </main>
</template>
