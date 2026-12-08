<script setup>
import { computed } from "vue";
import { useRoute } from "vue-router";
import { estado } from "./estado";
import NavInferior from "./components/NavInferior.vue";
import DialogoConfirmar from "./components/DialogoConfirmar.vue";

const route = useRoute();
const conNavegacion = computed(() =>
    Boolean(estado.user && estado.gato && !route.meta.publica),
);
</script>

<template>
    <div
        class="mx-auto min-h-dvh max-w-2xl"
        :class="conNavegacion ? 'pb-28' : ''"
    >
        <RouterView />
    </div>
    <NavInferior v-if="conNavegacion" />
    <DialogoConfirmar />
</template>
