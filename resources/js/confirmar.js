import { reactive } from 'vue';

/**
 * Sustituto de window.confirm con diálogo propio (ver DialogoConfirmar.vue).
 *
 *   if (!(await confirmar({ titulo: '¿Eliminar el control?', mensaje: 'No se puede deshacer.' }))) return;
 */
export const dialogo = reactive({
    abierto: false,
    titulo: '',
    mensaje: '',
    textoConfirmar: 'Eliminar',
});

let resolver = null;

/** Abre el diálogo y devuelve una promesa: true si se confirma, false si se cancela. */
export function confirmar({ titulo, mensaje = '', textoConfirmar = 'Eliminar' }) {
    resolver?.(false); // si había otro abierto, se da por cancelado

    Object.assign(dialogo, { abierto: true, titulo, mensaje, textoConfirmar });

    return new Promise((resolve) => {
        resolver = resolve;
    });
}

/** La usa el componente al pulsar un botón, Esc o fuera del cuadro. */
export function responder(confirmado) {
    dialogo.abierto = false;
    resolver?.(confirmado);
    resolver = null;
}
