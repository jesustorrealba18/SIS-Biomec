import { createSlice, nanoid } from '@reduxjs/toolkit';

const initialState = [
  { id: '01', nombres: 'Pedro', apellidos: 'Gómez', especialidad: 'Resistencia' },
  { id: '02', nombres: 'Laura', apellidos: 'Martínez', especialidad: 'Velocidad' },
  { id: '03', nombres: 'Jorge', apellidos: 'Rivas', especialidad: 'Fuerza' },
];

const entrenadoresSlice = createSlice({
  name: 'entrenadores',
  initialState,
  reducers: {
    addEntrenador: {
      reducer(state, action) {
        state.push(action.payload);
      },
      prepare(datos) {
        return { payload: { id: nanoid(6), ...datos } };
      },
    },
  },
});

export const { addEntrenador } = entrenadoresSlice.actions;
export default entrenadoresSlice.reducer;