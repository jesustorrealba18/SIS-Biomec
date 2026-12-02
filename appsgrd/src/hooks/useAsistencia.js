import { useEffect, useMemo, useRef, useState } from 'react';
import { Alert } from 'react-native';
import { useDispatch, useSelector } from 'react-redux';
import { registrarAsistencia } from '../store/slices/asistenciaSlice';
import { iniciarSesion } from '../store/slices/sesionesSlice';

export function useAsistencia(onIrAMarcas) {
  const dispatch = useDispatch();
  const sesiones = useSelector((state) => state.sesiones);
  const atletas = useSelector((state) => state.atletas);
  const registros = useSelector((state) => state.asistencia);

  const [idSesionActual, setIdSesionActual] = useState('');
  const [camaraActiva, setCamaraActiva] = useState(false);
  const [procesandoQR, setProcesandoQR] = useState(false);
  const [mensajeScan, setMensajeScan] = useState('Cámara apagada.');
  const [query, setQuery] = useState('');
  const [filtroEstado, setFiltroEstado] = useState('');
  const [modalJustificacion, setModalJustificacion] = useState({
    visible: false,
    atleta: null,
  });

  const sugerenciasMostradas = useRef({});

  const sesionSeleccionada = useMemo(
    () => sesiones.find((s) => s.id === idSesionActual) || null,
    [sesiones, idSesionActual]
  );

  const sesionHabilitada =
    sesionSeleccionada &&
    (sesionSeleccionada.estado === 'Parcial' || !sesionSeleccionada.estado);

  // Selección de sesión con validación de estado (Planificada -> Parcial)
  const seleccionarSesion = (nuevoId) => {
    setCamaraActiva(false);
    setMensajeScan('Cámara apagada.');

    if (!nuevoId) {
      setIdSesionActual('');
      return;
    }

    const sesion = sesiones.find((s) => s.id === nuevoId);
    if (!sesion) return;

    if (sesion.estado === 'Planificada') {
      Alert.alert(
        'Iniciar Sesión',
        'La sesión seleccionada está planificada. ¿Deseas iniciarla para tomar asistencia?',
        [
          {
            text: 'Cancelar',
            style: 'cancel',
            onPress: () => setIdSesionActual(''),
          },
          {
            text: 'Sí, iniciar',
            onPress: () => {
              dispatch(iniciarSesion(nuevoId));
              setIdSesionActual(nuevoId);
              Alert.alert('Iniciada', 'Sesión iniciada en modo Parcial.');
            },
          },
        ]
      );
      return;
    }

    if (sesion.estado === 'Completada' || sesion.estado === 'Cancelada') {
      Alert.alert(
        'Estado no válido',
        `La sesión está ${sesion.estado}. No se puede registrar asistencia.`
      );
      setIdSesionActual('');
      return;
    }

    setIdSesionActual(nuevoId);
  };

  // Lista base de atletas activos cruzada con sus registros de asistencia en la sesión
  const listaConvocados = useMemo(() => {
    if (!sesionHabilitada) return [];

    const activos = atletas.filter((a) => a.estado === 'Activo' || !a.estado);
    return activos.map((atleta) => {
      const reg = registros.find(
        (r) => r.idSesion === idSesionActual && r.idAtleta === atleta.id
      );
      return {
        ...atleta,
        nombreCompleto: `${atleta.nombres} ${atleta.apellidos}`,
        estadoAsistencia: reg?.estado || 'Pendiente',
        tipoRegistro: reg?.tipo || null,
        justificacion: reg?.justificacion || '',
        horaRegistro: reg?.horaRegistro || '',
        esInmutableQR: reg?.tipo === 'QR' && reg?.estado === 'Presente',
      };
    });
  }, [atletas, registros, idSesionActual, sesionHabilitada]);

  // Filtrado por texto y estado
  const convocadosFiltrados = useMemo(() => {
    const txt = query.trim().toLowerCase();
    return listaConvocados.filter((item) => {
      if (filtroEstado && item.estadoAsistencia !== filtroEstado) return false;
      if (
        txt &&
        !item.nombreCompleto.toLowerCase().includes(txt) &&
        !String(item.cedula || '').toLowerCase().includes(txt) &&
        !String(item.categoria || '').toLowerCase().includes(txt)
      ) {
        return false;
      }
      return true;
    });
  }, [listaConvocados, query, filtroEstado]);

  // Estadísticas en tiempo real
  const estadisticas = useMemo(() => {
    const total = listaConvocados.length;
    const presentes = listaConvocados.filter((a) => a.estadoAsistencia === 'Presente').length;
    const ausentes = listaConvocados.filter(
      (a) => a.estadoAsistencia === 'Ausente' || a.estadoAsistencia === 'Justificado'
    ).length;
    return { total, presentes, ausentes };
  }, [listaConvocados]);

  // Atajo  a Marcas cuando se evalúa al 100 % de los convocados
  useEffect(() => {
    if (!idSesionActual || !sesionHabilitada || estadisticas.total === 0) return;

    const evaluados = estadisticas.presentes + estadisticas.ausentes;
    if (evaluados === estadisticas.total && !sugerenciasMostradas.current[idSesionActual]) {
      sugerenciasMostradas.current[idSesionActual] = true;
      Alert.alert(
        '¡Lista Completada!',
        'La asistencia de este entrenamiento ha sido registrada al 100%. ¿Deseas ir ahora a registrar los tiempos de los atletas?',
        [
          { text: 'No, más tarde', style: 'cancel' },
          {
            text: 'Sí, registrar marcas',
            onPress: () => onIrAMarcas?.(idSesionActual),
          },
        ]
      );
    }
  }, [idSesionActual, sesionHabilitada, estadisticas, onIrAMarcas]);

  // Control del Escáner QR
  const toggleCamara = () => {
    if (!sesionHabilitada) {
      Alert.alert(
        'Falta Información',
        'Debe seleccionar una sesión de entrenamiento activa antes de activar el escáner.'
      );
      return;
    }
    setCamaraActiva((prev) => {
      const siguiente = !prev;
      setMensajeScan(
        siguiente ? 'Apunte el QR del atleta a la cámara...' : 'Cámara apagada.'
      );
      return siguiente;
    });
  };

  // Procesamiento de token QR (acepta ID, cédula o formato "QR-a1")
  const procesarTokenQR = (tokenCrudo) => {
    if (!sesionHabilitada || procesandoQR) return;
    const limpio = String(tokenCrudo || '').trim().replace(/^QR-/i, '').toLowerCase();
    if (!limpio) return;

    setProcesandoQR(true);
    setMensajeScan('Procesando token...');

    const atleta = listaConvocados.find(
      (a) =>
        a.id.toLowerCase() === limpio ||
        String(a.cedula || '').toLowerCase() === limpio
    );

    if (!atleta) {
      Alert.alert('Token inválido', 'El código QR no pertenece a un atleta convocado.');
    } else if (atleta.esInmutableQR) {
      Alert.alert('Ya registrado', `${atleta.nombreCompleto} ya validó su asistencia por QR.`);
    } else {
      dispatch(
        registrarAsistencia({
          idSesion: idSesionActual,
          idAtleta: atleta.id,
          estado: 'Presente',
          tipo: 'QR',
          justificacion: 'Validado mediante escáner QR',
        })
      );
      Alert.alert('Asistencia QR', `Asistencia registrada: ${atleta.nombreCompleto}`);
    }

    setTimeout(() => {
      setProcesandoQR(false);
      setMensajeScan('Apunte el QR del atleta a la cámara...');
    }, 1200);
  };

  // Acciones manuales con confirmación 
  const solicitarAccionManual = (atleta, nuevoEstado) => {
    if (!sesionHabilitada || atleta.esInmutableQR) return;

    const etiqueta = nuevoEstado === 'Ausente' ? 'FALTA' : nuevoEstado.toUpperCase();
    Alert.alert(
      `¿Registrar ${etiqueta}?`,
      `Atleta seleccionado: ${atleta.nombreCompleto}`,
      [
        { text: 'Cancelar', style: 'cancel' },
        {
          text: 'Confirmar',
          onPress: () => {
            if (nuevoEstado === 'Justificado') {
              setModalJustificacion({ visible: true, atleta });
              return;
            }
            dispatch(
              registrarAsistencia({
                idSesion: idSesionActual,
                idAtleta: atleta.id,
                estado: nuevoEstado,
                tipo: 'Manual',
                justificacion: 'Asistencia validada manualmente',
              })
            );
          },
        },
      ]
    );
  };

  const confirmarJustificacion = (motivo) => {
    const atleta = modalJustificacion.atleta;
    if (!atleta) return;
    dispatch(
      registrarAsistencia({
        idSesion: idSesionActual,
        idAtleta: atleta.id,
        estado: 'Justificado',
        tipo: 'Manual',
        justificacion: motivo.trim(),
      })
    );
    setModalJustificacion({ visible: false, atleta: null });
  };

  const opcionesSesiones = useMemo(
    () => [
      { label: 'Seleccione una sesión activa...', value: '' },
      ...sesiones.map((s) => ({
        label: `${s.tipoSesion} · ${s.fecha} (${s.estado || 'Parcial'})`,
        value: s.id,
      })),
    ],
    [sesiones]
  );

  return {
    idSesionActual,
    sesionHabilitada,
    opcionesSesiones,
    seleccionarSesion,
    camaraActiva,
    procesandoQR,
    mensajeScan,
    toggleCamara,
    procesarTokenQR,
    listaConvocados,
    convocadosFiltrados,
    estadisticas,
    query,
    setQuery,
    filtroEstado,
    setFiltroEstado,
    solicitarAccionManual,
    modalJustificacion,
    cerrarModalJustificacion: () => setModalJustificacion({ visible: false, atleta: null }),
    confirmarJustificacion,
  };
}