<script setup>
/**
 * Comparación de curvas de varios días en una misma gráfica.
 * Eje X: horas transcurridas desde la insulina (reales), para alinear los tres momentos.
 * Solo se pueden comparar controles con hora de insulina y la misma unidad.
 */
import { computed, onMounted, ref } from 'vue';
import api, { mensajeError } from '../api';
import { MEDICIONES, formatoFechaCorta, formatoGlucosa, formatoHora, formatoNumero } from '../formato';
import CabeceraVista from '../components/CabeceraVista.vue';
import GraficaLineas from '../components/GraficaLineas.vue';

const HORA_MS = 3_600_000;
const MAX_SERIES = 5;
const PASO_LISTA = 15;
// Paleta categórica validada (orden fijo; el color se asigna al seleccionar y no cambia).
const COLORES = ['#257de0', '#f47230', '#00b894', '#f2a600', '#ee7fac'];

const sesiones = ref([]);
const cargando = ref(true);
const error = ref('');
const seleccion = ref([]); // [{ id, color }]
const visibles = ref(PASO_LISTA);

const comparables = computed(() => sesiones.value.filter((s) => s.fecha_hora_insulina && s.mediciones.length));

onMounted(async () => {
    try {
        const { data } = await api.get('/sesiones');
        sesiones.value = data.sesiones;
        const primera = comparables.value[0];
        if (primera) {
            comparables.value
                .filter((s) => s.unidad_glucosa === primera.unidad_glucosa)
                .slice(0, 3)
                .forEach((s) => alternar(s));
        }
    } catch (e) {
        error.value = mensajeError(e);
    } finally {
        cargando.value = false;
    }
});

const porId = computed(() => new Map(sesiones.value.map((s) => [s.id, s])));
const seleccionadas = computed(() => seleccion.value.map((sel) => ({ ...sel, sesion: porId.value.get(sel.id) })));
const unidad = computed(() => seleccionadas.value[0]?.sesion.unidad_glucosa ?? null);

const colorDe = (id) => seleccion.value.find((s) => s.id === id)?.color ?? null;

function deshabilitada(sesion) {
    if (colorDe(sesion.id)) return false;
    return seleccion.value.length >= MAX_SERIES || (unidad.value !== null && sesion.unidad_glucosa !== unidad.value);
}

function alternar(sesion) {
    if (colorDe(sesion.id)) {
        seleccion.value = seleccion.value.filter((s) => s.id !== sesion.id);
        return;
    }
    if (deshabilitada(sesion)) return;

    const libre = COLORES.find((c) => !seleccion.value.some((s) => s.color === c));
    seleccion.value = [...seleccion.value, { id: sesion.id, color: libre }];
}

function valorDe(sesion, orden) {
    const medicion = sesion.mediciones.find((m) => m.orden === orden);
    return medicion ? formatoGlucosa(medicion.valor) : '—';
}

const nombreSerie = (s) => `${formatoFechaCorta(s.fecha_sesion)} · ${formatoNumero(s.dosis_insulina)} UI`;

const series = computed(() => seleccionadas.value.map(({ id, color, sesion }) => {
    const insulina = new Date(sesion.fecha_hora_insulina).getTime();
    return {
        id,
        color,
        nombre: nombreSerie(sesion),
        puntos: sesion.mediciones.map((m) => ({
            x: (new Date(m.fecha_hora_medicion).getTime() - insulina) / HORA_MS,
            y: Number(m.valor),
            etiqueta: formatoGlucosa(m.valor),
            detalle: `${MEDICIONES[m.orden].titulo} · ${formatoHora(m.fecha_hora_medicion)}`,
        })),
    };
}));

const ticksX = computed(() => {
    const maximo = Math.max(12, ...series.value.flatMap((s) => s.puntos.map((p) => p.x)));
    const ticks = [];
    // Pequeños retrasos (p. ej. 12,1 h) no añaden otra marca: el punto queda dentro del eje igualmente.
    for (let h = 0; h <= Math.ceil((maximo - 0.5) / 3) * 3; h += 3) ticks.push(h);
    return ticks;
});

