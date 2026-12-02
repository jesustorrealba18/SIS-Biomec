import { createSlice, nanoid } from '@reduxjs/toolkit';

const datosIniciales = [
  {
    id: 'as1',
    idSesion: '02',
    idAtleta: 'a1',
    estado: 'Presente',
    tipo: 'QR',
    justificacion: 'Validado mediante escáner QR',
    horaRegistro: '08:02 AM',
  },
  {
    id: 'as2',
    idSesion: '02',
    idAtleta: 'a2',
    estado: 'Justificado',
    tipo: 'Manual',
    justificacion: 'Consulta odontológica programada',
    horaRegistro: '08:05 AM',
  },
];

const asistenciaSlice = createSlice({
  name: 'asistencia',
  initialState: datosIniciales,
  reducers: {
    registrarAsistencia(state, action) {
      const { idSesion, idAtleta, estado, tipo, justificacion } = action.payload;
      const existente = state.find(
        (r) => r.idSesion === idSesion && r.idAtleta === idAtleta
      );

      // Regla de inmutabilidad: si ya entró por QR como Presente, no se sobrescribe
      if (existente && existente.tipo === 'QR' && existente.estado === 'Presente') {
        return;
      }

      const horaRegistro = new Date().toLocaleTimeString([], {
        hour: '2-digit',
        minute: '2-digit',
      });

      if (existente) {
        existente.estado = estado;
        existente.tipo = tipo;
        existente.justificacion = justificacion || 'Asistencia validada manualmente';
        existente.horaRegistro = horaRegistro;
      } else {
        state.push({
          id: nanoid(6),
          idSesion,
          idAtleta,
          estado,
          tipo,
          justificacion: justificacion || 'Asistencia validada manualmente',
          horaRegistro,
        });
      }
    },
  },
});

export const { registrarAsistencia } = asistenciaSlice.actions;
export default asistenciaSlice.reducer;