import React, { useState } from 'react';
import { Pressable, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';
import AppIcon from './AppIcon';
import { useTheme } from '../context/ThemeContext';

export default function QrScannerCard({
  activa,
  procesando,
  mensaje,
  onToggle,
  onScanToken,
  convocados = [],
}) {
  const { theme } = useTheme();
  const [tokenManual, setTokenManual] = useState('');

  const enviarToken = () => {
    if (!tokenManual.trim()) return;
    onScanToken(tokenManual);
    setTokenManual('');
  };

  return (
    <View style={[styles.card, { backgroundColor: theme.card, borderColor: theme.border }]}>
      <View style={styles.header}>
        <AppIcon name="qrcode" size={14} color={theme.primary} />
        <Text style={[styles.headerTitle, { color: theme.primary }]}>ESCÁNER DE CARNET QR</Text>
      </View>

      <View
        style={[
          styles.visor,
          {
            backgroundColor: activa ? '#090d16' : theme.cardAlt,
            borderColor: activa ? theme.success : theme.border,
          },
        ]}
      >
        <AppIcon
          name={activa ? 'qrcode' : 'video-slash'}
          size={36}
          color={activa ? theme.success : theme.textMuted}
        />
        <Text style={[styles.visorText, { color: activa ? '#ffffff' : theme.textMuted }]}>
          {activa ? 'Marco de Lectura Activo' : 'Cámara en espera'}
        </Text>

        {activa && (
          <View style={styles.simuladorBox}>
            <View style={styles.inputRow}>
              <TextInput
                value={tokenManual}
                onChangeText={setTokenManual}
                placeholder="Token o cédula (ej: QR-a1)"
                placeholderTextColor="#94a3b8"
                style={styles.inputToken}
              />
              <Pressable
                onPress={enviarToken}
                disabled={procesando}
                style={[styles.btnLeer, { backgroundColor: theme.success }]}
              >
                <Text style={styles.btnLeerText}>Leer</Text>
              </Pressable>
            </View>

            {convocados.length > 0 && (
              <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.chipsRow}>
                {convocados.map((a) => (
                  <Pressable
                    key={a.id}
                    onPress={() => onScanToken(`QR-${a.id}`)}
                    style={[styles.qrChip, a.esInmutableQR && { opacity: 0.4 }]}
                  >
                    <AppIcon name="qrcode" size={10} color="#a5b4fc" />
                    <Text style={styles.qrChipText}>{a.nombres}</Text>
                  </Pressable>
                ))}
              </ScrollView>
            )}
          </View>
        )}
      </View>

      <Pressable
        onPress={onToggle}
        style={[
          styles.btnCamara,
          { backgroundColor: activa ? theme.danger : theme.primary },
        ]}
      >
        <AppIcon name={activa ? 'times-circle' : 'camera'} size={14} color="#ffffff" />
        <Text style={styles.btnCamaraText}>
          {activa ? 'Detener Cámara' : 'Activar Cámara'}
        </Text>
      </Pressable>

      <Text style={[styles.estadoText, { color: activa ? theme.success : theme.textMuted }]}>
        {mensaje}
      </Text>
    </View>
  );
}

const styles = StyleSheet.create({
  card: { borderRadius: 18, borderWidth: 1, padding: 16, alignItems: 'center' },
  header: { flexDirection: 'row', alignItems: 'center', gap: 8, marginBottom: 12 },
  headerTitle: { fontSize: 11, fontWeight: '800', letterSpacing: 1.1 },
  visor: {
    width: '100%',
    minHeight: 150,
    borderRadius: 14,
    borderWidth: 2,
    alignItems: 'center',
    justifyContent: 'center',
    padding: 14,
    gap: 8,
    marginBottom: 12,
  },
  visorText: { fontSize: 12.5, fontWeight: '700' },
  simuladorBox: { width: '100%', gap: 8, marginTop: 6 },
  inputRow: { flexDirection: 'row', gap: 6 },
  inputToken: {
    flex: 1,
    backgroundColor: '#1e293b',
    color: '#ffffff',
    borderRadius: 8,
    paddingHorizontal: 10,
    height: 36,
    fontSize: 12,
  },
  btnLeer: { borderRadius: 8, paddingHorizontal: 14, justifyContent: 'center' },
  btnLeerText: { color: '#ffffff', fontSize: 11.5, fontWeight: '800' },
  chipsRow: { flexDirection: 'row', gap: 6, paddingTop: 2 },
  qrChip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: 'rgba(99,102,241,0.22)',
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 4,
  },
  qrChipText: { color: '#e0e7ff', fontSize: 10.5, fontWeight: '700' },
  btnCamara: {
    width: '100%',
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    paddingVertical: 12,
    borderRadius: 12,
  },
  btnCamaraText: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '800',
    textTransform: 'uppercase',
    letterSpacing: 0.8,
  },
  estadoText: { fontSize: 11, fontWeight: '600', marginTop: 10 },
});