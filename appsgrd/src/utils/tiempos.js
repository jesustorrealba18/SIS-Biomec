// Convierte "01:15.50" o "45.30" a segundos puros (75.50 / 45.30)
export function convertirTiempoASegundos(tiempoTexto) {
  if (tiempoTexto === null || tiempoTexto === undefined || tiempoTexto === '') return 0;
  const texto = String(tiempoTexto).trim();
  if (texto.includes(':')) {
    const [minStr, segStr] = texto.split(':');
    const minutos = parseInt(minStr, 10) || 0;
    const segundos = parseFloat(segStr) || 0;
    return Number(((minutos * 60) + segundos).toFixed(2));
  }
  const num = parseFloat(texto);
  return isNaN(num) ? 0 : Number(num.toFixed(2));
}

// Convierte segundos puros (75.5) a formato humano "01:15.50" o "45.30"
export function formatearTiempoDesdeSegundos(segundosTotales) {
  const num = parseFloat(segundosTotales);
  if (isNaN(num) || num <= 0) return '00.00';
  if (num < 60) {
    return num.toFixed(2).padStart(5, '0');
  }
  const minutos = Math.floor(num / 60);
  const segundos = (num % 60).toFixed(2);
  return `${String(minutos).padStart(2, '0')}:${segundos.padStart(5, '0')}`;
}

// Calcula el índice SWOLF por largo (Tiempo promedio por largo + Brazadas por largo)
export function calcularSwolf(tiempoFinalSeg, distanciaM, tipoPiscina, brazadasPorLargo) {
  const brazadas = Number(brazadasPorLargo);
  const tiempo = Number(tiempoFinalSeg);
  const dist = Number(distanciaM);
  const largoPiscina = tipoPiscina === '25m' ? 25 : 50;
  if (!brazadas || brazadas <= 0 || !tiempo || !dist) return null;

  const numLargos = dist / largoPiscina;
  const tiempoPorLargo = tiempo / numLargos;
  return Math.round(tiempoPorLargo + brazadas);
}

// Normalización FINA aproximada entre piscina corta (25m) y olímpica (50m)
export function normalizarTiempoFina(tiempoSeg, tipoPiscinaOrigen, modo) {
  const base = Number(tiempoSeg);
  if (!base || modo === 'reales') {
    return { segundos: base, convertido: false, destino: tipoPiscinaOrigen };
  }
  if (modo === 'a_50m' && tipoPiscinaOrigen === '25m') {
    return { segundos: Number((base * 1.022).toFixed(2)), convertido: true, destino: '50m' };
  }
  if (modo === 'a_25m' && tipoPiscinaOrigen === '50m') {
    return { segundos: Number((base / 1.022).toFixed(2)), convertido: true, destino: '25m' };
  }
  return { segundos: base, convertido: false, destino: tipoPiscinaOrigen };
}

export function formatearDetalleMarca(m) {
  const splits = (m.splits || [])
    .map((s) => `• ${s.distanciaParcialM}m: ${Number(s.tiempoParcialSeg).toFixed(2)}s${s.tiempoVirajeSeg ? ` (Viraje ${Number(s.tiempoVirajeSeg).toFixed(2)}s)` : ''}`)
    .join('\n');

  return [
    `Fecha: ${m.fecha} · Piscina: ${m.tipoPiscina}`,
    `Contexto: ${m.contextoNombre || m.nivelEvento}`,
    `Tiempo Oficial: ${formatearTiempoDesdeSegundos(m.tiempoFinalSeg)}${m.esPb ? ' (PB)' : ''}`,
    `Reacción: ${m.tiempoReaccionSeg ? `${Number(m.tiempoReaccionSeg).toFixed(2)}s` : '—'} · SWOLF: ${m.swolf ?? 'N/A'}`,
    '',
    'TRAMOS (25m):',
    splits || 'Sin parciales registrados.',
    '',
    `Observaciones: ${m.observaciones || 'Ninguna'}`,
  ].join('\n');
}