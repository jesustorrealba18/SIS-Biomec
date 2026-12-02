import React from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import AppIcon from './AppIcon';
import { useTheme } from '../context/ThemeContext';
import { formatearTiempoDesdeSegundos } from '../utils/tiempos';

export default function MarcaCard({ marca, onView, onEdit, onDelete }) {
  const { theme } = useTheme();
  const tiempoReloj = formatearTiempoDesdeSegundos(marca.tiempoMostradoSeg ?? marca.tiempoFinalSeg);

  return (
    <View style={[styles.card, { backgroundColor: theme.card, borderColor: theme.border }]}>
      <View style={styles.main}>
        <View style={[styles.avatar, { backgroundColor: theme.primarySoft }]}>
          <AppIcon name="stopwatch" size={20} color={theme.primary} />
        </View>

        <View style={styles.info}>
          <View style={styles.topRow}>
            <Text style={[styles.nombre, { color: theme.text }]} numberOfLines={1}>
              {marca.atletaNombre}
            </Text>
            {marca.esPb ? (
              <View style={[styles.pbBadge, { backgroundColor: `${theme.warning}22`, borderColor: `${theme.warning}55` }]}>
                <AppIcon name="star" size={9} color={theme.warning} />
                <Text style={[styles.pbText, { color: theme.warning }]}>PB</Text>
              </View>
            ) : null}
          </View>

          <Text style={[styles.prueba, { color: theme.primary }]} numberOfLines={1}>
            {marca.distanciaM}m {marca.estilo} · Piscina {marca.tipoPiscina}
          </Text>

          <Text style={[styles.detalle, { color: theme.textSecondary }]} numberOfLines={1}>
            {marca.fecha} · {marca.nivelEvento}
          </Text>

          <View style={styles.chips}>
            <View style={[styles.chip, { backgroundColor: `${theme.success}18` }]}>
              <Text style={[styles.tiempoText, { color: theme.success }]}>{tiempoReloj}</Text>
            </View>

            {marca.esConvertido ? (
              <View style={[styles.chip, { backgroundColor: theme.primarySoft }]}>
                <Text style={[styles.chipText, { color: theme.primary }]}>
                  FINA {marca.piscinaDestino}
                </Text>
              </View>
            ) : null}

            {marca.swolf ? (
              <View style={[styles.chip, { backgroundColor: `${theme.warning}18` }]}>
                <Text style={[styles.chipText, { color: theme.warning }]}>
                  SWOLF {marca.swolf}
                </Text>
              </View>
            ) : null}
          </View>
        </View>
      </View>

      <View style={[styles.actions, { borderTopColor: theme.border }]}>
        <Pressable onPress={onView} style={({ pressed }) => [styles.action, pressed && { opacity: 0.6 }]}>
          <AppIcon name="eye" size={14} color={theme.info} />
          <Text style={[styles.actionText, { color: theme.info }]}>Ver</Text>
        </Pressable>
        <Pressable onPress={onEdit} style={({ pressed }) => [styles.action, pressed && { opacity: 0.6 }]}>
          <AppIcon name="pencil" size={14} color={theme.primary} />
          <Text style={[styles.actionText, { color: theme.primary }]}>Editar</Text>
        </Pressable>
        <Pressable onPress={onDelete} style={({ pressed }) => [styles.action, pressed && { opacity: 0.6 }]}>
          <AppIcon name="trash" size={14} color={theme.danger} />
          <Text style={[styles.actionText, { color: theme.danger }]}>Eliminar</Text>
        </Pressable>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  card: {
    borderRadius: 16,
    borderWidth: 1,
    marginBottom: 12,
    overflow: 'hidden',
  },
  main: {
    flexDirection: 'row',
    alignItems: 'center',
    padding: 14,
    gap: 12,
  },
  avatar: {
    width: 48,
    height: 48,
    borderRadius: 24,
    alignItems: 'center',
    justifyContent: 'center',
  },
  info: {
    flex: 1,
    gap: 4,
  },
  topRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 8,
  },
  nombre: {
    flex: 1,
    fontSize: 15,
    fontWeight: '700',
  },
  pbBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    borderRadius: 999,
    borderWidth: 1,
    paddingHorizontal: 8,
    paddingVertical: 2,
  },
  pbText: {
    fontSize: 10,
    fontWeight: '900',
  },
  prueba: {
    fontSize: 12.5,
    fontWeight: '700',
  },
  detalle: {
    fontSize: 11.5,
  },
  chips: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 6,
    marginTop: 2,
  },
  chip: {
    borderRadius: 7,
    paddingHorizontal: 8,
    paddingVertical: 3,
  },
  tiempoText: {
    fontSize: 12,
    fontWeight: '900',
  },
  chipText: {
    fontSize: 10,
    fontWeight: '800',
    letterSpacing: 0.4,
  },
  actions: {
    flexDirection: 'row',
    borderTopWidth: 1,
  },
  action: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 7,
    paddingVertical: 11,
  },
  actionText: {
    fontSize: 12,
    fontWeight: '700',
  },
});