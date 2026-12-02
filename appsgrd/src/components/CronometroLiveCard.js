import React from 'react';
import { Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import AppIcon from './AppIcon';
import { useTheme } from '../context/ThemeContext';
import { useCronometro } from '../hooks/useCronometro';
import { formatearTiempoDesdeSegundos } from '../utils/tiempos';

export default function CronometroLiveCard({ distanciaM, onAplicarTiempo }) {
  const { theme } = useTheme();
  const {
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
  } = useCronometro(distanciaM, onAplicarTiempo);

  const tiempoTexto =
    segundosTranscurridos > 0
      ? formatearTiempoDesdeSegundos(segundosTranscurridos)
      : '00:00.00';

  return (
    <View style={[styles.box, { backgroundColor: theme.card, borderColor: theme.primary }]}>
      <View style={styles.topRow}>
        <View style={styles.badgeLive}>
          <AppIcon name="bolt" size={11} color="#fff" />
          <Text style={styles.badgeText}>CRONÓMETRO EN VIVO</Text>
        </View>
        <Text style={[styles.metaInfo, { color: theme.textSecondary }]}>
          {totalTramos > 0
            ? estado === 'stopped'
              ? `${parciales.length}/${totalTramos} tramos`
              : `Tramo ${Math.min(tramoActual, totalTramos)}/${totalTramos} (${Math.min(tramoActual, totalTramos) * 25}m)`
            : 'Libre (25m/lap)'}
        </Text>
      </View>

      <View style={[styles.display, { backgroundColor: theme.bg, borderColor: theme.border }]}>
        <Text style={[styles.timerDigits, { color: estado === 'running' ? theme.success : theme.text }]}>
          {tiempoTexto}
        </Text>
        <Text style={[styles.subEstado, { color: theme.textMuted }]}>
          {estado === 'idle' && 'Listo para señal de salida'}
          {estado === 'running' && 'Capturando telemetría en tiempo real...'}
          {estado === 'stopped' && 'Tiempo transferido al formulario'}
        </Text>
      </View>

      {parciales.length > 0 && (
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.lapsRow}>
          {parciales.map((p) => (
            <View
              key={p.distanciaParcialM}
              style={[styles.lapChip, { backgroundColor: theme.primarySoft, borderColor: theme.primary }]}
            >
              <Text style={[styles.lapDist, { color: theme.primary }]}>{p.distanciaParcialM}m</Text>
              <Text style={[styles.lapTime, { color: theme.text }]}>{p.tiempoParcialSeg.toFixed(2)}s</Text>
            </View>
          ))}
        </ScrollView>
      )}

      <View style={styles.actionsRow}>
        {estado !== 'running' ? (
          <Pressable
            onPress={iniciar}
            style={[styles.btnMain, { backgroundColor: theme.success }]}
          >
            <AppIcon name="play" size={14} color="#fff" />
            <Text style={styles.btnMainText}>
              {estado === 'stopped' ? 'Nueva Toma' : 'Iniciar Salida'}
            </Text>
          </Pressable>
        ) : (
          <Pressable
            onPress={registrarParcial}
            style={[
              styles.btnMain,
              { backgroundColor: faltaUltimoTramo ? theme.danger : theme.primary },
            ]}
          >
            <AppIcon name={faltaUltimoTramo ? 'stop' : 'flag'} size={14} color="#fff" />
            <Text style={styles.btnMainText}>
              {faltaUltimoTramo
                ? `Meta Final (${distanciaM}m)`
                : `Parcial ${tramoActual * 25}m`}
            </Text>
          </Pressable>
        )}

        {estado === 'running' && (
          <Pressable
            onPress={detener}
            style={[styles.btnSec, { backgroundColor: theme.cardAlt, borderColor: theme.border }]}
          >
            <AppIcon name="pause" size={13} color={theme.danger} />
            <Text style={[styles.btnSecText, { color: theme.danger }]}>Parar</Text>
          </Pressable>
        )}

        {estado !== 'idle' && (
          <Pressable
            onPress={reiniciar}
            style={[styles.btnSec, { backgroundColor: theme.cardAlt, borderColor: theme.border }]}
          >
            <AppIcon name="sync" size={13} color={theme.textSecondary} />
          </Pressable>
        )}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  box: {
    borderWidth: 1.5,
    borderRadius: 16,
    padding: 14,
    marginBottom: 14,
    gap: 10,
  },
  topRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  badgeLive: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: '#4f46e5',
    paddingHorizontal: 9,
    paddingVertical: 4,
    borderRadius: 999,
  },
  badgeText: { color: '#fff', fontSize: 9.5, fontWeight: '900', letterSpacing: 0.8 },
  metaInfo: { fontSize: 11, fontWeight: '700' },
  display: {
    borderWidth: 1,
    borderRadius: 12,
    paddingVertical: 14,
    alignItems: 'center',
  },
  timerDigits: {
    fontSize: 34,
    fontWeight: '900',
    fontVariant: ['tabular-nums'],
    letterSpacing: 1,
  },
  subEstado: { fontSize: 10.5, fontWeight: '600', marginTop: 2 },
  lapsRow: { flexDirection: 'row', gap: 6, paddingVertical: 2 },
  lapChip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    borderWidth: 1,
    borderRadius: 8,
    paddingHorizontal: 9,
    paddingVertical: 4,
  },
  lapDist: { fontSize: 10.5, fontWeight: '800' },
  lapTime: { fontSize: 11, fontWeight: '700' },
  actionsRow: { flexDirection: 'row', gap: 8 },
  btnMain: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    paddingVertical: 12,
    borderRadius: 12,
  },
  btnMainText: {
    color: '#fff',
    fontSize: 12,
    fontWeight: '800',
    textTransform: 'uppercase',
    letterSpacing: 0.6,
  },
  btnSec: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 5,
    borderWidth: 1,
    borderRadius: 12,
    paddingHorizontal: 13,
  },
  btnSecText: { fontSize: 11.5, fontWeight: '800' },
});