import { createSlice, nanoid } from '@reduxjs/toolkit';

const initialState = [
  { id: '01', nombre: 'Grupo Infantil A', categoria: 'Infantil A', idEntrenador: '01' },
  { id: '02', nombre: 'Grupo Juvenil A', categoria: 'Juvenil A', idEntrenador: '02' },
  { id: '03', nombre: 'Grupo Absoluta', categoria: 'Absoluta', idEntrenador: '01' },
];

const gruposSlice = createSlice({
  name: 'grupos',
  initialState,
  reducers: {
    addGrupo: {
      reducer(state, action) {
        state.push(action.payload);
      },
      prepare(datos) {
        return { payload: { id: nanoid(6), ...datos } };
      },
    },
  },
});

export const { addGrupo } = gruposSlice.actions;
export default gruposSlice.reducer;