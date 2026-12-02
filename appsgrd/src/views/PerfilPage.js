import React from 'react';
import {
  Alert, Pressable, ScrollView, StyleSheet, Switch, Text, View,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import AppIcon from '../components/AppIcon';
import { useTheme } from '../context/ThemeContext';
import { useAuth } from '../hooks/useAuth';
import StatCard from '../components/StatCard';
import PrimaryButton from '../components/PrimaryButton';

function InfoRow({ icon, label, value, theme, last }) {
  return (
    <View
      style={[
        styles.infoRow,
        !last && { borderBottomWidth: 1, borderBottomColor: theme.border },
      ]}
    >
      <AppIcon name={icon} size={14} color={theme.textMuted} style={{ width: 22 }} />
      <Text style={[styles.infoLabel, { color: theme.textSecondary }]}>{label}</Text>
      <Text style={[styles.infoValue, { color: theme.text }]} numberOfLines={1}>
        {value || '—'}
      </Text>
    </View>
  );
}

export default function PerfilPage({ navigation }) {
  const { theme, isDark, toggleTheme } = useTheme();
  const insets = useSafeAreaInsets();
  const { usuarioActual, cerrarSesion, editarPerfil } = useAuth();

  if (!usuarioActual) return null;

  const modoCrono = usuarioActual.configuracion?.cronoMode || 'manual';

  const confirmarCerrar = () => {
    Alert.alert(
      'Cerrar sesión',
      '¿Estás seguro de que quieres cerrar sesión?',
      [
        { text: 'Cancelar', style: 'cancel' },
        { text: 'Cerrar sesión', style: 'destructive', onPress: cerrarSesion },
      ]
    );
  };

  const cambiarModoCrono = (modo) => {
    editarPerfil({
      configuracion: {
        ...usuarioActual.configuracion,
        cronoMode: modo,
      },
    });
  };

  const iniciales = usuarioActual.avatarIniciales ||
    `${usuarioActual.nombres?.[0] || ''}${usuarioActual.apellidos?.[0] || ''}`.toUpperCase();

  return (
    <ScrollView
      style={{ flex: 1, backgroundColor: theme.bg }}
      contentContainerStyle={[
        styles.scroll,
        { paddingTop: insets.top + 16, paddingBottom: insets.bottom + 32 },
      ]}
      showsVerticalScrollIndicator={false}
    >
      <Pressable
        onPress={() => navigation.toggleDrawer?.()}
        style={styles.menuBtn}
      >
        <AppIcon name="bars" size={22} color={theme.text} />
      </Pressable>

      <View style={styles.header}>
        <View style={[styles.avatar, { backgroundColor: theme.primary }]}>
          <Text style={styles.avatarTxt}>{iniciales}</Text>
        </View>
        <Text style={[styles.nombre, { color: theme.text }]}>
          {usuarioActual.nombres} {usuarioActual.apellidos}
        </Text>
        <View style={[styles.rolChip, { backgroundColor: theme.primarySoft }]}>
          <AppIcon name="id-badge" size={11} color={theme.primary} />
          <Text style={[styles.rolTxt, { color: theme.primary }]}>
            {usuarioActual.rol}
          </Text>
        </View>
        {usuarioActual.bio ? (
          <Text style={[styles.bio, { color: theme.textSecondary }]}>
            {usuarioActual.bio}
          </Text>
        ) : null}
      </View>

      <View style={styles.statsRow}>
        <StatCard icon="calendar-check" value="142" label="Sesiones" color="#4f46e5" />
        <StatCard icon="swimmer" value="18" label="Atletas" color="#10b981" />
        <StatCard icon="trophy" value="6" label="Logros" color="#f59e0b" />
      </View>

      <View style={[styles.section, { backgroundColor: theme.card, borderColor: theme.border }]}>
        <Text style={[styles.sectionTitle, { color: theme.text }]}>Información personal</Text>
        <InfoRow icon="envelope" label="Correo" value={usuarioActual.email} theme={theme} />
        <InfoRow icon="phone" label="Teléfono" value={usuarioActual.telefono} theme={theme} />
        <InfoRow icon="id-card" label="Cédula" value={usuarioActual.cedula} theme={theme} />
        <InfoRow icon="user" label="Usuario" value={`@${usuarioActual.usuario}`} theme={theme} />
        <InfoRow icon="briefcase" label="Cargo" value={usuarioActual.cargo} theme={theme} />
        <InfoRow icon="calendar" label="Registro" value={usuarioActual.fechaRegistro} theme={theme} last />
      </View>

      <View style={[styles.section, { backgroundColor: theme.card, borderColor: theme.border }]}>
        <Text style={[styles.sectionTitle, { color: theme.text }]}>Preferencias</Text>
        <View style={styles.row}>
          <AppIcon name={isDark ? 'moon' : 'sun'} size={16} color={theme.textSecondary} />
          <Text style={[styles.rowLabel, { color: theme.text }]}>Modo oscuro</Text>
          <Switch
            value={isDark}
            onValueChange={toggleTheme}
            trackColor={{ false: theme.border, true: theme.primary }}
          />
        </View>
        <View style={styles.row}>
          <AppIcon name="bell" size={16} color={theme.textSecondary} />
          <Text style={[styles.rowLabel, { color: theme.text }]}>Notificaciones</Text>
          <Switch
            value={!!usuarioActual.configuracion?.notificaciones}
            onValueChange={() => editarPerfil({
              configuracion: {
                ...usuarioActual.configuracion,
                notificaciones: !usuarioActual.configuracion?.notificaciones,
              },
            })}
            trackColor={{ false: theme.border, true: theme.primary }}
          />
        </View>
        <View style={styles.row}>
          <AppIcon name="fingerprint" size={16} color={theme.textSecondary} />
          <Text style={[styles.rowLabel, { color: theme.text }]}>Acceso biométrico</Text>
          <Switch
            value={!!usuarioActual.configuracion?.biometria}
            onValueChange={() => editarPerfil({
              configuracion: {
                ...usuarioActual.configuracion,
                biometria: !usuarioActual.configuracion?.biometria,
              },
            })}
            trackColor={{ false: theme.border, true: theme.primary }}
          />
        </View>

        <View style={[styles.cronoBox, { borderTopColor: theme.border }]}>
          <View style={styles.cronoHeader}>
            <AppIcon name="stopwatch" size={15} color={theme.primary} />
            <Text style={[styles.rowLabel, { color: theme.text }]}>Modo de cronómetro</Text>
          </View>
          <View style={[styles.segment, { backgroundColor: theme.bg, borderColor: theme.border }]}>
            {[
              { key: 'manual', label: 'Manual', icon: 'keyboard' },
              { key: 'live', label: 'En Vivo', icon: 'stopwatch' },
            ].map((opt) => {
              const activo = modoCrono === opt.key;
              return (
                <Pressable
                  key={opt.key}
                  onPress={() => cambiarModoCrono(opt.key)}
                  style={[styles.segBtn, activo && { backgroundColor: theme.primary }]}
                >
                  <AppIcon name={opt.icon} size={12} color={activo ? '#fff' : theme.textSecondary} />
                  <Text style={[styles.segTxt, { color: activo ? '#fff' : theme.textSecondary }]}>
                    {opt.label}
                  </Text>
                </Pressable>
              );
            })}
          </View>
        </View>
      </View>

      <PrimaryButton
        title="Editar perfil"
        icon="pencil"
        onPress={() => navigation.navigate('PerfilEdit')}
      />
      <View style={{ height: 12 }} />
      <PrimaryButton title="Cerrar sesión" icon="sign-out" secondary onPress={confirmarCerrar} />
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  scroll: { paddingHorizontal: 20 },
  menuBtn: { width: 40, height: 40, justifyContent: 'center', marginBottom: 4 },
  header: { alignItems: 'center', marginBottom: 22 },
  avatar: {
    width: 92, height: 92, borderRadius: 46,
    alignItems: 'center', justifyContent: 'center', marginBottom: 14,
    shadowColor: '#4f46e5', shadowOpacity: 0.35, shadowRadius: 18, elevation: 6,
  },
  avatarTxt: { color: '#fff', fontSize: 30, fontWeight: '900' },
  nombre: { fontSize: 22, fontWeight: '900', textAlign: 'center' },
  rolChip: {
    flexDirection: 'row', alignItems: 'center', gap: 6,
    paddingHorizontal: 12, paddingVertical: 6,
    borderRadius: 999, marginTop: 8,
  },
  rolTxt: {
    fontSize: 11, fontWeight: '800',
    letterSpacing: 0.4, textTransform: 'uppercase',
  },
  bio: {
    fontSize: 12, textAlign: 'center',
    marginTop: 12, lineHeight: 17, paddingHorizontal: 8,
  },
  statsRow: { flexDirection: 'row', gap: 10, marginBottom: 20 },
  section: { borderWidth: 1, borderRadius: 18, padding: 18, marginBottom: 16 },
  sectionTitle: {
    fontSize: 14, fontWeight: '800', marginBottom: 12,
    textTransform: 'uppercase', letterSpacing: 0.5,
  },
  infoRow: {
    flexDirection: 'row', alignItems: 'center',
    paddingVertical: 12, gap: 10,
  },
  infoLabel: { fontSize: 12, flex: 1 },
  infoValue: { fontSize: 13, fontWeight: '700', maxWidth: '55%', textAlign: 'right' },
  row: {
    flexDirection: 'row', alignItems: 'center',
    paddingVertical: 12, gap: 12,
  },
  rowLabel: { flex: 1, fontSize: 13, fontWeight: '600' },
  cronoBox: { borderTopWidth: 1, paddingTop: 14, marginTop: 4, gap: 10 },
  cronoHeader: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  segment: { flexDirection: 'row', borderWidth: 1, borderRadius: 12, padding: 4 },
  segBtn: {
    flex: 1, flexDirection: 'row', alignItems: 'center', justifyContent: 'center',
    gap: 6, paddingVertical: 9, borderRadius: 9,
  },
  segTxt: { fontSize: 12, fontWeight: '800' },
});