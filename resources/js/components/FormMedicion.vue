<script setup>
/**
 * Una de las tres mediciones de una sesión: muestra el valor guardado
 * o el formulario para registrarlo/corregirlo.
 */
import { ref, watch } from 'vue';
import { confirmar } from '../confirmar';
import { MEDICIONES, aInputFechaHora, desdeInputFechaHora, formatoFechaHora, formatoGlucosa, formatoHora, normalizarDecimal } from '../formato';

const props = defineProps({
    orden: { type: Number, required: true },
    medicion: { type: Object, default: null },
    /** Hora prevista (ISO) calculada por el backend a partir de la insulina. */
    prevista: { type: String, default: null },
    unidad: { type: String, required: true },
    guardando: { type: Boolean, default: false },
    errores: { type: Object, default: () => ({}) },
});

const emit = defineEmits({
    guardar: (datos) => typeof datos.valor === 'string' && typeof datos.fecha_hora_medicion === 'string',
    eliminar: null,
});

const info = MEDICIONES[props.orden];
const editando = ref(false);
const valor = ref('');
const fechaHora = ref('');
const errorLocal = ref('');

function abrirFormulario() {
    valor.value = props.medicion ? String(props.medicion.valor) : '';
    // Al registrar, se propone la hora prevista (día correcto aunque cruce la medianoche); si no hay, la actual.
    fechaHora.value = aInputFechaHora(props.medicion?.fecha_hora_medicion ?? props.prevista ?? null);
    errorLocal.value = '';
    editando.value = true;
}

function guardar() {
    const normalizado = normalizarDecimal(valor.value);

    if (!normalizado) {
        errorLocal.value = 'Escribe el valor tal como aparece en el glucómetro (máximo 2 decimales).';
        return;
    }

    if (!fechaHora.value) {
        errorLocal.value = 'Indica la hora real de la medición.';
        return;
    }

    errorLocal.value = '';
    emit('guardar', { valor: normalizado, fecha_hora_medicion: desdeInputFechaHora(fechaHora.value) });
}

async function eliminar() {
    const confirmado = await confirmar({
        titulo: `¿Eliminar la ${info.titulo.toLowerCase()}?`,
        mensaje: 'Podrás volver a registrarla después.',
    });

    if (confirmado) {
        emit('eliminar');
    }
}

// Cuando el padre confirma el guardado llega la medición actualizada: se cierra el formulario.
watch(() => props.medicion, () => {
    editando.value = false;
});
</script>

<template>
    <section class="tarjeta">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="font-semibold text-tinta">{{ info.titulo }}</h2>
                <p class="text-sm text-tinta-suave">{{ info.descripcion }}</p>
            </div>
            <p v-if="prevista && !medicion" class="shrink-0 rounded-lg bg-acento-claro px-2 py-1 text-sm text-acento-oscuro">
                Prevista {{ formatoHora(prevista) }}
            </p>
        </div>

        <div v-if="medicion && !editando" class="mt-3 flex items-end justify-between gap-3">
            <div>
                <p class="text-3xl font-semibold text-tinta tabular-nums">
                    {{ formatoGlucosa(medicion.valor) }} <span class="text-base font-normal text-tinta-suave">{{ unidad }}</span>
                </p>
                <p class="text-sm text-tinta-suave">{{ formatoFechaHora(medicion.fecha_hora_medicion) }}</p>
            </div>
            <button type="button" class="boton-secundario min-h-10 px-4 text-sm" @click="abrirFormulario">Corregir</button>
        </div>

        <button v-else-if="!editando" type="button" class="boton mt-3 w-full" @click="abrirFormulario">
            Registrar medición
        </button>

        <form v-else class="mt-3 space-y-3" novalidate @submit.prevent="guardar">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label :for="`valor-${orden}`" class="etiqueta">Valor ({{ unidad }})</label>
                    <input
                        :id="`valor-${orden}`"
                        v-model="valor"
                        type="text"
                        inputmode="decimal"
                        autocomplete="off"
                        class="campo text-lg tabular-nums"
                        required
                    >
                </div>
                <div>
                    <label :for="`hora-${orden}`" class="etiqueta">Hora real</label>
                    <input :id="`hora-${orden}`" v-model="fechaHora" type="datetime-local" class="campo" required>
                </div>
            </div>
            <p v-if="errorLocal || errores.valor || errores.fecha_hora_medicion" class="error-campo">
                {{ errorLocal || errores.valor || errores.fecha_hora_medicion }}
            </p>
            <div class="flex gap-2">
                <button type="submit" class="boton flex-1" :disabled="guardando">
                    {{ guardando ? 'Guardando…' : 'Guardar' }}
                </button>
                <button type="button" class="boton-secundario" :disabled="guardando" @click="editando = false">Cancelar</button>
            </div>
            <button v-if="medicion" type="button" class="boton-peligro w-full" :disabled="guardando" @click="eliminar">
                Eliminar medición
            </button>
        </form>
    </section>
</template>
