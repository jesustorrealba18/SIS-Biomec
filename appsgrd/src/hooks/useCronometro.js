import { useCallback, useEffect, useRef, useState } from 'react';

const redondearCent = (seg) => Math.round(seg * 100) / 100;

export function useCronometro(distanciaTotalM = 0, onCompletar) {
  const totalTramos = distanciaTotalM > 0 ? Math.floor(distanciaTotalM / 25) : 0;

  const [estado, setEstado] = useState('idle'); // 'idle' | 'running' | 'stopped'
  const [segundosTranscurridos, setSegundosTranscurridos] = useState(0);
  const [parciales, setParciales] = useState([]);

  const inicioRef = useRef(null);
  const acumuladoRef = useRef(0);
  const intervaloRef = useRef(null);

  const limpiarIntervalo = useCallback(() => {
    if (intervaloRef.current) {
      clearInterval(intervaloRef.current);
      intervaloRef.current = null;
    }
  }, []);

  useEffect(() => limpiarIntervalo, [limpiarIntervalo]);

  const obtenerSegundosReales = useCallback(() => {
    if (!inicioRef.current) return acumuladoRef.current;
    return acumuladoRef.current + (Date.now() - inicioRef.current) / 1000;
  }, []);

  const iniciar = useCallback(() => {
    if (estado === 'running') return;
    if (estado === 'stopped') {
      acumuladoRef.current = 0;
      setSegundosTranscurridos(0);
      setParciales([]);
    }
    inicioRef.current = Date.now();
    setEstado('running');

    limpiarIntervalo();
    intervaloRef.current = setInterval(() => {
      setSegundosTranscurridos(obtenerSegundosReales());
    }, 45);
  }, [estado, limpiarIntervalo, obtenerSegundosReales]);

  const finalizarToma = useCallback(
    (tiempoExactoSeg, listaParciales) => {
      limpiarIntervalo();
      inicioRef.current = null;
      const tiempoFinalSeg = redondearCent(tiempoExactoSeg);
      acumuladoRef.current = tiempoFinalSeg;
      setSegundosTranscurridos(tiempoFinalSeg);
      setParciales(listaParciales);
      setEstado('stopped');

      onCompletar?.({ tiempoFinalSeg, parciales: listaParciales });
    },
    [limpiarIntervalo, onCompletar]
  );

  const registrarParcial = useCallback(() => {
    if (estado !== 'running') return;

    const ahoraSeg = obtenerSegundosReales();
    const sumaPrevia = parciales.reduce((acc, p) => acc + p.tiempoParcialSeg, 0);
    const numeroTramo = parciales.length + 1;
    const esUltimoTramo = totalTramos > 0 && numeroTramo >= totalTramos;

    const tiempoFinalRedondeado = redondearCent(ahoraSeg);
    const tramoSeg = esUltimoTramo
      ? redondearCent(Math.max(0.01, tiempoFinalRedondeado - sumaPrevia))
      : redondearCent(Math.max(0.01, ahoraSeg - sumaPrevia));

    const nuevoParcial = {
      distanciaParcialM: numeroTramo * 25,
      tiempoParcialSeg: tramoSeg,
    };
    const nuevosParciales = [...parciales, nuevoParcial];

    if (esUltimoTramo) {
      finalizarToma(tiempoFinalRedondeado, nuevosParciales);
    } else {
      setParciales(nuevosParciales);
    }
  }, [estado, obtenerSegundosReales, parciales, totalTramos, finalizarToma]);

  const detener = useCallback(() => {
    if (estado !== 'running') return;
    const ahoraSeg = obtenerSegundosReales();
    finalizarToma(ahoraSeg, parciales);
  }, [estado, obtenerSegundosReales, finalizarToma, parciales]);

  const reiniciar = useCallback(() => {
    limpiarIntervalo();
    inicioRef.current = null;
    acumuladoRef.current = 0;
    setSegundosTranscurridos(0);
    setParciales([]);
    setEstado('idle');
  }, [limpiarIntervalo]);

  const tramoActual = parciales.length + 1;
  const faltaUltimoTramo = totalTramos > 0 && tramoActual === totalTramos;

  return {
    estado,
    segundosTranscurridos,
    parciales,
    totalTramos,
    tramoActual,
    faltaUltimoTramo,
    iniciar,
    registrarParcial,
    detener,
    reiniciar,
  };
}