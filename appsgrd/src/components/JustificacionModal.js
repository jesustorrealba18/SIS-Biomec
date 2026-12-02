import React, { useEffect, useState } from 'react';
import { Modal, Pressable, StyleSheet, Text, TextInput, View } from 'react-native';
import { useTheme } from '../context/ThemeContext';

export default function JustificacionModal({ visible, atleta, onClose, onConfirm }) {
  const { theme } = useTheme();
  const [motivo, setMotivo] = useState('');

  useEffect(() => {
    if (visible) setMotivo('');
  }, [visible]);

  const guardar = () => {
    if (!motivo.trim()) return;
    onConfirm(motivo);
  };

  return (
    <Modal visible={visible} transparent animationType="fade" onRequestClose={onClose}>
      <View style={styles.backdrop}>
        <View style={[styles.box, { backgroundColor: theme.card, borderColor: theme.border }]}>
          <Text style={[styles.title, { color: theme.text }]}>Motivo de Justificación</Text>
          <Text style={[styles.sub, { color: theme.textSecondary }]}>
            Explique el motivo por el cual {atleta?.nombreCompleto || 'el atleta'} no participará:
          </Text>

          <TextInput
            value={motivo}
            onChangeText={setMotivo}
            placeholder="Ej: Reposo médico, trámite académico..."
            placeholderTextColor={theme.textMuted}
            multiline
            numberOfLines={3}
            style={[
              styles.input,
              {
                backgroundColor: theme.inputBg,
                borderColor: theme.inputBorder,
                color: theme.text,
              },
            ]}
          />

          <View style={styles.row}>
            <Pressable onPress={onClose} style={[styles.btn, { backgroundColor: theme.cardAlt }]}>
              <Text style={[styles.btnCancelText, { color: theme.textSecondary }]}>Cancelar</Text>
            </Pressable>
            <Pressable
              onPress={guardar}
              disabled={!motivo.trim()}
              style={[
                styles.btn,
                { backgroundColor: theme.warning, opacity: motivo.trim() ? 1 : 0.4 },
              ]}
            >
              <Text style={styles.btnOkText}>Guardar</Text>
            </Pressable>
          </View>
        </View>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  backdrop: {
    flex: 1,
    backgroundColor: 'rgba(0,0,0,0.6)',
    justifyContent: 'center',
    padding: 20,
  },
  box: { borderRadius: 18, borderWidth: 1, padding: 18, gap: 12 },
  title: { fontSize: 16, fontWeight: '800' },
  sub: { fontSize: 12.5, lineHeight: 18 },
  input: {
    borderWidth: 1,
    borderRadius: 12,
    padding: 12,
    minHeight: 80,
    textAlignVertical: 'top',
    fontSize: 13,
  },
  row: { flexDirection: 'row', justifyContent: 'flex-end', gap: 10 },
  btn: { borderRadius: 10, paddingHorizontal: 16, paddingVertical: 10 },
  btnCancelText: { fontSize: 12, fontWeight: '700' },
  btnOkText: { color: '#ffffff', fontSize: 12, fontWeight: '800' },
});