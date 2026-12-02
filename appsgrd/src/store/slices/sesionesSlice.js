import { createSlice, nanoid } from '@reduxjs/toolkit';

const initialState = [
  {
    id: '01',
    idEntrenador: '01',
    idGrupo: '01',
    idMicrociclo: 'm1',
    fecha: '12/11/2026',
    tipoSesion: 'Resistencia',
    duracionMinutos: 90,
    observaciones: 'Sesión enfocada en resistencia aeróbica base.',
    calentamiento: '400m libre suave + 200m técnica',
    vueltaCalma: '200m espalda suave',
    volumenPlanificado: 3200,
    volumenEjecutado: 3100,
    estado: 'Completada',
    series: [
      {
        id: '01',
        bloque: 'Calentamiento',
        drill: '400m libre continuo',
        ritmo: '1:45',
        reps: 4,
        metros: 100,
        descanso: 20,
        zona: 'Aeróbica',
      },
      {
        id: '02',
        bloque: 'Principal',
        drill: '8x100 libre',
        ritmo: '1:30',
        reps: 8,
        metros: 100,
        descanso: 30,
        zona: 'Umbral',
      },
      {
        id: '03',
        bloque: 'Vuelta a la Calma',
        drill: '200m espalda suave',
        ritmo: '2:00',
        reps: 2,
        metros: 100,
        descanso: 15,
        zona: 'Recuperación',
      },
    ],
  },
  {
    id: '02',
    idEntrenador: '02',
    idGrupo: '02',
    idMicrocico: 'm1',
    fecha: '14/11/2026',
    tipoSesion: 'Velocidad',
    duracionMinutos: 75,
    observaciones: 'Trabajo de velocidad corta y salidas.',
    calentamiento: '300m libre + ejercicios de técnica',
    vueltaCalma: '150m suave',
    volumenPlanificado: 1800,
    volumenEjecutado: null,
    estado: 'Planificada',
    series: [
      {
        id: '04',
        bloque: 'Calentamiento',
        drill: '300m libre progresivo',
        ritmo: '1:50',
        reps: 3,
        metros: 100,
        descanso: 20,
        zona: 'Aeróbica',
      },
      {
        id: '05',
        bloque: 'Principal',
        drill: '6x50 libre máximo',
        ritmo: '0:35',
        reps: 6,
        metros: 50,
        descanso: 45,
        zona: 'Velocidad',
      },
      {
        id: '06',
        bloque: 'Vuelta a la Calma',
        drill: '150m suave',
        ritmo: '2:00',
        reps: 3,
        metros: 50,
        descanso: 15,
        zona: 'Recuperación',
      },
    ],
  },
  {
    id: '03',
    idEntrenador: '01',
    idGrupo: '03',
    idMicrociclo: null,
    fecha: '15/11/2026',
    tipoSesion: 'Tecnica',
    duracionMinutos: 60,
    observaciones: 'Corrección de técnica de crol y espalda.',
    calentamiento: '200m libre + 100m espalda',
    vueltaCalma: '100m suave',
    volumenPlanificado: 1500,
    volumenEjecutado: null,
    estado: 'Planificada',
    series: [
      {
        id: '07',
        bloque: 'Calentamiento',
        drill: '200m libre + 100m espalda',
        ritmo: '1:55',
        reps: 3,
        metros: 100,
        descanso: 20,
        zona: 'Aeróbica',
      },
      {
        id: '08',
        bloque: 'Principal',
        drill: '8x50 técnica crol',
        ritmo: '1:00',
        reps: 8,
        metros: 50,
        descanso: 25,
        zona: 'Técnica',
      },
      {
        id: '09',
        bloque: 'Vuelta a la Calma',
        drill: '100m suave',
        ritmo: '2:10',
        reps: 2,
        metros: 50,
        descanso: 15,
        zona: 'Recuperación',
      },
    ],
  },
  {
    id: '04',
    idEntrenador: '03',
    idGrupo: '01',
    idMicrociclo: 'm2',
    fecha: '10/11/2026',
    tipoSesion: 'Fuerza',
    duracionMinutos: 80,
    observaciones: 'Trabajo de fuerza en seco + técnica de brazada.',
    calentamiento: '300m libre + movilidad articular',
    vueltaCalma: '150m suave',
    volumenPlanificado: 2200,
    volumenEjecutado: 2200,
    estado: 'Completada',
    series: [
      {
        id: '10',
        bloque: 'Calentamiento',
        drill: '300m libre suave',
        ritmo: '1:55',
        reps: 3,
        metros: 100,
        descanso: 20,
        zona: 'Aeróbica',
      },
      {
        id: '11',
        bloque: 'Principal',
        drill: '10x100 pull buoy',
        ritmo: '1:40',
        reps: 10,
        metros: 100,
        descanso: 30,
        zona: 'Fuerza',
      },
      {
        id: '12',
        bloque: 'Vuelta a la Calma',
        drill: '150m suave',
        ritmo: '2:00',
        reps: 3,
        metros: 50,
        descanso: 15,
        zona: 'Recuperación',
      },
    ],
  },
  {
    id: '05',
    idEntrenador: '02',
    idGrupo: '02',
    idMicrociclo: 'm3',
    fecha: '08/11/2026',
    tipoSesion: 'Recuperacion',
    duracionMinutos: 50,
    observaciones: 'Sesión regenerativa post competencia.',
    calentamiento: '200m libre muy suave',
    vueltaCalma: '200m espalda suave',
    volumenPlanificado: 1200,
    volumenEjecutado: 1000,
    estado: 'Parcial',
    series: [
      {
        id: '13',
        bloque: 'Calentamiento',
        drill: '200m libre muy suave',
        ritmo: '2:10',
        reps: 2,
        metros: 100,
        descanso: 20,
        zona: 'Recuperación',
      },
      {
        id: '14',
        bloque: 'Principal',
        drill: '6x100 libre suave',
        ritmo: '2:00',
        reps: 6,
        metros: 100,
        descanso: 25,
        zona: 'Recuperación',
      },
      {
        id: '15',
        bloque: 'Vuelta a la Calma',
        drill: '200m espalda suave',
        ritmo: '2:15',
        reps: 4,
        metros: 50,
        descanso: 15,
        zona: 'Recuperación',
      },
    ],
  },
  {
    id: '06',
    idEntrenador: '03',
    idGrupo: '03',
    idMicrociclo: null,
    fecha: '05/11/2026',
    tipoSesion: 'Competencia',
    duracionMinutos: 120,
    observaciones: 'Simulacro de competencia interna.',
    calentamiento: '400m libre + 200m técnica',
    vueltaCalma: '300m suave',
    volumenPlanificado: 2500,
    volumenEjecutado: null,
    estado: 'Cancelada',
    series: [
      {
        id: '16',
        bloque: 'Calentamiento',
        drill: '400m libre + 200m técnica',
        ritmo: '1:50',
        reps: 6,
        metros: 100,
        descanso: 20,
        zona: 'Aeróbica',
      },
      {
        id: '17',
        bloque: 'Principal',
        drill: '4x100 competencia',
        ritmo: '1:20',
        reps: 4,
        metros: 100,
        descanso: 60,
        zona: 'Competencia',
      },
      {
        id: '18',
        bloque: 'Vuelta a la Calma',
        drill: '300m suave',
        ritmo: '2:05',
        reps: 3,
        metros: 100,
        descanso: 15,
        zona: 'Recuperación',
      },
    ],
  },
];

