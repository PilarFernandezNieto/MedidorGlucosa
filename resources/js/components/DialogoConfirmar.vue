<script setup>
/**
 * Diálogo de confirmación basado en el elemento nativo <dialog>: el navegador se encarga
 * de la capa superior, el bloqueo del fondo, la tecla Esc y el foco.
 */
import { ref, watch } from 'vue';
import { dialogo, responder } from '../confirmar';

const elemento = ref(null);

watch(() => dialogo.abierto, (abierto) => {
    if (abierto && !elemento.value.open) {
        elemento.value.showModal();
    } else if (!abierto && elemento.value.open) {
        elemento.value.close();
    }
});

/** Un clic en el fondo oscuro (el propio <dialog>, no su contenido) cancela. */
function alPulsarFondo(evento) {
    if (evento.target === elemento.value) {
        responder(false);
    }
}
</script>

<template>
    <dialog
        ref="elemento"
        class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-2xl border border-borde bg-superficie p-5 text-tinta shadow-xl backdrop:bg-tinta/40"
        aria-labelledby="dialogo-titulo"
        @cancel.prevent="responder(false)"
        @click="alPulsarFondo"
    >
        <h2 id="dialogo-titulo" class="text-lg font-semibold">{{ dialogo.titulo }}</h2>
        <p v-if="dialogo.mensaje" class="mt-1 text-tinta-suave">{{ dialogo.mensaje }}</p>

        <div class="mt-5 grid grid-cols-2 gap-3">
            <!-- El foco inicial va en Cancelar: Enter no borra nada por accidente -->
            <button type="button" class="boton-secundario" autofocus @click="responder(false)">Cancelar</button>
            <button type="button" class="boton bg-error hover:bg-error/90" @click="responder(true)">
                {{ dialogo.textoConfirmar }}
            </button>
        </div>
    </dialog>
</template>
