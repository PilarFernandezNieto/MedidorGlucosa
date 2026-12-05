<script setup>
/**
 * Gráfica de líneas en SVG, sin librerías.
 * Dibuja solo los puntos reales recibidos unidos por segmentos rectos (sin suavizado
 * ni puntos intermedios). Se usa para la curva de una sesión, la comparación y el peso.
 */
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { formatoNumero } from '../formato';

const props = defineProps({
    /** [{ id, nombre, color, puntos: [{ x: number, y: number, etiqueta?: string, detalle?: string }] }] — etiqueta: texto exacto del valor */
    series: { type: Array, required: true },
    formatoX: { type: Function, required: true },
    /** Valores de x donde poner marcas en el eje. Si no se indican, se reparten 4. */
    ticksX: { type: Array, default: null },
    unidad: { type: String, default: '' },
    yDesdeCero: { type: Boolean, default: true },
    /** Líneas verticales de referencia con texto, p. ej. la hora de la insulina. */
    marcasX: { type: Array, default: () => [] },
    mostrarValores: { type: Boolean, default: false },
    alto: { type: Number, default: 240 },
    descripcion: { type: String, required: true },
});

const MARGEN = { arriba: 28, derecha: 18, abajo: 30, izquierda: 44 };
const HOLGURA_X = 14;

const contenedor = ref(null);
const ancho = ref(340);
const activo = ref(null);
let observador = null;

onMounted(() => {
    observador = new ResizeObserver(([entrada]) => {
        ancho.value = Math.max(260, Math.round(entrada.contentRect.width));
    });
    observador.observe(contenedor.value);
});

onBeforeUnmount(() => observador?.disconnect());

const todosLosPuntos = computed(() => props.series.flatMap((s) => s.puntos));

function pasoRedondo(rango, divisiones) {
    const bruto = rango / divisiones;
    const magnitud = 10 ** Math.floor(Math.log10(bruto));
    const normalizado = bruto / magnitud;
    const factor = [1, 2, 2.5, 5, 10].find((f) => normalizado <= f);
    return factor * magnitud;
}

const escalaY = computed(() => {
    const ys = todosLosPuntos.value.map((p) => p.y);
    let min = props.yDesdeCero ? 0 : Math.min(...ys);
    let max = Math.max(...ys);

    if (max === min) {
        max += 1;
        min = props.yDesdeCero ? 0 : min - 1;
    }

    const paso = pasoRedondo(max - min, 4);
    const inicio = Math.floor(min / paso) * paso;
    let fin = Math.ceil(max / paso) * paso;
    // Aire por encima del punto más alto para que su etiqueta no choque con el borde.
    if (fin - max < paso * 0.3) {
        fin += paso;
    }
    const ticks = [];
    for (let v = inicio; v <= fin + paso / 2; v += paso) {
        ticks.push(Number(v.toFixed(6)));
    }

    return { min: inicio, max: fin, ticks };
});

const escalaX = computed(() => {
    const xs = [...todosLosPuntos.value.map((p) => p.x), ...props.marcasX.map((m) => m.x), ...(props.ticksX ?? [])];
    let min = Math.min(...xs);
    let max = Math.max(...xs);

    if (max === min) {
        min -= 1;
        max += 1;
    }

    const ticks = props.ticksX ?? Array.from({ length: 4 }, (_, i) => min + ((max - min) * i) / 3);
    return { min, max, ticks };
});

const areaAncho = computed(() => ancho.value - MARGEN.izquierda - MARGEN.derecha);
const areaAlto = computed(() => props.alto - MARGEN.arriba - MARGEN.abajo);

function px(x) {
    const { min, max } = escalaX.value;
    return MARGEN.izquierda + HOLGURA_X + ((x - min) / (max - min)) * (areaAncho.value - HOLGURA_X * 2);
}

function py(y) {
    const { min, max } = escalaY.value;
    return MARGEN.arriba + (1 - (y - min) / (max - min)) * areaAlto.value;
}

const seriesDibujadas = computed(() => props.series.map((s) => {
    const puntos = [...s.puntos]
        .sort((a, b) => a.x - b.x)
        .map((p) => ({ ...p, cx: px(p.x), cy: py(p.y), serie: s }));

    return { ...s, puntos, trazo: puntos.map((p) => `${p.cx},${p.cy}`).join(' ') };
}));

function buscarPuntoCercano(evento) {
    const rect = evento.currentTarget.getBoundingClientRect();
    const x = evento.clientX - rect.left;
    const y = evento.clientY - rect.top;
    let mejor = null;
    let mejorDistancia = 36;

    for (const serie of seriesDibujadas.value) {
        for (const punto of serie.puntos) {
            const distancia = Math.hypot(punto.cx - x, punto.cy - y);
            if (distancia < mejorDistancia) {
                mejor = punto;
                mejorDistancia = distancia;
            }
        }
    }

    activo.value = mejor;
}

