<script setup>
import { ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import { mensajeError } from "../api";
import { estado, iniciarSesion } from "../estado";

const route = useRoute();
const router = useRouter();

const email = ref("");
const password = ref("");
const enviando = ref(false);
const error = ref("");

async function entrar() {
    enviando.value = true;
    error.value = "";

    try {
        await iniciarSesion(email.value, password.value);
        const destino =
            typeof route.query.volver === "string" &&
            route.query.volver.startsWith("/")
                ? route.query.volver
                : "/";
        router.replace(estado.gato ? destino : { name: "ficha" });
    } catch (e) {
        error.value = mensajeError(e);
    } finally {
        enviando.value = false;
    }
}
</script>

<template>
    <main class="flex min-h-dvh flex-col justify-center px-6 py-10">
        <div class="mb-8 text-center">
            <p class="text-4xl" aria-hidden="true">🐈</p>
            <h1 class="mt-2 text-2xl font-semibold text-tinta">
                Seguimiento de glucosa
            </h1>
            <p class="mt-1 text-tinta-suave">Inicia sesión para continuar</p>
        </div>

        <form
            class="tarjeta mx-auto w-full max-w-sm space-y-4"
            novalidate
            @submit.prevent="entrar"
        >
            <div>
                <label for="email" class="etiqueta">Email</label>
                <input
                    id="email"
                    v-model.trim="email"
                    type="email"
                    inputmode="email"
                    autocomplete="username"
                    class="campo"
                    required
                />
            </div>
            <div>
                <label for="password" class="etiqueta">Contraseña</label>
                <input
                    id="password"
                    v-model="password"
                    type="password"
                    autocomplete="current-password"
                    class="campo"
                    required
                />
            </div>
            <p v-if="error" class="error-campo" role="alert">{{ error }}</p>
            <button
                type="submit"
                class="boton w-full"
                :disabled="enviando || !email || !password"
            >
                {{ enviando ? "Entrando…" : "Entrar" }}
            </button>
        </form>
    </main>
</template>
