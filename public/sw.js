/*
 * Service worker mínimo: solo existe para que los navegadores permitan instalar la app.
 * No guarda nada en caché (la app necesita conexión), así que los datos siempre vienen del servidor
 * y una versión nueva del frontend se ve en cuanto se publica.
 */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (evento) => evento.waitUntil(self.clients.claim()));
