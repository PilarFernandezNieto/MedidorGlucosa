/**
 * Utilidades de fechas y números.
 * Las fechas-hora viajan en ISO 8601 (UTC) y se muestran en la zona horaria del dispositivo.
 * Las fechas sin hora (Y-m-d) se tratan como fechas locales para evitar desfases de un día.
 */

export const UNIDADES_GLUCOSA = ['mg/dL', 'mmol/L'];

export const MEDICIONES = {
    1: { titulo: '1.ª medición', descripcion: 'Antes de la insulina', corta: 'Antes' },
    2: { titulo: '2.ª medición', descripcion: '6 h después de la insulina', corta: '+6 h' },
    3: { titulo: '3.ª medición', descripcion: '12 h después de la insulina', corta: '+12 h' },
};

const dosCifras = (n) => String(n).padStart(2, '0');

function fechaLocalDesdeYmd(ymd) {
    const [anio, mes, dia] = ymd.split('-').map(Number);
    return new Date(anio, mes - 1, dia);
}

/** Fecha de hoy en formato Y-m-d (zona local). */
export function hoyYmd(desplazamientoDias = 0) {
    const d = new Date();
    d.setDate(d.getDate() + desplazamientoDias);
    return `${d.getFullYear()}-${dosCifras(d.getMonth() + 1)}-${dosCifras(d.getDate())}`;
}

/** Valor para un <input type="datetime-local"> a partir de un ISO (o de ahora). */
export function aInputFechaHora(iso = null) {
    const d = iso ? new Date(iso) : new Date();
    return `${d.getFullYear()}-${dosCifras(d.getMonth() + 1)}-${dosCifras(d.getDate())}T${dosCifras(d.getHours())}:${dosCifras(d.getMinutes())}`;
}

/** Convierte el valor de un <input type="datetime-local"> a ISO con zona (UTC). */
export function desdeInputFechaHora(valor) {
    return valor ? new Date(valor).toISOString() : null;
}

export function formatoFecha(ymd, opciones = { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }) {
    return fechaLocalDesdeYmd(ymd).toLocaleDateString('es-ES', opciones);
}

export function formatoFechaCorta(ymd) {
    return formatoFecha(ymd, { day: 'numeric', month: 'short' });
}

export function formatoHora(iso) {
    return new Date(iso).toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' });
}

export function formatoFechaHora(iso) {
    return new Date(iso).toLocaleString('es-ES', {
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    });
}

/** Número con coma decimal, sin redondear más allá de los 2 decimales que guarda la BD. */
export function formatoNumero(n) {
    return Number(n).toLocaleString('es-ES', { maximumFractionDigits: 2 });
}

/**
 * Valor de glucosa exactamente como se guardó ("5.0" -> "5,0"): solo cambia el separador decimal.
 * No se convierte a número para no perder ceros ni redondear.
 */
export function formatoGlucosa(valor) {
    return String(valor).replace('.', ',');
}

/** Timestamp (ms) de una fecha Y-m-d local; útil para ejes de fecha. */
export function msDesdeYmd(ymd) {
    return fechaLocalDesdeYmd(ymd).getTime();
}

/**
 * Normaliza un decimal tecleado en el móvil ("5,6" -> "5.6").
 * Devuelve null si no es un número positivo con un máximo de 2 decimales.
 */
export function normalizarDecimal(texto) {
    const limpio = String(texto ?? '').trim().replace(',', '.');
    return /^\d+(\.\d{1,2})?$/.test(limpio) && Number(limpio) > 0 ? limpio : null;
}