const posicionTooltip = computed(() => {
    if (!activo.value) {
        return null;
    }

    const izquierda = Math.min(Math.max(activo.value.cx, 80), ancho.value - 80);
    const arriba = activo.value.cy > 90 ? activo.value.cy - 12 : activo.value.cy + 16;
    const haciaArriba = activo.value.cy > 90;

    return { izquierda, arriba, haciaArriba };
});
</script>

<template>
    <figure class="relative">
        <ul v-if="series.length > 1" class="mb-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-tinta-suave">
            <li v-for="s in series" :key="s.id" class="flex items-center gap-1.5">
                <span class="inline-block h-0.5 w-4 rounded" :style="{ backgroundColor: s.color }" aria-hidden="true" />
                {{ s.nombre }}
            </li>
        </ul>

        <div ref="contenedor" class="relative w-full select-none">
            <svg
                :width="ancho"
                :height="alto"
                :viewBox="`0 0 ${ancho} ${alto}`"
                role="img"
                :aria-label="descripcion"
                class="block touch-pan-y"
                @pointermove="buscarPuntoCercano"
                @pointerdown="buscarPuntoCercano"
                @pointerleave="activo = null"
            >
                <text :x="MARGEN.izquierda - 8" :y="12" text-anchor="end" class="fill-tinta-suave text-[11px]">{{ unidad }}</text>

                <g v-for="tick in escalaY.ticks" :key="`y${tick}`">
                    <line :x1="MARGEN.izquierda" :x2="ancho - MARGEN.derecha" :y1="py(tick)" :y2="py(tick)" stroke="#e2e8e6" stroke-width="1" />
                    <text :x="MARGEN.izquierda - 8" :y="py(tick) + 4" text-anchor="end" class="fill-tinta-suave text-[11px] tabular-nums">
                        {{ formatoNumero(tick) }}
                    </text>
                </g>

                <text
                    v-for="tick in escalaX.ticks"
                    :key="`x${tick}`"
                    :x="px(tick)"
                    :y="alto - 8"
                    text-anchor="middle"
                    class="fill-tinta-suave text-[11px] tabular-nums"
                >
                    {{ formatoX(tick) }}
                </text>

                <g v-for="marca in marcasX" :key="`m${marca.x}`">
                    <line :x1="px(marca.x)" :x2="px(marca.x)" :y1="MARGEN.arriba" :y2="MARGEN.arriba + areaAlto" stroke="#9aa5a3" stroke-width="1" />
                    <!-- Cerca del borde derecho la etiqueta va a la izquierda de la línea para no cortarse -->
                    <text
                        :x="px(marca.x) > ancho - 90 ? px(marca.x) - 4 : px(marca.x) + 4"
                        :y="MARGEN.arriba + areaAlto - 6"
                        :text-anchor="px(marca.x) > ancho - 90 ? 'end' : 'start'"
                        class="fill-tinta-suave text-[11px]"
                    >
                        {{ marca.texto }}
                    </text>
                </g>

                <g v-for="s in seriesDibujadas" :key="s.id">
                    <polyline
                        v-if="s.puntos.length > 1"
                        :points="s.trazo"
                        fill="none"
                        :stroke="s.color"
                        stroke-width="2"
                        stroke-linejoin="round"
                        stroke-linecap="round"
                    />
                    <circle
                        v-for="p in s.puntos"
                        :key="`${s.id}-${p.x}`"
                        :cx="p.cx"
                        :cy="p.cy"
                        :r="activo === p ? 7 : 5"
                        :fill="s.color"
                        stroke="#ffffff"
                        stroke-width="2"
                    />
                    <template v-if="mostrarValores">
                        <text
                            v-for="p in s.puntos"
                            :key="`v${s.id}-${p.x}`"
                            :x="p.cx"
                            :y="p.cy - 12"
                            text-anchor="middle"
                            class="fill-tinta text-[13px] font-semibold tabular-nums"
                        >
                            {{ p.etiqueta ?? formatoNumero(p.y) }}
                        </text>
                    </template>
                </g>
            </svg>

            <div
                v-if="posicionTooltip"
                class="pointer-events-none absolute z-10 w-max max-w-40 -translate-x-1/2 rounded-lg border border-borde bg-superficie px-3 py-2 text-sm shadow-md"
                :class="posicionTooltip.haciaArriba ? '-translate-y-full' : ''"
                :style="{ left: `${posicionTooltip.izquierda}px`, top: `${posicionTooltip.arriba}px` }"
            >
                <p v-if="series.length > 1" class="flex items-center gap-1.5 text-tinta-suave">
                    <span class="inline-block size-2 rounded-full" :style="{ backgroundColor: activo.serie.color }" />
                    {{ activo.serie.nombre }}
                </p>
                <p class="font-semibold text-tinta tabular-nums">{{ activo.etiqueta ?? formatoNumero(activo.y) }} {{ unidad }}</p>
                <p v-if="activo.detalle" class="text-tinta-suave">{{ activo.detalle }}</p>
            </div>
        </div>
    </figure>
</template>
