import { createSlice, nanoid } from '@reduxjs/toolkit';

const initialState = [
  { id: 'm1', nombre: 'Microciclo 1 - Base', idMacrociclo: 'M1' },
  { id: 'm2', nombre: 'Microciclo 2 - Desarrollo', idMacrociclo: 'M1' },
  { id: 'm3', nombre: 'Microciclo 3 - Pico', idMacrociclo: 'M2' },
];

const microciclosSlice = createSlice({
  name: 'microciclos',
  initialState,
  reducers: {
    addMicrociclo: {
      reducer(state, action) {
        state.push(action.payload);
      },
      prepare(datos) {
        return { payload: { id: nanoid(6), ...datos } };
      },
    },
  },
});

export const { addMicrociclo } = microciclosSlice.actions;
export default microciclosSlice.reducer;