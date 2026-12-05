import { reactive } from 'vue';
import api, { pedirCookieCsrf } from './api';

/**
 * Estado global mínimo: el usuario autenticado y la ficha del gato.
 * Es lo único que comparten varias vistas; el resto de datos los carga cada vista.
 */
export const estado = reactive({
    usuario: null,
    gato: null,
    inicializado: false,
});

/** Primera carga al abrir la app: ¿hay sesión? Si la hay, trae la ficha del gato. */
export async function inicializar() {
    try {
        const { data } = await api.get('/usuario');
        estado.usuario = data.usuario;
        await cargarGato();
    } catch {
        estado.usuario = null;
    } finally {
        estado.inicializado = true;
    }
}

export async function cargarGato() {
    const { data } = await api.get('/gato');
    estado.gato = data.gato;
}

export async function iniciarSesion(email, contrasena) {
    await pedirCookieCsrf();
    const { data } = await api.post('/login', { email, contrasena });
    estado.usuario = data.usuario;
    await cargarGato();
}

export async function cerrarSesion() {
    try {
        await api.post('/logout');
    } finally {
        olvidarSesion();
    }
}

export function olvidarSesion() {
    estado.usuario = null;
    estado.gato = null;
}
