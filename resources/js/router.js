import { createRouter, createWebHistory } from "vue-router";
import { estado, inicializar } from "./estado";
import LoginView from "./views/LoginView.vue";
import InicioView from "./views/InicioView.vue";
import CurvasView from "./views/CurvasView.vue";
import HistorialView from "./views/HistorialView.vue";
import SesionView from "./views/SesionView.vue";
import SesionFormView from "./views/SesionFormView.vue";
import PesoView from "./views/PesoView.vue";
import FichaGatoView from "./views/FichaGatoView.vue";

/** meta.seccion indica qué pestaña de la navegación inferior se marca como activa. */
const routes = [
    {
        path: "/login",
        name: "login",
        component: LoginView,
        meta: { publica: true, titulo: "Iniciar sesión" },
    },
    {
        path: "/",
        name: "inicio",
        component: InicioView,
        meta: { seccion: "inicio", titulo: "Inicio" },
    },
    {
        path: "/curvas",
        name: "curvas",
        component: CurvasView,
        meta: { seccion: "curvas", titulo: "Curvas" },
    },
    {
        path: "/historial",
        name: "historial",
        component: HistorialView,
        meta: { seccion: "historial", titulo: "Historial" },
    },
    {
        path: "/sesiones/nueva",
        name: "sesion-nueva",
        component: SesionFormView,
        meta: { seccion: "inicio", titulo: "Nuevo control" },
    },
    {
        path: "/sesiones/:id",
        name: "sesion",
        component: SesionView,
        props: true,
        meta: { seccion: "historial", titulo: "Control" },
    },
    {
        path: "/sesiones/:id/editar",
        name: "sesion-editar",
        component: SesionFormView,
        props: true,
        meta: { seccion: "historial", titulo: "Editar control" },
    },
    {
        path: "/peso",
        name: "peso",
        component: PesoView,
        meta: { seccion: "inicio", titulo: "Peso" },
    },
    {
        path: "/ficha",
        name: "ficha",
        component: FichaGatoView,
        meta: { seccion: "ajustes", titulo: "Ficha del gato" },
    },
    { path: "/:pathMatch(.*)*", redirect: "/" },
];

export const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior: () => ({ top: 0 }),
});

router.beforeEach(async (to) => {
    if (!estado.inicializado) {
        await inicializar();
    }

    if (to.meta.publica) {
        return estado.user ? { name: "inicio" } : true;
    }

    if (!estado.user) {
        return {
            name: "login",
            query: to.fullPath !== "/" ? { volver: to.fullPath } : {},
        };
    }

    // Sin ficha del gato no se puede registrar nada: se configura primero.
    if (!estado.gato && to.name !== "ficha") {
        return { name: "ficha" };
    }

    return true;
});

const NOMBRE_APP = "Glucosa Felina";

router.afterEach((to) => {
    document.title = to.meta.titulo ? `${to.meta.titulo} · ${NOMBRE_APP}` : NOMBRE_APP;
});
