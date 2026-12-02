import React from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import PrimaryButton from './PrimaryButton';
import { useTheme } from '../context/ThemeContext';

export default function FormAcciones({ onCancel, onSubmit, submitTitle, hasErrors }) {
  const { theme } = useTheme();

  return (
    <>
      <View style={styles.row}>
        <Pressable onPress={onCancel} style={[styles.btnCancelar, { backgroundColor: theme.cardAlt }]}>
          <Text style={[styles.textoCancelar, { color: theme.textSecondary }]}>Cancelar</Text>
        </Pressable>
        <View style={{ flex: 1 }}>
          <PrimaryButton title={submitTitle} icon="save" onPress={onSubmit} />
        </View>
      </View>

      {hasErrors ? (
        <Text style={[styles.error, { color: theme.dangerText }]}>
          Revise los campos marcados en rojo para continuar.
        </Text>
      ) : null}
    </>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', gap: 10, marginTop: 10, alignItems: 'center' },
  btnCancelar: { borderRadius: 14, paddingHorizontal: 16, paddingVertical: 14 },
  textoCancelar: { fontSize: 11.5, fontWeight: '800', textTransform: 'uppercase' },
  error: { fontSize: 11.5, fontWeight: '600', textAlign: 'center', marginTop: 14 },
});