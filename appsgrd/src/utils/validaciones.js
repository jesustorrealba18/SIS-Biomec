

import { parsearFecha } from './fechas';
import { convertirTiempoASegundos } from './tiempos';

export const REGEX = {
  cedula: /^[VEJ]-\d{7,8}$/,
  telefono: /^0\d{3}-\d{7}$/,
  correo: /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/,
  letras: /^[A-Za-zÁÉÍÓÚÑáéíóúñ\s.'-]+$/,
  feveda: /^FED-\d{3,6}$/,
  fecha: /^\d{2}\/\d{2}\/\d{4}$/,
  
};

export function validarFechaNacimiento(valor) {
  const fecha = parsearFecha(valor);
  if (!fecha) return 'Ingrese una fecha válida (DD/MM/AAAA)';
  const hoy = new Date();
  if (fecha > hoy) return 'La fecha no puede ser futura';
  const edad = (hoy.getTime() - fecha.getTime()) / (1000 * 60 * 60 * 24 * 365.25);
  if (edad < 4) return 'El atleta debe tener al menos 4 años';
  if (edad > 90) return 'Verifique la fecha: edad fuera de rango';
  return true;
}

export function validarFechaNoFutura(valor) {
  const fecha = parsearFecha(valor);
  if (!fecha) return 'Ingrese una fecha válida (DD/MM/AAAA)';
  if (fecha > new Date()) return 'La fecha no puede ser futura';
  return true;
}

export function validarFechaSesion(valor) {
  const fecha = parsearFecha(valor);
  if (!fecha) return 'Ingrese una fecha válida (DD/MM/AAAA)';
  const anio = fecha.getFullYear();
  if (anio < 2000 || anio > 2100) return 'Año fuera de rango (2000-2100)';
  return true;
}

export const REGEX_TIEMPO = {
  // Acepta SS.cc (ej: 28.45) o MM:SS.cc (ej: 01:02.34)
  tiempoFinal: /^(\d{1,2}:)?[0-5]?\d\.\d{2}$/,
  decimalCorto: /^(\d{1,2}:)?\d{1,3}\.\d{2}$/,
};

const MINIMOS_POR_DISTANCIA = {
  '50': 20,
  '100': 45,
  '200': 100,
  '400': 220,
  '800': 460,
  '1500': 900,
};

export function validarTiempoFinal(valor, distanciaM, esLive = false) {
  if (!valor) return 'El tiempo final es obligatorio';
  if (!REGEX_TIEMPO.tiempoFinal.test(String(valor).trim())) {
    return 'Formato inválido. Use SS.cc (28.45) o MM:SS.cc (01:02.34)';
  }
  const seg = convertirTiempoASegundos(valor);
  if (seg <= 0) return 'El tiempo debe ser mayor que cero';
  if (seg > 3600) return 'Tiempo fuera de rango (máximo 1 hora)';
  if (!esLive && distanciaM) {
    const min = MINIMOS_POR_DISTANCIA[String(distanciaM)] || 5;
    if (seg < min) {
      return `Imposible: un ${distanciaM}m no puede ser menor a ${min}s. Verifique.`;
    }
  }
  return true;
}

export function validarDecimalOpcional(valor) {
  if (!valor || String(valor).trim() === '') return true;
  if (!REGEX_TIEMPO.decimalCorto.test(String(valor).trim())) {
    return 'Use formato SS.cc (Ej: 00.68 o 14.20)';
  }
  return true;
}


export function validarCorreo(valor) {
  const correo = String(valor || '').trim();
  if (!correo) return 'El correo electrónico es obligatorio.';
  if (!correo.includes('@')) return 'El correo debe incluir un @.';

  const partes = correo.split('@');
  if (partes.length !== 2 || !partes[0] || !partes[1].includes('.')) {
    return 'El correo debe incluir un dominio con punto (ej: @gmail.com).';
  }

  if (!REGEX.correo.test(correo)) {
    return 'Formato de correo inválido (ej: usuario@dominio.com).';
  }

  return true;
}

