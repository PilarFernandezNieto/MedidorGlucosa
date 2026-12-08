import axios from "axios";

/**
 * Cliente HTTP único de la aplicación.
 * Autenticación SPA de Sanctum: cookie de sesión + cabecera X-XSRF-TOKEN (axios la añade sola).
 */
const api = axios.create({
    baseURL: "/api",
    withCredentials: true,
    withXSRFToken: true,
    headers: {
        Accept: "application/json",
        "X-Requested-With": "XMLHttpRequest",
    },
});

let alPerderSesion = () => {};

/** Registra qué hacer cuando el servidor indica que la sesión ha caducado (401/419). */
export function registrarPerdidaDeSesion(callback) {
    alPerderSesion = callback;
}

api.interceptors.response.use(
    (respuesta) => respuesta,
    (error) => {
        const estado = error.response?.status;
        const esConsultaUser = error.config?.url === "/user";

        if ((estado === 401 || estado === 419) && !esConsultaUser) {
            alPerderSesion();
        }

        return Promise.reject(error);
    },
);

/** Pide la cookie CSRF antes del login (requisito de Sanctum en modo SPA). */
export function pedirCookieCsrf() {
    return api.get("/sanctum/csrf-cookie", { baseURL: "/" });
}

/** Mensaje legible para mostrar al usuario a partir de un error de axios. */
export function mensajeError(error) {
    if (!error.response) {
        return "No hay conexión con el servidor. Comprueba tu conexión a Internet.";
    }

    const datos = error.response.data;

    if (datos instanceof Blob || !datos?.message) {
        return "Ha ocurrido un error inesperado. Inténtalo de nuevo.";
    }

    return datos.message;
}

/** Errores de validación por campo (422) en formato { campo: 'mensaje' }. */
export function erroresValidacion(error) {
    if (error.response?.status !== 422) {
        return {};
    }

    return Object.fromEntries(
        Object.entries(error.response.data.errors ?? {}).map(
            ([campo, mensajes]) => [campo, mensajes[0]],
        ),
    );
}

/** Descarga el informe PDF. params: { sesion_id } o { desde, hasta, incluir_peso }. */
export async function descargarInformePdf(params) {
    const respuesta = await api.get("/informes/pdf", {
        params: {
            ...params,
            tz: Intl.DateTimeFormat().resolvedOptions().timeZone,
        },
        responseType: "blob",
    });

    const cabecera = respuesta.headers["content-disposition"] ?? "";
    const nombre =
        /filename="?([^";]+)"?/.exec(cabecera)?.[1] ?? "informe-glucosa.pdf";
    const url = URL.createObjectURL(respuesta.data);

    const enlace = document.createElement("a");
    enlace.href = url;
    enlace.download = nombre;
    document.body.appendChild(enlace);
    enlace.click();
    enlace.remove();

    setTimeout(() => URL.revokeObjectURL(url), 10_000);
}

export default api;
