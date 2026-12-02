import { configureStore } from '@reduxjs/toolkit';
import atletasReducer from './slices/atletasSlice';
import observacionesReducer from './slices/observacionesSlice';
import sesionesReducer from './slices/sesionesSlice';
import gruposReducer from './slices/gruposSlice';
import entrenadoresReducer from './slices/entrenadoresSlice';
import microciclosReducer from './slices/microciclosSlice';
import marcasReducer from './slices/marcasSlice';
import asistenciaReducer from './slices/asistenciaSlice';
import authReducer from './slices/authSlice';

export const store = configureStore({
  reducer: {
    auth: authReducer,
    atletas: atletasReducer,
    observaciones: observacionesReducer,
    sesiones: sesionesReducer,
    grupos: gruposReducer,
    entrenadores: entrenadoresReducer,
    microciclos: microciclosReducer,
    marcas: marcasReducer,
    asistencia: asistenciaReducer,
  },
});