const aOpciones = (valores) => valores.map((valor) => ({ label: valor, value: valor }));

export const ESTADOS_ATLETA = aOpciones(['Activo', 'Inactivo', 'Retirado', 'Transferido']);

export const SEXOS = [
  { label: 'Masculino', value: 'M' },
  { label: 'Femenino', value: 'F' },
];

export const GRUPOS_SANGUINEOS = aOpciones(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']);

export const PARENTESCOS = aOpciones(['Padre', 'Madre', 'Hermano/a', 'Tutor', 'Otro']);

export const CATEGORIAS = aOpciones([
  'Infantil A',
  'Infantil B',
  'Juvenil A',
  'Juvenil B',
  'Junior',
  'Absoluta',
]);

export const ASPECTOS_TECNICOS = aOpciones([
  'Posición del cuerpo',
  'Batido de piernas',
  'Tracción de brazos',
  'Coordinación',
  'Respiración',
  'Salida de bloque',
  'Viraje',
  'Llegada',
]);

export const SESIONES = aOpciones([
  'Sin sesión asociada',
  'Sesión matutina - 16/11/2026',
  'Sesión vespertina - 16/11/2026',
  'Sesión matutina - 17/11/2026',
]);

export const TIPOS_SESION = [
  { label: 'Técnica', value: 'Tecnica' },
  { label: 'Resistencia', value: 'Resistencia' },
  { label: 'Velocidad', value: 'Velocidad' },
  { label: 'Recuperación', value: 'Recuperacion' },
  { label: 'Fuerza', value: 'Fuerza' },
  { label: 'Flexibilidad', value: 'Flexibilidad' },
  { label: 'Competencia', value: 'Competencia' },
];

export const ESTADOS_SESION = aOpciones([
  'Planificada',
  'Completada',
  'Parcial',
  'Cancelada',
]);

export const BLOQUES_SESION = aOpciones([
  'Calentamiento',
  'Principal',
  'Vuelta a la Calma',
]);

export const ZONAS_ENTRENAMIENTO = aOpciones([
  'Aeróbica',
  'Umbral',
  'Velocidad',
  'Fuerza',
  'Técnica',
  'Competencia',
  'Recuperación',
]);

export const TIPO_SESION_LABEL = TIPOS_SESION.reduce((acc, item) => {
  acc[item.value] = item.label;
  return acc;
}, {});

export const getTipoSesionLabel = (value) => TIPO_SESION_LABEL[value] || value || '—';

export const ESTILOS_NATACION = [
  { label: 'Libre (Crawl)', value: 'Libre' },
  { label: 'Espalda', value: 'Espalda' },
  { label: 'Braza (Pecho)', value: 'Braza' },
  { label: 'Mariposa', value: 'Mariposa' },
  { label: 'Combinado (Medley)', value: 'Combinado' },
];

export const DISTANCIAS_PRUEBA = [
  { label: '50 Metros', value: '50' },
  { label: '100 Metros', value: '100' },
  { label: '200 Metros', value: '200' },
  { label: '400 Metros', value: '400' },
  { label: '800 Metros', value: '800' },
  { label: '1500 Metros', value: '1500' },
];

export const TIPOS_PISCINA = [
  { label: 'Olímpica (50 metros)', value: '50m' },
  { label: 'Corta (25 metros)', value: '25m' },
];

export const MODOS_NORMALIZACION = [
  { label: 'Tiempos Reales', value: 'reales' },
  { label: 'Convertir todo a 50m (FINA)', value: 'a_50m' },
  { label: 'Convertir todo a 25m (FINA)', value: 'a_25m' },
];

export const EVENTOS_DEMO = [
  { label: 'Ninguno - No aplica', value: '' },
  { label: 'Campeonato Nacional Juvenil (Nacional)', value: 'ev1' },
  { label: 'Copa Regional Aragua (Regional)', value: 'ev2' },
];