const sesionesSlice = createSlice({
  name: 'sesiones',
  initialState,
  reducers: {
    addSesion: {
      reducer(state, action) {
        state.unshift(action.payload);
      },
      prepare(datos) {
        return { payload: { id: nanoid(6), ...datos } };
      },
    },
    updateSesion(state, action) {
      const indice = state.findIndex((sesion) => sesion.id === action.payload.id);
      if (indice !== -1) {
        state[indice] = action.payload;
      }
    },
    deleteSesion(state, action) {
      return state.filter((sesion) => sesion.id !== action.payload);
    },
    completarSesion(state, action) {
      const indice = state.findIndex((sesion) => sesion.id === action.payload.id);
      if (indice !== -1) {
        state[indice].estado = 'Completada';
        state[indice].volumenEjecutado = action.payload.volumenEjecutado;
        state[indice].observacionesEjecucion = action.payload.observacionesEjecucion || '';
      }
    },
    iniciarSesion(state, action) {
      const sesion = state.find((s) => s.id === action.payload);
      if (sesion && sesion.estado === 'Planificada') {
        sesion.estado = 'Parcial';
      }
    },
  },
});

export const {
  addSesion,
  updateSesion,
  deleteSesion,
  completarSesion,
} = sesionesSlice.actions;
export default sesionesSlice.reducer;