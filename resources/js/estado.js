import { reactive } from "vue";
import api, { pedirCookieCsrf } from "./api";

/**
 * Estado global mínimo: el usuario autenticado y la ficha del gato.
 * Es lo único que comparten varias vistas; el resto de datos los carga cada vista.
 */
export const estado = reactive({
    user: null,
    gato: null,
    inicializado: false,
});

/** Primera carga al abrir la app: ¿hay sesión? Si la hay, trae la ficha del gato. */
export async function inicializar() {
    try {
        const { data } = await api.get("/user");
        estado.user = data.user;
        await cargarGato();
    } catch {
        estado.user = null;
    } finally {
        estado.inicializado = true;
    }
}

export async function cargarGato() {
    const { data } = await api.get("/gato");
    estado.gato = data.gato;
}

export async function iniciarSesion(email, password) {
    await pedirCookieCsrf();
    const { data } = await api.post("/login", { email, password });
    estado.user = data.user;
    await cargarGato();
}

export async function cerrarSesion() {
    try {
        await api.post("/logout");
    } finally {
        olvidarSesion();
    }
}

export function olvidarSesion() {
    estado.user = null;
    estado.gato = null;
}
