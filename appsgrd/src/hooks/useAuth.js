import { useCallback } from 'react';
import { useDispatch, useSelector } from 'react-redux';
import {
  loginIntent,
  loginExitoso,
  loginFallido,
  logout as logoutAction,
  registrarUsuario,
  actualizarPerfil as actualizarPerfilAction,
  cambiarPassword as cambiarPasswordAction,
  limpiarError,
  selectUsuarioActual,
  selectAutenticado,
  selectAuthError,
  selectUsuarios,
  selectUltimoUsuarioId,
  selectCronoMode,
} from '../store/slices/authSlice';

export function useAuth() {
  const dispatch = useDispatch();
  const usuarioActual = useSelector(selectUsuarioActual);
  const autenticado = useSelector(selectAutenticado);
  const error = useSelector(selectAuthError);
  const usuarios = useSelector(selectUsuarios);
  const ultimoUsuarioId = useSelector(selectUltimoUsuarioId);
  const cronoMode = useSelector(selectCronoMode);

  const login = useCallback(
    ({ usuario, password }) => {
      dispatch(loginIntent());
      const term = usuario.trim().toLowerCase();
      const encontrado = usuarios.find(
        (u) =>
          (u.usuario.toLowerCase() === term || u.email.toLowerCase() === term) &&
          u.password === password
      );
      if (!encontrado) {
        dispatch(loginFallido('Usuario o contraseña incorrectos.'));
        return { ok: false, mensaje: 'Usuario o contraseña incorrectos.' };
      }
      const { password: _pw, ...sinPass } = encontrado;
      dispatch(loginExitoso(sinPass));
      return { ok: true, usuario: sinPass };
    },
    [dispatch, usuarios]
  );

  const loginBiometrico = useCallback(async () => {
    await new Promise((resolve) => setTimeout(resolve, 1000));
    const candidato =
      usuarios.find((u) => u.id === ultimoUsuarioId && u.configuracion?.biometria) ||
      usuarios.find((u) => u.configuracion?.biometria);

    if (!candidato) {
      return {
        ok: false,
        mensaje: 'No hay usuario con acceso biométrico configurado.',
      };
    }
    const { password: _pw, ...sinPass } = candidato;
    dispatch(loginExitoso(sinPass));
    return { ok: true, usuario: sinPass };
  }, [dispatch, usuarios, ultimoUsuarioId]);

  const registrar = useCallback(
    (datos) => {
      const nuevo = {
        id: `u${Date.now()}`,
        ...datos,
        rol: datos.rol || 'Entrenador',
        fechaRegistro: new Date().toISOString().slice(0, 10),
        avatarIniciales:
          `${datos.nombres?.[0] || ''}${datos.apellidos?.[0] || ''}`.toUpperCase(),
        configuracion: { notificaciones: true, biometria: false, cronoMode: 'manual' },
      };
      dispatch(registrarUsuario(nuevo));
      const { password: _pw, ...sinPass } = nuevo;
      dispatch(loginExitoso(sinPass));
      return { ok: true, usuario: sinPass };
    },
    [dispatch]
  );

  const cerrarSesion = useCallback(() => {
    dispatch(logoutAction());
  }, [dispatch]);

  const editarPerfil = useCallback(
    (cambios) => {
      if (!usuarioActual) return { ok: false };
      dispatch(actualizarPerfilAction({ id: usuarioActual.id, ...cambios }));
      return { ok: true };
    },
    [dispatch, usuarioActual]
  );

  const actualizarConfiguracion = useCallback(
    (nuevaConfig) => {
      if (!usuarioActual) return;
      dispatch(
        actualizarPerfilAction({
          id: usuarioActual.id,
          configuracion: { ...usuarioActual.configuracion, ...nuevaConfig },
        })
      );
    },
    [dispatch, usuarioActual]
  );

  const actualizarClave = useCallback(
    (actual, nueva) => {
      if (!usuarioActual) return { ok: false, mensaje: 'No hay sesión activa.' };
      const registroReal = usuarios.find((u) => u.id === usuarioActual.id);
      if (!registroReal || registroReal.password !== actual) {
        return { ok: false, mensaje: 'La contraseña actual no es correcta.' };
      }
      if (actual === nueva) {
        return { ok: false, mensaje: 'La nueva contraseña debe ser diferente a la actual.' };
      }
      dispatch(cambiarPasswordAction({ id: usuarioActual.id, nuevaPassword: nueva }));
      return { ok: true, mensaje: 'Contraseña actualizada correctamente.' };
    },
    [dispatch, usuarioActual, usuarios]
  );

  const limpiar = useCallback(() => dispatch(limpiarError()), [dispatch]);

  return {
    usuarioActual,
    autenticado,
    error,
    cronoMode,
    login,
    loginBiometrico,
    registrar,
    cerrarSesion,
    editarPerfil,
    actualizarConfiguracion,
    actualizarClave,
    limpiarError: limpiar,
    hayBiometriaDisponible: usuarios.some((u) => u.configuracion?.biometria),
  };
}