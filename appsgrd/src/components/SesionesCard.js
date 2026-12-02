import React from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import AppIcon from './AppIcon';
import { useTheme } from '../context/ThemeContext';
import EstadoBadge from './EstadoBadge';
import { getTipoSesionLabel } from '../config/catalogos';

function iniciales(texto) {
  return (texto || '').trim().charAt(0).toUpperCase() || '?';
}

function formatFecha(fecha) {
  if (!fecha) return '—';
  const d = new Date(fecha + 'T00:00:00');
  if (isNaN(d)) return fecha;
  return d.toLocaleDateString('es-VE', { day: '2-digit', month: 'short', year: 'numeric' });
}

export default function SesionCard({ sesion, onView, onEdit, onDelete, onComplete }) {
  const { theme } = useTheme();

  return (
    <View style={[styles.card, { backgroundColor: theme.card, borderColor: theme.border }]}>
      <View style={styles.main}>
        <View style={[styles.avatar, { backgroundColor: theme.primarySoft }]}>
          <Text style={[styles.avatarText, { color: theme.primary }]}>
            {iniciales(sesion.grupoNombre || sesion.grupo_nombre || sesion.tipoSesion)}
          </Text>
        </View>
        <View style={styles.info}>
          <Text style={[styles.nombre, { color: theme.text }]} numberOfLines={1}>
            {sesion.grupoNombre || sesion.grupo_nombre || 'Grupo sin nombre'}
          </Text>
          <Text style={[styles.detalle, { color: theme.textSecondary }]} numberOfLines={1}>
            {formatFecha(sesion.fecha)} · {getTipoSesionLabel(sesion.tipoSesion)}
          </Text>
          <View style={styles.chips}>
            <View style={[styles.chipFeveda, { backgroundColor: theme.primarySoft }]}>
              <Text style={[styles.chipText, { color: theme.primary }]}>
                {sesion.volumenPlanificado}m plan
              </Text>
            </View>
            {sesion.volumenEjecutado != null && (
              <View style={[styles.chipFeveda, { backgroundColor: theme.primarySoft, marginLeft: 6 }]}>
                <Text style={[styles.chipText, { color: theme.success || theme.primary }]}>
                  {sesion.volumenEjecutado}m ejec
                </Text>
              </View>
            )}
          </View>
        </View>
        <EstadoBadge estado={sesion.estado} />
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
        {(sesion.estado === 'Planificada' || sesion.estado === 'Parcial') && (
          <Pressable onPress={onComplete} style={({ pressed }) => [styles.action, pressed && { opacity: 0.6 }]}>
            <AppIcon name="check-circle" size={14} color={theme.success || '#10b981'} />
            <Text style={[styles.actionText, { color: theme.success || '#10b981' }]}>Completar</Text>
          </Pressable>
        )}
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
  avatarText: {
    fontSize: 17,
    fontWeight: '800',
  },
  info: {
    flex: 1,
    gap: 4,
  },
  nombre: {
    fontSize: 15,
    fontWeight: '700',
  },
  detalle: {
    fontSize: 12,
  },
  chips: {
    flexDirection: 'row',
  },
  chipFeveda: {
    borderRadius: 7,
    paddingHorizontal: 8,
    paddingVertical: 3,
  },
  chipText: {
    fontSize: 10,
    fontWeight: '800',
    letterSpacing: 0.5,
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
