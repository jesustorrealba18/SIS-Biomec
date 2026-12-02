import React from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import AppIcon from './AppIcon';
import { useTheme } from '../context/ThemeContext';

const ESTADO_CONFIG = {
  Presente: { colorKey: 'success', icon: 'check-circle', texto: 'Presente' },
  Ausente: { colorKey: 'danger', icon: 'times-circle', texto: 'Faltó' },
  Justificado: { colorKey: 'warning', icon: 'clock', texto: 'Justificado' },
  Pendiente: { colorKey: 'textMuted', icon: 'minus', texto: 'Pendiente' },
};

const BOTONES_ACCION = [
  { estado: 'Presente', icon: 'check', colorKey: 'success', label: 'Presente' },
  { estado: 'Ausente', icon: 'times', colorKey: 'danger', label: 'Falta' },
  { estado: 'Justificado', icon: 'clock', colorKey: 'warning', label: 'Justif.' },
];

export default function AsistenciaAtletaCard({ atleta, onAccion }) {
  const { theme } = useTheme();
  const cfg = ESTADO_CONFIG[atleta.estadoAsistencia] || ESTADO_CONFIG.Pendiente;
  const colorBadge = theme[cfg.colorKey];

  const iniciales = `${(atleta.nombres || '')[0] || ''}${(atleta.apellidos || '')[0] || ''}`.toUpperCase();

  return (
    <View style={[styles.card, { backgroundColor: theme.card, borderColor: theme.border }]}>
      <View style={styles.top}>
        <View style={[styles.avatar, { backgroundColor: theme.primarySoft }]}>
          <Text style={[styles.avatarText, { color: theme.primary }]}>{iniciales || 'AT'}</Text>
        </View>

        <View style={styles.info}>
          <Text style={[styles.nombre, { color: theme.text }]} numberOfLines={1}>
            {atleta.nombreCompleto}
          </Text>
          <Text style={[styles.meta, { color: theme.textSecondary }]} numberOfLines={1}>
            {atleta.cedula} · {atleta.categoria || 'S/C'}
          </Text>

          <View style={styles.badgeRow}>
            <View style={[styles.badge, { backgroundColor: `${colorBadge}1A`, borderColor: `${colorBadge}44` }]}>
              <AppIcon name={cfg.icon} size={11} color={colorBadge} />
              <Text style={[styles.badgeText, { color: colorBadge }]}>
                {cfg.texto}{atleta.tipoRegistro === 'QR' ? ' (QR)' : ''}
              </Text>
            </View>
            {atleta.horaRegistro ? (
              <Text style={[styles.horaText, { color: theme.textMuted }]}>{atleta.horaRegistro}</Text>
            ) : null}
          </View>

          {atleta.estadoAsistencia === 'Justificado' && atleta.justificacion ? (
            <Text style={[styles.justifText, { color: theme.warning }]} numberOfLines={2}>
              Motivo: {atleta.justificacion}
            </Text>
          ) : null}
        </View>
      </View>

      <View style={[styles.actions, { borderTopColor: theme.border }]}>
        {atleta.esInmutableQR ? (
          <View style={styles.lockRow}>
            <AppIcon name="lock" size={12} color={theme.textMuted} />
            <Text style={[styles.lockText, { color: theme.textMuted }]}>
              Inmutable: Validado mediante Escáner QR
            </Text>
          </View>
        ) : (
          BOTONES_ACCION.map((btn) => {
            const deshabilitado = atleta.estadoAsistencia === btn.estado;
            const colorBtn = theme[btn.colorKey];
            return (
              <Pressable
                key={btn.estado}
                disabled={deshabilitado}
                onPress={() => onAccion(atleta, btn.estado)}
                style={[styles.actionBtn, deshabilitado && { opacity: 0.3 }]}
              >
                <AppIcon name={btn.icon} size={13} color={colorBtn} />
                <Text style={[styles.actionText, { color: colorBtn }]}>{btn.label}</Text>
              </Pressable>
            );
          })
        )}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  card: { borderRadius: 16, borderWidth: 1, marginBottom: 10, overflow: 'hidden' },
  top: { flexDirection: 'row', alignItems: 'center', padding: 14, gap: 12 },
  avatar: { width: 44, height: 44, borderRadius: 22, alignItems: 'center', justifyContent: 'center' },
  avatarText: { fontSize: 15, fontWeight: '800' },
  info: { flex: 1, gap: 3 },
  nombre: { fontSize: 14.5, fontWeight: '700' },
  meta: { fontSize: 11.5 },
  badgeRow: { flexDirection: 'row', alignItems: 'center', gap: 8, marginTop: 2 },
  badge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    borderWidth: 1,
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 2,
  },
  badgeText: { fontSize: 10, fontWeight: '800', textTransform: 'uppercase' },
  horaText: { fontSize: 10.5 },
  justifText: { fontSize: 11, fontStyle: 'italic', marginTop: 2 },
  actions: { flexDirection: 'row', borderTopWidth: 1 },
  actionBtn: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    paddingVertical: 10,
  },
  actionText: { fontSize: 11.5, fontWeight: '700' },
  lockRow: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    paddingVertical: 10,
  },
  lockText: { fontSize: 11, fontWeight: '600' },
});