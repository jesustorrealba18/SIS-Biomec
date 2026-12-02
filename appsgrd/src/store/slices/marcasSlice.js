import { createSlice, nanoid } from '@reduxjs/toolkit';
import { calcularSwolf } from '../../utils/tiempos';


function recalcularPBs(lista) {
  const mejores = {};
  lista.forEach((m) => {
    const clave = `${m.idAtleta}_${m.estilo}_${m.distanciaM}_${m.tipoPiscina}`;
    if (mejores[clave] === undefined || m.tiempoFinalSeg < mejores[clave]) {
      mejores[clave] = m.tiempoFinalSeg;
    }
  });

  
  const yaMarcado = {};
  return lista.map((m) => {
    const clave = `${m.idAtleta}_${m.estilo}_${m.distanciaM}_${m.tipoPiscina}`;
    const esMejorTiempo = m.tiempoFinalSeg === mejores[clave];
    const esPrimero = !yaMarcado[clave];
    if (esMejorTiempo && esPrimero) yaMarcado[clave] = true;
    return { ...m, esPb: esMejorTiempo && esPrimero };
  });
}

const datosIniciales = [
  {
    id: 'mk1',
    idAtleta: 'a1',
    idSesion: '',
    idEvento: 'ev1',
    contextoNombre: 'Campeonato Nacional Juvenil',
    nivelEvento: 'Competencia Nacional',
    fecha: '12/11/2026',
    estilo: 'Libre',
    distanciaM: '100',
    tipoPiscina: '50m',
    tiempoReaccionSeg: 0.68,
    brazadasPorLargo: 34,
    tiempoFinalSeg: 59.40,
    swolf: 64,
    esPb: true,
    observaciones: 'Excelente salida y cierre en los últimos 25m.',
    splits: [
      { distanciaParcialM: 25, tiempoParcialSeg: 13.80, tiempoVirajeSeg: null },
      { distanciaParcialM: 50, tiempoParcialSeg: 14.90, tiempoVirajeSeg: 0.72 },
      { distanciaParcialM: 75, tiempoParcialSeg: 15.20, tiempoVirajeSeg: null },
      { distanciaParcialM: 100, tiempoParcialSeg: 15.50, tiempoVirajeSeg: null },
    ],
  },
  {
    id: 'mk2',
    idAtleta: 'a1',
    idSesion: '01',
    idEvento: '',
    contextoNombre: 'Sesión Resistencia · 12/11/2026',
    nivelEvento: 'Entrenamiento',
    fecha: '10/11/2026',
    estilo: 'Libre',
    distanciaM: '100',
    tipoPiscina: '50m',
    tiempoReaccionSeg: 0.74,
    brazadasPorLargo: 36,
    tiempoFinalSeg: 61.10,
    swolf: 67,
    esPb: false,
    observaciones: 'Control interno en bloque principal.',
    splits: [
      { distanciaParcialM: 25, tiempoParcialSeg: 14.20, tiempoVirajeSeg: null },
      { distanciaParcialM: 50, tiempoParcialSeg: 15.30, tiempoVirajeSeg: 0.80 },
      { distanciaParcialM: 75, tiempoParcialSeg: 15.70, tiempoVirajeSeg: null },
      { distanciaParcialM: 100, tiempoParcialSeg: 15.90, tiempoVirajeSeg: null },
    ],
  },
  {
    id: 'mk3',
    idAtleta: 'a2',
    idSesion: '02',
    idEvento: '',
    contextoNombre: 'Sesión Velocidad · 14/11/2026',
    nivelEvento: 'Entrenamiento',
    fecha: '14/11/2026',
    estilo: 'Mariposa',
    distanciaM: '50',
    tipoPiscina: '25m',
    tiempoReaccionSeg: 0.65,
    brazadasPorLargo: 16,
    tiempoFinalSeg: 28.95,
    swolf: 30,
    esPb: true,
    observaciones: 'Buena frecuencia de brazada en piscina corta.',
    splits: [
      { distanciaParcialM: 25, tiempoParcialSeg: 13.95, tiempoVirajeSeg: 0.69 },
      { distanciaParcialM: 50, tiempoParcialSeg: 15.00, tiempoVirajeSeg: null },
    ],
  },
  {
    id: 'mk4',
    idAtleta: 'a4',
    idSesion: '',
    idEvento: 'ev2',
    contextoNombre: 'Copa Regional Aragua',
    nivelEvento: 'Competencia Regional',
    fecha: '08/11/2026',
    estilo: 'Espalda',
    distanciaM: '50',
    tipoPiscina: '25m',
    tiempoReaccionSeg: 0.71,
    brazadasPorLargo: 18,
    tiempoFinalSeg: 33.40,
    swolf: 35,
    esPb: true,
    observaciones: 'Viraje limpio sin pérdida de impulso.',
    splits: [
      { distanciaParcialM: 25, tiempoParcialSeg: 16.20, tiempoVirajeSeg: 0.75 },
      { distanciaParcialM: 50, tiempoParcialSeg: 17.20, tiempoVirajeSeg: null },
    ],
  },
];

const marcasSlice = createSlice({
  name: 'marcas',
  initialState: recalcularPBs(datosIniciales),
  reducers: {
    addMarca: {
      reducer(state, action) {
        const nuevaLista = [action.payload, ...state];
        return recalcularPBs(nuevaLista);
      },
      prepare(datos) {
        const swolf = calcularSwolf(
          datos.tiempoFinalSeg,
          datos.distanciaM,
          datos.tipoPiscina,
          datos.brazadasPorLargo
        );
        return {
          payload: {
            id: nanoid(6),
            swolf,
            esPb: false,
            ...datos,
          },
        };
      },
    },
    updateMarca(state, action) {
      const swolf = calcularSwolf(
        action.payload.tiempoFinalSeg,
        action.payload.distanciaM,
        action.payload.tipoPiscina,
        action.payload.brazadasPorLargo
      );
      const actualizada = state.map((m) =>
        m.id === action.payload.id ? { ...action.payload, swolf } : m
      );
      return recalcularPBs(actualizada);
    },
    deleteMarca(state, action) {
      const filtrada = state.filter((m) => m.id !== action.payload);
      return recalcularPBs(filtrada);
    },
  },
});

export const { addMarca, updateMarca, deleteMarca } = marcasSlice.actions;
export default marcasSlice.reducer;