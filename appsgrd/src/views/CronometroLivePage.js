import React, { useEffect, useRef, useState } from 'react';
import { Alert, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import AppIcon from '../components/AppIcon';
import { useTheme } from '../context/ThemeContext';
import { ESTILOS_NATACION } from '../config/catalogos';
import { setCapturaLivePendiente } from '../hooks/useMarcaForm';

function formatearMilisegundos(ms) {
  const totalCent = Math.floor(Math.max(0, ms) / 10);
  const cent = totalCent % 100;
  const totalSeg = Math.floor(totalCent / 100);
  const seg = totalSeg % 60;
  const min = Math.floor(totalSeg / 60);

  const strMin = String(min).padStart(2, '0');
  const strSeg = String(seg).padStart(2, '0');
  const strCent = String(cent).padStart(2, '0');

  return min > 0 ? `${strMin}:${strSeg}.${strCent}` : `${strSeg}.${strCent}`;
}


function formatoParcialCent(centesimas) {
  const safeCent = Math.max(0, centesimas);
  const totalSeg = Math.floor(safeCent / 100);
  const cent = safeCent % 100;
  const seg = totalSeg % 60;
  const min = Math.floor(totalSeg / 60);
  const strCent = String(cent).padStart(2, '0');
  if (min > 0) {
    return `${String(min).padStart(2, '0')}:${String(seg).padStart(2, '0')}.${strCent}`;
  }
  return `${String(seg).padStart(2, '0')}.${strCent}`;
}

function formatoFinalMs(ms) {
  const totalCent = Math.floor(Math.max(0, ms) / 10);
  const cent = totalCent % 100;
  const totalSeg = Math.floor(totalCent / 100);
  const seg = totalSeg % 60;
  const min = Math.floor(totalSeg / 60);

  if (min > 0) {
    return `${String(min).padStart(2, '0')}:${String(seg).padStart(2, '0')}.${String(cent).padStart(2, '0')}`;
  }
  return `${String(seg).padStart(2, '0')}.${String(cent).padStart(2, '0')}`;
}

function RelojDisplay({ activo, tiempoInicioRef, tiempoFinalMs, color }) {
  const [msVisual, setMsVisual] = useState(0);

  useEffect(() => {
    if (!activo) {
      setMsVisual(tiempoFinalMs || 0);
      return undefined;
    }

    const intervalo = setInterval(() => {
      if (tiempoInicioRef.current > 0) {
        setMsVisual(performance.now() - tiempoInicioRef.current);
      }
    }, 30);

    return () => clearInterval(intervalo);
  }, [activo, tiempoInicioRef, tiempoFinalMs]);

  return (
    <Text style={[styles.relojDigitos, { color }]}>
      {formatearMilisegundos(msVisual)}
    </Text>
  );
}

export default function CronometroLivePage({ route, navigation }) {
  const { theme } = useTheme();
  const {
    atletaNombre = 'Atleta',
    estilo = 'Libre',
    distanciaM = 100,
    tipoPiscina = '50m',
    datosCompetidor = null,
    formKey = null,
  } = route.params || {};

  const confDistancia = Number(distanciaM) || 100;
  const confPiscina = tipoPiscina === '25m' ? 25 : 50;
  const estiloLabel = ESTILOS_NATACION.find((e) => e.value === estilo)?.label || estilo;

  // Estados: 'ESPERANDO' | 'EN_CURSO' | 'EN_VIRAJE' | 'FINALIZADO'
  const [estadoCrono, setEstadoCrono] = useState('ESPERANDO');
  const [distanciaActual, setDistanciaActual] = useState(0);
  const [tiempoFinalMs, setTiempoFinalMs] = useState(0);
  const [timeline, setTimeline] = useState([]);

  // Referencia síncrona para evitar desfaces por doble toque rápido
  const cronoRef = useRef({
    estado: 'ESPERANDO',
    distancia: 0,
    tiempoInicio: 0,
    tiempoToquePared: 0,
  });
  const tiempoInicioRef = useRef(0);
  const registrosCronoRef = useRef([]);

  const registrarEvento = (registro, itemVisual) => {
    registrosCronoRef.current.push(registro);
    if (itemVisual) {
      setTimeline((prev) => [itemVisual, ...prev]);
    }
  };

  const accionarCrono = () => {
    const ahora = performance.now();
    const { estado, distancia, tiempoInicio, tiempoToquePared } = cronoRef.current;

    if (estado === 'ESPERANDO') {
      // INICIAR PRUEBA (Bocina)
      tiempoInicioRef.current = ahora;
      cronoRef.current = {
        estado: 'EN_CURSO',
        distancia: 0,
        tiempoInicio: ahora,
        tiempoToquePared: 0,
      };
      setTiempoFinalMs(0);
      setDistanciaActual(0);
      setEstadoCrono('EN_CURSO');
      return;
    }

    if (estado === 'EN_CURSO' && distancia === 0) {
      // TOMAR REACCIÓN (Salida del bloque)
      const transcurrido = ahora - tiempoInicio;
      const formato = formatearMilisegundos(transcurrido);

      registrarEvento(
        { tipo: 'reaccion', distancia: 0, tiempoMs: transcurrido },
        {
          id: `reaccion-${ahora}`,
          etiqueta: 'Reacción (Salida)',
          icono: 'bolt',
          color: '#8b5cf6',
          valor: `${formato}s`,
        }
      );

      cronoRef.current.distancia = 25;
      setDistanciaActual(25);
      return;
    }

    if (estado === 'EN_CURSO' && distancia > 0) {
      // MARCA DE 25m (Split virtual, Pared con viraje o Llegada Final)
      const transcurrido = ahora - tiempoInicio;
      const formato = formatearMilisegundos(transcurrido);
      const esLlegada = distancia === confDistancia;
      const esPared = (distancia % confPiscina === 0) && (distancia < confDistancia);

      if (esLlegada) {
        registrarEvento(
          { tipo: 'split', distancia, tiempoMs: transcurrido },
          {
            id: `split-${distancia}-${ahora}`,
            etiqueta: `Llegada Final (${confDistancia}m)`,
            icono: 'flag-checkered',
            color: '#10b981',
            valor: formato,
          }
        );

        cronoRef.current.estado = 'FINALIZADO';
        setTiempoFinalMs(transcurrido);
        setEstadoCrono('FINALIZADO');
      } else if (esPared) {
        registrarEvento(
          { tipo: 'split', distancia, tiempoMs: transcurrido },
          {
            id: `pared-${distancia}-${ahora}`,
            etiqueta: `Toca Pared (${distancia}m)`,
            icono: 'hand-paper',
            color: '#f59e0b',
            valor: formato,
          }
        );

        cronoRef.current.estado = 'EN_VIRAJE';
        cronoRef.current.tiempoToquePared = ahora;
        setEstadoCrono('EN_VIRAJE');
      } else {
        registrarEvento(
          { tipo: 'split', distancia, tiempoMs: transcurrido },
          {
            id: `split-${distancia}-${ahora}`,
            etiqueta: `Split (${distancia}m)`,
            icono: 'ruler-horizontal',
            color: '#6366f1',
            valor: formato,
          }
        );

        const siguiente = distancia + 25;
        cronoRef.current.distancia = siguiente;
        setDistanciaActual(siguiente);
      }
      return;
    }

    if (estado === 'EN_VIRAJE') {
      // SUELTA LA PARED (Fin de viraje)
      const tiempoVirajeMs = ahora - tiempoToquePared;
      const formatoViraje = `${(tiempoVirajeMs / 1000).toFixed(2)}s`;

      registrarEvento(
        { tipo: 'viraje', distancia, tiempoMs: tiempoVirajeMs },
        {
          id: `viraje-${distancia}-${ahora}`,
          etiqueta: `Tiempo de Viraje (${distancia}m)`,
          icono: 'undo',
          color: '#f97316',
          valor: formatoViraje,
        }
      );

      const siguiente = distancia + 25;
      cronoRef.current.estado = 'EN_CURSO';
      cronoRef.current.distancia = siguiente;
      setEstadoCrono('EN_CURSO');
      setDistanciaActual(siguiente);
    }
  };

  const reiniciarPrueba = () => {
    Alert.alert(
      'Reiniciar Prueba',
      '¿Seguro que deseas reiniciar desde cero? Se descartarán los parciales actuales.',
      [
        { text: 'Cancelar', style: 'cancel' },
        {
          text: 'Reiniciar',
          style: 'destructive',
          onPress: () => {
            tiempoInicioRef.current = 0;
            registrosCronoRef.current = [];
            cronoRef.current = {
              estado: 'ESPERANDO',
              distancia: 0,
              tiempoInicio: 0,
              tiempoToquePared: 0,
            };
            setTiempoFinalMs(0);
            setDistanciaActual(0);
            setTimeline([]);
            setEstadoCrono('ESPERANDO');
          },
        },
      ]
    );
  };

  const cerrarPantalla = () => {
    if (estadoCrono === 'EN_CURSO' || estadoCrono === 'EN_VIRAJE') {
      Alert.alert(
        'Cronómetro activo',
        'El cronómetro está corriendo. ¿Deseas descartar la medición?',
        [
          { text: 'Seguir cronometrando', style: 'cancel' },
          {
            text: 'Descartar',
            style: 'destructive',
            onPress: () => navigation.goBack(),
          },
        ]
      );
      return;
    }
    navigation.goBack();
  };


const confirmarYVolver = () => {
    const registros = registrosCronoRef.current;
    if (!registros.length) return;

    let tiempoReaccionHumano = '';
    let tiempoFinalHumano = '00.00';
    let centesimasAcumuladas = 0;
    const splitsCalculados = [];
    const mapaVirajes = {};

    registros.forEach((reg) => {
      const centActuales = Math.floor(reg.tiempoMs / 10);

      if (reg.tipo === 'reaccion') {
        tiempoReaccionHumano = formatoParcialCent(centActuales);
      } else if (reg.tipo === 'viraje') {
        mapaVirajes[reg.distancia] = formatoParcialCent(centActuales);
      } else if (reg.tipo === 'split') {
        const lapCent = centActuales - centesimasAcumuladas;
        centesimasAcumuladas = centActuales;

        splitsCalculados.push({
          distanciaParcialM: reg.distancia,
          tiempoParcialHumano: formatoParcialCent(lapCent),
          tiempoVirajeHumano: '',
        });

        if (reg.distancia === confDistancia) {
          tiempoFinalHumano = formatoFinalMs(reg.tiempoMs);
        }
      }
    });

    splitsCalculados.forEach((s) => {
      if (mapaVirajes[s.distanciaParcialM]) {
        s.tiempoVirajeHumano = mapaVirajes[s.distanciaParcialM];
      }
    });

    setCapturaLivePendiente({
      datosCompetidor,
      liveResult: {
        tiempoReaccionHumano,
        tiempoFinalHumano,
        splits: splitsCalculados,
      },
    });

    navigation.goBack();
  };

  const obtenerConfigBoton = () => {
    if (estadoCrono === 'ESPERANDO') {
      return { bg: '#059669', icon: 'play', texto: 'Iniciar Prueba', sub: 'Presione al sonar la bocina' };
    }
    if (estadoCrono === 'EN_CURSO' && distanciaActual === 0) {
      return { bg: '#8b5cf6', icon: 'bolt', texto: 'Tomar Reacción (Salto)', sub: 'Despegue del taco de salida' };
    }
    if (estadoCrono === 'EN_VIRAJE') {
      return { bg: '#d97706', icon: 'sign-out-alt', texto: 'Suelta la Pared (Fin Viraje)', sub: `Impulso en pared ${distanciaActual}m` };
    }
    if (estadoCrono === 'FINALIZADO') {
      return { bg: '#475569', icon: 'flag-checkered', texto: 'Prueba Finalizada', sub: 'Resultados listos para transferir' };
    }

    const esLlegada = distanciaActual === confDistancia;
    const esPared = (distanciaActual % confPiscina === 0) && (distanciaActual < confDistancia);

    if (esLlegada) {
      return { bg: '#10b981', icon: 'flag-checkered', texto: `Llegada Final (${distanciaActual}m)`, sub: 'Toque de meta' };
    }
    if (esPared) {
      return { bg: '#f59e0b', icon: 'hand-paper', texto: `Toca Pared (${distanciaActual}m)`, sub: 'Entrada a viraje' };
    }
    return { bg: theme.primary, icon: 'ruler-horizontal', texto: `Marca Split (${distanciaActual}m)`, sub: 'Paso parcial 25m' };
  };

  const btnCfg = obtenerConfigBoton();
  const totalTramos = confDistancia / 25;
  const tramosRegistrados = timeline.filter((item) => item && item.id && !item.id.startsWith('reaccion') && !item.id.startsWith('viraje')).length;
  const relojCorriendo = estadoCrono === 'EN_CURSO' || estadoCrono === 'EN_VIRAJE';

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <View style={[styles.header, { backgroundColor: theme.card, borderBottomColor: theme.border }]}>
        <View style={{ flex: 1 }}>
          <View style={styles.badgeLive}>
            <View style={styles.dotLive} />
            <Text style={styles.badgeLiveTxt}>TELEMETRÍA LIVE</Text>
          </View>
          <Text style={[styles.atletaTxt, { color: theme.text }]} numberOfLines={1}>
            {atletaNombre}
          </Text>
          <Text style={[styles.pruebaTxt, { color: theme.primary }]}>
            {confDistancia}m {estiloLabel} · Piscina {confPiscina}m
          </Text>
        </View>
        <Pressable onPress={cerrarPantalla} style={[styles.closeBtn, { backgroundColor: theme.cardAlt }]}>
          <AppIcon name="times" size={18} color={theme.text} />
        </Pressable>
      </View>

      <View style={styles.relojBox}>
        <RelojDisplay
          activo={relojCorriendo}
          tiempoInicioRef={tiempoInicioRef}
          tiempoFinalMs={tiempoFinalMs}
          color={theme.text}
        />
        <Text style={[styles.estadoTxt, { color: theme.textMuted }]}>
          {estadoCrono === 'ESPERANDO'
            ? 'ESPERANDO INICIO'
            : estadoCrono === 'FINALIZADO'
            ? 'RESULTADOS LISTOS'
            : estadoCrono === 'EN_VIRAJE'
            ? `EN PARED (${distanciaActual}m)`
            : 'PRUEBA EN CURSO'}
        </Text>
      </View>

      <View style={[styles.timelineContainer, { backgroundColor: theme.card, borderColor: theme.border }]}>
        <View style={[styles.timelineHeader, { borderBottomColor: theme.border }]}>
          <Text style={[styles.timelineTitle, { color: theme.textMuted }]}>REGISTRO DE TIEMPOS (SPLITS / VIRAJES)</Text>
          <Text style={[styles.timelineCount, { color: theme.primary }]}>
            {tramosRegistrados} / {totalTramos} Tramos
          </Text>
        </View>

        <ScrollView contentContainerStyle={styles.timelineList}>
          {timeline.length === 0 ? (
            <View style={[styles.emptyItem, { borderColor: theme.border }]}>
              <AppIcon name="hourglass-start" size={14} color={theme.textMuted} />
              <Text style={[styles.emptyTxt, { color: theme.textMuted }]}>
                Presione INICIAR cuando suene la bocina.
              </Text>
            </View>
          ) : (
            timeline.filter(Boolean).map((item) => (
              <View key={item.id} style={[styles.timelineItem, { backgroundColor: theme.cardAlt, borderColor: theme.border }]}>
                <View style={styles.itemLeft}>
                  <View style={[styles.itemIcon, { backgroundColor: item.color || theme.primary }]}>
                    <AppIcon name={item.icono || 'stopwatch'} size={12} color="#fff" />
                  </View>
                  <Text style={[styles.itemLabel, { color: theme.text }]}>{item.etiqueta}</Text>
                </View>
                <Text style={[styles.itemVal, { color: theme.text }]}>{item.valor}</Text>
              </View>
            ))
          )}
        </ScrollView>
      </View>

      <View style={styles.footer}>
        <Pressable
          onPress={accionarCrono}
          disabled={estadoCrono === 'FINALIZADO'}
          style={({ pressed }) => [
            styles.btnGigante,
            { backgroundColor: btnCfg.bg, opacity: pressed ? 0.88 : 1 },
          ]}
        >
          <AppIcon name={btnCfg.icon} size={30} color="#fff" />
          <Text style={styles.btnGiganteTxt}>{btnCfg.texto}</Text>
          <Text style={styles.btnGiganteSub}>{btnCfg.sub}</Text>
        </Pressable>

        {estadoCrono !== 'ESPERANDO' && (
          <View style={styles.secundariosRow}>
            <Pressable onPress={reiniciarPrueba} style={styles.btnReiniciar}>
              <AppIcon name="undo" size={13} color="#ef4444" />
              <Text style={styles.btnReiniciarTxt}>Reiniciar</Text>
            </Pressable>

            {estadoCrono === 'FINALIZADO' && (
              <Pressable onPress={confirmarYVolver} style={[styles.btnConfirmar, { backgroundColor: theme.primary }]}>
                <AppIcon name="check-circle" size={15} color="#fff" />
                <Text style={styles.btnConfirmarTxt}>Confirmar y Volver</Text>
              </Pressable>
            )}
          </View>
        )}
      </View>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  header: { flexDirection: 'row', alignItems: 'center', padding: 16, borderBottomWidth: 1, gap: 12 },
  badgeLive: { flexDirection: 'row', alignItems: 'center', gap: 6, alignSelf: 'flex-start', backgroundColor: 'rgba(245, 158, 11, 0.15)', paddingHorizontal: 8, paddingVertical: 3, borderRadius: 20, marginBottom: 4 },
  dotLive: { width: 6, height: 6, borderRadius: 3, backgroundColor: '#f59e0b' },
  badgeLiveTxt: { color: '#d97706', fontSize: 10, fontWeight: '800', letterSpacing: 1 },
  atletaTxt: { fontSize: 18, fontWeight: '900' },
  pruebaTxt: { fontSize: 12, fontWeight: '700', marginTop: 2 },
  closeBtn: { width: 40, height: 40, borderRadius: 12, alignItems: 'center', justifyContent: 'center' },
  relojBox: { alignItems: 'center', justifyContent: 'center', paddingVertical: 22 },
  relojDigitos: { fontSize: 60, fontWeight: '900', fontVariant: ['tabular-nums'], letterSpacing: -1 },
  estadoTxt: { fontSize: 12, fontWeight: '800', letterSpacing: 2, marginTop: 4 },
  timelineContainer: { flex: 1, marginHorizontal: 16, borderRadius: 16, borderWidth: 1, overflow: 'hidden' },
  timelineHeader: { flexDirection: 'row', justifyContent: 'space-between', paddingHorizontal: 14, paddingVertical: 10, borderBottomWidth: 1 },
  timelineTitle: { fontSize: 10, fontWeight: '800', letterSpacing: 0.8 },
  timelineCount: { fontSize: 11, fontWeight: '800' },
  timelineList: { padding: 12, gap: 8 },
  emptyItem: { flexDirection: 'row', alignItems: 'center', gap: 8, padding: 14, borderRadius: 10, borderWidth: 1, borderStyle: 'dashed' },
  emptyTxt: { fontSize: 12.5, fontWeight: '600' },
  timelineItem: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', padding: 11, borderRadius: 10, borderWidth: 1 },
  itemLeft: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  itemIcon: { width: 26, height: 26, borderRadius: 7, alignItems: 'center', justifyContent: 'center' },
  itemLabel: { fontSize: 13, fontWeight: '700' },
  itemVal: { fontSize: 14, fontWeight: '900', fontVariant: ['tabular-nums'] },
  footer: { padding: 16, gap: 10 },
  btnGigante: { borderRadius: 18, paddingVertical: 20, alignItems: 'center', justifyContent: 'center', gap: 4 },
  btnGiganteTxt: { color: '#fff', fontSize: 18, fontWeight: '900', textTransform: 'uppercase', letterSpacing: 1, marginTop: 4 },
  btnGiganteSub: { color: 'rgba(255,255,255,0.85)', fontSize: 11.5, fontWeight: '600' },
  secundariosRow: { flexDirection: 'row', gap: 10 },
  btnReiniciar: { flex: 1, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6, paddingVertical: 13, borderRadius: 12, backgroundColor: 'rgba(239,68,68,0.12)', borderWidth: 1, borderColor: 'rgba(239,68,68,0.3)' },
  btnReiniciarTxt: { color: '#ef4444', fontSize: 12.5, fontWeight: '800', textTransform: 'uppercase' },
  btnConfirmar: { flex: 2, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, paddingVertical: 13, borderRadius: 12 },
  btnConfirmarTxt: { color: '#fff', fontSize: 13, fontWeight: '800', textTransform: 'uppercase' },
});