const descripcion = computed(() => `Comparación de ${series.value.length} curvas de glucosa en ${unidad.value}, por horas desde la insulina.`);
</script>

<template>
    <main>
        <CabeceraVista titulo="Curvas" subtitulo="Compara controles de distintos días" />

        <p v-if="cargando" class="px-4 py-6 text-center text-tinta-suave">Cargando…</p>
        <p v-else-if="error" class="mx-4 error-campo" role="alert">{{ error }}</p>
        <p v-else-if="!comparables.length" class="tarjeta mx-4 text-tinta-suave">
            Aún no hay controles con hora de insulina y mediciones para comparar.
        </p>

        <div v-else class="space-y-4 px-4">
            <section class="tarjeta">
                <template v-if="series.length">
                    <GraficaLineas
                        :series="series"
                        :formato-x="(h) => `${formatoNumero(h)} h`"
                        :ticks-x="ticksX"
                        :marcas-x="[{ x: 0, texto: 'Insulina' }]"
                        :unidad="unidad"
                        :descripcion="descripcion"
                        :alto="260"
                    />
                    <p class="mt-2 text-xs text-tinta-suave">
                        Eje horizontal: horas reales desde la administración de la insulina. Toca un punto para ver su detalle.
                    </p>
                </template>
                <p v-else class="text-tinta-suave">Selecciona uno o varios controles en la lista.</p>
            </section>

            <section v-if="seleccionadas.length" class="tarjeta">
                <h2 class="mb-2 font-semibold text-tinta">Valores ({{ unidad }})</h2>
                <table class="w-full text-left">
                    <thead>
                        <tr class="text-xs text-tinta-suave">
                            <th class="py-1 font-medium">Control</th>
                            <th v-for="o in [1, 2, 3]" :key="o" class="py-1 text-right font-medium">{{ MEDICIONES[o].corta }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="{ id, color, sesion } in seleccionadas" :key="id" class="border-t border-borde">
                            <td class="py-2">
                                <span class="mr-1.5 inline-block size-2.5 rounded-full align-middle" :style="{ backgroundColor: color }" aria-hidden="true" />
                                <span class="text-sm text-tinta">{{ nombreSerie(sesion) }}</span>
                            </td>
                            <td v-for="o in [1, 2, 3]" :key="o" class="py-2 text-right font-semibold text-tinta tabular-nums">
                                {{ valorDe(sesion, o) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section>
                <h2 class="mb-1 font-semibold text-tinta">Controles</h2>
                <p class="mb-2 text-sm text-tinta-suave">Hasta {{ MAX_SERIES }} a la vez, con la misma unidad de medida.</p>
                <ul class="space-y-2">
                    <li v-for="s in comparables.slice(0, visibles)" :key="s.id">
                        <label
                            class="tarjeta flex min-h-14 cursor-pointer items-center gap-3 py-3 has-[:checked]:border-acento/40 has-[:checked]:bg-acento/5"
                            :class="deshabilitada(s) ? 'opacity-50' : ''"
                        >
                            <input
                                type="checkbox"
                                class="size-5 accent-acento"
                                :checked="Boolean(colorDe(s.id))"
                                :disabled="deshabilitada(s)"
                                @change="alternar(s)"
                            >
                            <span
                                class="inline-block size-3 shrink-0 rounded-full"
                                :style="{ backgroundColor: colorDe(s.id) ?? 'transparent' }"
                                aria-hidden="true"
                            />
                            <span class="flex-1 text-tinta">{{ nombreSerie(s) }}</span>
                            <span class="text-sm text-tinta-suave">{{ s.unidad_glucosa }}</span>
                        </label>
                    </li>
                </ul>
                <button
                    v-if="comparables.length > visibles"
                    type="button"
                    class="boton-secundario mt-3 w-full"
                    @click="visibles += PASO_LISTA"
                >
                    Mostrar más
                </button>
            </section>
        </div>
    </main>
</template>
