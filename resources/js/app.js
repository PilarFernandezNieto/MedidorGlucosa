import { createApp } from 'vue';
import App from './App.vue';
import { router } from './router';
import { registrarPerdidaDeSesion } from './api';
import { olvidarSesion } from './estado';

registrarPerdidaDeSesion(() => {
    olvidarSesion();
    router.push({ name: 'login' });
});

createApp(App).use(router).mount('#app');

// PWA: el service worker solo hace la app instalable (no cachea nada).
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // Si falla (p. ej. HTTP sin HTTPS), la web sigue funcionando igual, solo que no se instala.
        });
    });
}
