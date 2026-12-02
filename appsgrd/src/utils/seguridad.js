const CARACTERES_CAPTCHA = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

export function generarCodigoCaptcha(longitud = 5) {
  let codigo = '';
  for (let i = 0; i < longitud; i++) {
    const idx = Math.floor(Math.random() * CARACTERES_CAPTCHA.length);
    codigo += CARACTERES_CAPTCHA[idx];
  }
  return codigo;
}

export function evaluarFortalezaPassword(pass = '') {
  if (!pass) return { porcentaje: '0%', color: '#64748b', label: '' };

  let puntos = 0;
  if (pass.length >= 6) puntos++;
  if (pass.length >= 10) puntos++;
  if (/[a-z]/.test(pass) && /[A-Z]/.test(pass)) puntos++;
  if (/[0-9]/.test(pass)) puntos++;
  if (/[^a-zA-Z0-9]/.test(pass)) puntos++;

  const niveles = [
    { porcentaje: '15%', color: '#ef4444', label: 'Muy débil' },
    { porcentaje: '25%', color: '#ef4444', label: 'Muy débil' },
    { porcentaje: '45%', color: '#f97316', label: 'Débil' },
    { porcentaje: '65%', color: '#eab308', label: 'Media' },
    { porcentaje: '85%', color: '#22c55e', label: 'Fuerte' },
    { porcentaje: '100%', color: '#10b981', label: 'Muy fuerte' },
  ];

  return niveles[puntos];
}