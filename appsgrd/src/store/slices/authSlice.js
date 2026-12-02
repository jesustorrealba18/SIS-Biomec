import { createSlice } from '@reduxjs/toolkit';
import { USUARIOS_SEED } from '../../config/usuariosSeed';

const initialState = {
  usuarios: USUARIOS_SEED,
  usuarioActual: null,
  autenticado: false,
  ultimoUsuarioId: null,
  cargando: false,
  error: null,
};

const authSlice = createSlice({
  name: 'auth',
  initialState,
  reducers: {
    loginIntent(state) {
      state.cargando = true;
      state.error = null;
    },
    loginExitoso(state, action) {
      state.cargando = false;
      state.autenticado = true;
      state.usuarioActual = action.payload;
      state.ultimoUsuarioId = action.payload.id;
      state.error = null;
    },
    loginFallido(state, action) {
      state.cargando = false;
      state.error = action.payload;
    },
    logout(state) {
      state.autenticado = false;
      state.usuarioActual = null;
      state.error = null;
    },
    registrarUsuario(state, action) {
      state.usuarios.push(action.payload);
    },
    actualizarPerfil(state, action) {
      const { id, ...cambios } = action.payload;
      const idx = state.usuarios.findIndex((u) => u.id === id);
      if (idx !== -1) {
        state.usuarios[idx] = { ...state.usuarios[idx], ...cambios };
      }
      if (state.usuarioActual?.id === id) {
        state.usuarioActual = { ...state.usuarioActual, ...cambios };
      }
    },
    cambiarPassword(state, action) {
      const { id, nuevaPassword } = action.payload;
      const idx = state.usuarios.findIndex((u) => u.id === id);
      if (idx !== -1) {
        state.usuarios[idx].password = nuevaPassword;
      }
    },
    limpiarError(state) {
      state.error = null;
    },
  },
});

export const {
  loginIntent,
  loginExitoso,
  loginFallido,
  logout,
  registrarUsuario,
  actualizarPerfil,
  cambiarPassword,
  limpiarError,
} = authSlice.actions;

export default authSlice.reducer;

export const selectUsuarioActual = (state) => state.auth.usuarioActual;
export const selectAutenticado = (state) => state.auth.autenticado;
export const selectAuthError = (state) => state.auth.error;
export const selectUsuarios = (state) => state.auth.usuarios;
export const selectCargando = (state) => state.auth.cargando;
export const selectUltimoUsuarioId = (state) => state.auth.ultimoUsuarioId;
export const selectCronoMode = (state) =>
  state.auth.usuarioActual?.configuracion?.cronoMode || 'manual';