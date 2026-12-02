import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Alert } from 'react-native';
import { useDispatch, useSelector } from 'react-redux';
import { useFieldArray, useForm } from 'react-hook-form';
import { addMarca, updateMarca } from '../store/slices/marcasSlice';
import { EVENTOS_DEMO } from '../config/catalogos';
import { convertirTiempoASegundos, formatearTiempoDesdeSegundos } from '../utils/tiempos';
import { validarTiempoFinal } from '../utils/validaciones';

let capturaLivePendiente = null;

export function setCapturaLivePendiente(data) {
  capturaLivePendiente = data;
}

export function consumirCapturaLivePendiente() {
  const data = capturaLivePendiente;
  capturaLivePendiente = null;
  return data;
}

const INICIAL = {
  idSesion: '',
  idEvento: '',
  idAtleta: '',
  fecha: '',
  estilo: '',
  distanciaM: '',
  tipoPiscina: '50m',
  tiempoReaccionSeg: '',
  brazadasPorLargo: '',
  tiempoFinalHumano: '',
  observaciones: '',
  splits: [],
};

export function useMarcaForm(idEdicion, onSuccess, idSesionInicial = '') {
  const dispatch = useDispatch();
  const marcas = useSelector((state) => state.marcas);
  const atletas = useSelector((state) => state.atletas);
  const sesiones = useSelector((state) => state.sesiones);
  const cronoMode = useSelector(
    (state) => state.auth?.usuarioActual?.configuracion?.cronoMode || 'manual'
  );

  const esEdicion = Boolean(idEdicion);
  const marca = useMemo(() => marcas.find((m) => m.id === idEdicion), [marcas, idEdicion]);

  const registroLiveSelladoRef = useRef(null);
  const [bloqueadoPorLive, setBloqueadoPorLive] = useState(false);

  const defaults = useMemo(() => {
    if (!marca) return { ...INICIAL, idSesion: idSesionInicial || '' };
    return {
      ...marca,
      tiempoReaccionSeg: marca.tiempoReaccionSeg
        ? Number(marca.tiempoReaccionSeg).toFixed(2)
        : '',
      brazadasPorLargo: marca.brazadasPorLargo ? String(marca.brazadasPorLargo) : '',
      tiempoFinalHumano: formatearTiempoDesdeSegundos(marca.tiempoFinalSeg),
      splits: (marca.splits || []).map((s) => ({
        distanciaParcialM: s.distanciaParcialM,
        tiempoParcialSeg: s.tiempoParcialSeg ? Number(s.tiempoParcialSeg).toFixed(2) : '',
        tiempoVirajeSeg: s.tiempoVirajeSeg ? Number(s.tiempoVirajeSeg).toFixed(2) : '',
      })),
    };
  }, [marca, idSesionInicial]);

  const form = useForm({
    defaultValues: defaults,
    mode: 'onChange',
    reValidateMode: 'onChange',
  });

  const {
    control,
    watch,
    setValue,
    getValues,
    reset,
    trigger,
    clearErrors,
    handleSubmit,
    formState: { errors },
  } = form;
  const { fields: splitsFields, replace } = useFieldArray({ control, name: 'splits' });

  const inicializadoRef = useRef(false);
  const ultimoIdRef = useRef(idEdicion);

  useEffect(() => {
    if (!inicializadoRef.current || ultimoIdRef.current !== idEdicion) {
      reset(defaults);
      registroLiveSelladoRef.current = null;
      setBloqueadoPorLive(false);
      inicializadoRef.current = true;
      ultimoIdRef.current = idEdicion;
    }
  }, [idEdicion, defaults, reset]);

  const [idSesion, idEvento, idAtleta, distanciaM, tipoPiscina, tiempoFinalHumano, splits] =
    watch([
      'idSesion',
      'idEvento',
      'idAtleta',
      'distanciaM',
      'tipoPiscina',
      'tiempoFinalHumano',
      'splits',
    ]);

  const tamanoPiscina = tipoPiscina === '25m' ? 25 : 50;
  const distanciaNum = parseInt(distanciaM, 10) || 0;

  useEffect(() => {
    if (idSesion) {
      setValue('idEvento', '', { shouldValidate: false });
      clearErrors('idEvento');
      const sesionObj = sesiones.find((s) => s.id === idSesion);
      if (sesionObj?.fecha) {
        setValue('fecha', sesionObj.fecha, { shouldValidate: true });
        clearErrors('fecha');
      }
    }
  }, [idSesion, sesiones, setValue, clearErrors]);

  useEffect(() => {
    if (idEvento) {
      setValue('idSesion', '', { shouldValidate: false });
      clearErrors('idSesion');
    }
  }, [idEvento, setValue, clearErrors]);

  useEffect(() => {
    if (!bloqueadoPorLive && getValues('tiempoFinalHumano')) {
      trigger('tiempoFinalHumano');
    }
  }, [distanciaM, bloqueadoPorLive, getValues, trigger]);

  useEffect(() => {
    if (bloqueadoPorLive || !splits || splits.length === 0) return;
    splits.forEach((s, idx) => {
      const esPared =
        s.distanciaParcialM % tamanoPiscina === 0 && s.distanciaParcialM < distanciaNum;
      if (!esPared && s.tiempoVirajeSeg) {
        setValue(`splits.${idx}.tiempoVirajeSeg`, '');
      }
    });
  }, [tamanoPiscina, distanciaNum, bloqueadoPorLive, splits, setValue]);

  const generarTramos = () => {
    if (bloqueadoPorLive) return;
    const dist = parseInt(distanciaM, 10);
    if (!dist) return Alert.alert('Falta distancia', 'Seleccione primero la distancia total.');
    clearErrors('splits');
    replace(
      Array.from({ length: dist / 25 }, (_, i) => ({
        distanciaParcialM: (i + 1) * 25,
        tiempoParcialSeg: '',
        tiempoVirajeSeg: '',
      }))
    );
  };

  const coherencia = useMemo(() => {
    const total = convertirTiempoASegundos(tiempoFinalHumano);
    const llenos = (splits || []).filter((s) => String(s.tiempoParcialSeg || '').trim() !== '');
    if (total <= 0 || llenos.length === 0) return { estado: 'neutral', suma: 0, total };
    const suma = llenos.reduce(
      (acc, s) => acc + convertirTiempoASegundos(s.tiempoParcialSeg),
      0
    );
    return { estado: Math.abs(total - suma) > 0.015 ? 'error' : 'ok', suma, total };
  }, [tiempoFinalHumano, splits]);

  const validateTiempoFinalDinamico = useCallback(
    (valor) =>
      validarTiempoFinal(valor, getValues('distanciaM'), Boolean(registroLiveSelladoRef.current)),
    [getValues]
  );

  const validarYAbrirCrono = async (onOpenLive) => {
    const datos = getValues();
    if (!datos.idSesion && !datos.idEvento) {
      return Alert.alert(
        'Contexto requerido',
        'Seleccione una Sesión o un Evento antes de iniciar el cronómetro.'
      );
    }
    const valido = await trigger(['idAtleta', 'fecha', 'estilo', 'distanciaM', 'tipoPiscina']);
    if (!valido) {
      return Alert.alert(
        'Datos incompletos',
        'Complete atleta, fecha, estilo, distancia y piscina antes de cronometrar.'
      );
    }

    const atletaObj = atletas.find((a) => a.id === datos.idAtleta);
    const datosCompetidor = {
      idSesion: datos.idSesion || '',
      idEvento: datos.idEvento || '',
      idAtleta: datos.idAtleta,
      fecha: datos.fecha,
      estilo: datos.estilo,
      distanciaM: String(datos.distanciaM),
      tipoPiscina: datos.tipoPiscina,
      brazadasPorLargo: datos.brazadasPorLargo || '',
      observaciones: datos.observaciones || '',
    };

    onOpenLive({
      idAtleta: datos.idAtleta,
      atletaNombre: atletaObj ? `${atletaObj.nombres} ${atletaObj.apellidos}` : 'Atleta',
      estilo: datos.estilo,
      distanciaM: parseInt(datos.distanciaM, 10),
      tipoPiscina: datos.tipoPiscina,
      datosCompetidor,
    });
  };

  const aplicarResultadoLive = useCallback(
    (liveResult, datosCompetidor = null) => {
      if (!liveResult) return;

      // Restaura los datos del competidor si la pantalla se remontó al volver
      if (datosCompetidor) {
        if (datosCompetidor.idSesion) setValue('idSesion', datosCompetidor.idSesion, { shouldValidate: false });
        if (datosCompetidor.idEvento) setValue('idEvento', datosCompetidor.idEvento, { shouldValidate: false });
        if (datosCompetidor.idAtleta) setValue('idAtleta', datosCompetidor.idAtleta, { shouldValidate: false });
        if (datosCompetidor.fecha) setValue('fecha', datosCompetidor.fecha, { shouldValidate: false });
        if (datosCompetidor.estilo) setValue('estilo', datosCompetidor.estilo, { shouldValidate: false });
        if (datosCompetidor.distanciaM) setValue('distanciaM', String(datosCompetidor.distanciaM), { shouldValidate: false });
        if (datosCompetidor.tipoPiscina) setValue('tipoPiscina', datosCompetidor.tipoPiscina, { shouldValidate: false });
        if (datosCompetidor.brazadasPorLargo) setValue('brazadasPorLargo', datosCompetidor.brazadasPorLargo, { shouldValidate: false });
        if (datosCompetidor.observaciones) setValue('observaciones', datosCompetidor.observaciones, { shouldValidate: false });
      }

      registroLiveSelladoRef.current = JSON.parse(JSON.stringify(liveResult));
      setBloqueadoPorLive(true);

      setValue('tiempoReaccionSeg', liveResult.tiempoReaccionHumano || '', {
        shouldValidate: false,
      });
      setValue('tiempoFinalHumano', liveResult.tiempoFinalHumano, {
        shouldValidate: false,
      });

      replace(
        (liveResult.splits || []).map((s) => ({
          distanciaParcialM: s.distanciaParcialM,
          tiempoParcialSeg: s.tiempoParcialHumano,
          tiempoVirajeSeg: s.tiempoVirajeHumano || '',
        }))
      );

      clearErrors();
      setTimeout(() => clearErrors(), 50);
    },
    [clearErrors, setValue, replace]
  );

  const desbloquearLive = useCallback(() => {
    registroLiveSelladoRef.current = null;
    setBloqueadoPorLive(false);
    setValue('tiempoReaccionSeg', '', { shouldValidate: false });
    setValue('tiempoFinalHumano', '', { shouldValidate: false });
    replace([]);
    clearErrors();
  }, [setValue, replace, clearErrors]);

  const prepararSiguienteAtleta = useCallback(() => {
    const actual = getValues();
    registroLiveSelladoRef.current = null;
    setBloqueadoPorLive(false);

    reset({
      ...INICIAL,
      idSesion: actual.idSesion || '',
      idEvento: actual.idEvento || '',
      fecha: actual.fecha || '',
      estilo: actual.estilo || '',
      distanciaM: actual.distanciaM || '',
      tipoPiscina: actual.tipoPiscina || '50m',
    });

    clearErrors();
  }, [getValues, reset, clearErrors]);

  const onValid = (datos) => {
    if (!datos.idSesion && !datos.idEvento) {
      return Alert.alert('Contexto requerido', 'Seleccione una Sesión o un Evento.');
    }

    const sellado = registroLiveSelladoRef.current;

    if (!sellado && coherencia.estado === 'error') {
      return Alert.alert(
        'Incoherencia Matemática',
        `Parciales (${coherencia.suma.toFixed(2)}s) ≠ Final (${coherencia.total.toFixed(2)}s).`
      );
    }

    const sesionObj = sesiones.find((s) => s.id === datos.idSesion);
    const eventoObj = EVENTOS_DEMO.find((e) => e.value === datos.idEvento);

    const tiempoReaccionSeg = sellado
      ? sellado.tiempoReaccionHumano
        ? convertirTiempoASegundos(sellado.tiempoReaccionHumano)
        : null
      : datos.tiempoReaccionSeg
      ? convertirTiempoASegundos(datos.tiempoReaccionSeg)
      : null;

    const tiempoFinalSeg = sellado
      ? convertirTiempoASegundos(sellado.tiempoFinalHumano)
      : convertirTiempoASegundos(datos.tiempoFinalHumano);

    if (
      tiempoReaccionSeg != null &&
      tiempoReaccionSeg > 0 &&
      tiempoFinalSeg > 0 &&
      tiempoReaccionSeg >= tiempoFinalSeg
    ) {
      return Alert.alert(
        'Incoherencia de reacción',
        `El tiempo de reacción (${tiempoReaccionSeg.toFixed(
          2
        )}s) no puede ser mayor o igual al tiempo total (${tiempoFinalSeg.toFixed(2)}s).`
      );
    }

    const splitsFinales = sellado
      ? (sellado.splits || []).map((s) => ({
          distanciaParcialM: s.distanciaParcialM,
          tiempoParcialSeg: convertirTiempoASegundos(s.tiempoParcialHumano),
          tiempoVirajeSeg: s.tiempoVirajeHumano
            ? convertirTiempoASegundos(s.tiempoVirajeHumano)
            : null,
        }))
      : (datos.splits || [])
          .filter((s) => String(s.tiempoParcialSeg || '').trim() !== '')
          .map((s) => ({
            distanciaParcialM: s.distanciaParcialM,
            tiempoParcialSeg: convertirTiempoASegundos(s.tiempoParcialSeg),
            tiempoVirajeSeg: s.tiempoVirajeSeg
              ? convertirTiempoASegundos(s.tiempoVirajeSeg)
              : null,
          }));

    const payload = {
      idAtleta: datos.idAtleta,
      idSesion: datos.idSesion || '',
      idEvento: datos.idEvento || '',
      contextoNombre: sesionObj
        ? `Sesión ${sesionObj.tipoSesion} · ${sesionObj.fecha}`
        : eventoObj?.label || 'Control Técnico',
      nivelEvento: datos.idEvento ? 'Competencia' : 'Entrenamiento',
      fecha: datos.fecha,
      estilo: datos.estilo,
      distanciaM: String(datos.distanciaM),
      tipoPiscina: datos.tipoPiscina,
      tiempoReaccionSeg,
      brazadasPorLargo: datos.brazadasPorLargo ? Number(datos.brazadasPorLargo) : null,
      tiempoFinalSeg,
      observaciones: datos.observaciones || '',
      splits: splitsFinales,
    };


    dispatch(esEdicion ? updateMarca({ ...payload, id: idEdicion }) : addMarca(payload));
    registroLiveSelladoRef.current = null;

    if (esEdicion) {
      Alert.alert('Guardado exitoso', 'La marca ha sido actualizada correctamente.', [
        { text: 'Aceptar', onPress: onSuccess },
      ]);
    } else {
      Alert.alert(
        'Guardado exitoso',
        'La marca se agregó al listado. ¿Deseas registrar otro atleta en esta misma prueba?',
        [
          { text: 'Volver al listado', style: 'cancel', onPress: onSuccess },
          { text: 'Otro atleta', onPress: prepararSiguienteAtleta },
        ]
      );
    }
  };

  const onInvalid = () => {
    Alert.alert(
      'Campos pendientes',
      'Verifique que los campos obligatorios marcados con (*) estén completos.'
    );
  };

  return {
    control,
    errors,
    esEdicion,
    idSesion,
    idEvento,
    idAtleta,
    splitsFields,
    coherencia,
    tamanoPiscina,
    distanciaNum,
    cronoMode,
    bloqueadoPorLive,
    opcionesAtletas: atletas.map((a) => ({
      label: `${a.nombres} ${a.apellidos} (${a.cedula})`,
      value: a.id,
    })),
    opcionesSesiones: [
      { label: 'Ninguna - No aplica', value: '' },
      ...sesiones.map((s) => ({
        label: `${s.fecha} | ${s.tipoSesion}`,
        value: s.id,
      })),
    ],
    generarTramos,
    validateTiempoFinalDinamico,
    validarYAbrirCrono,
    aplicarResultadoLive,
    desbloquearLive,
    onSubmit: handleSubmit(onValid, onInvalid),
  };
}
