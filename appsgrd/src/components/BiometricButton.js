import React from 'react';
import { ActivityIndicator, Pressable, StyleSheet, Text } from 'react-native';
import AppIcon from './AppIcon';
import { useTheme } from '../context/ThemeContext';

export default function BiometricButton({ onPress, disabled, loading }) {
  const { theme } = useTheme();
  return (
    <Pressable
      onPress={onPress}
      disabled={disabled || loading}
      style={({ pressed }) => [
        styles.btn,
        { borderColor: theme.primary },
        pressed && { opacity: 0.7 },
        (disabled || loading) && { opacity: 0.4 },
      ]}
    >
      {loading ? (
        <ActivityIndicator color={theme.primary} />
      ) : (
        <AppIcon name="fingerprint" size={30} color={theme.primary} />
      )}
      <Text style={[styles.txt, { color: theme.primary }]}>
        {loading ? 'Verificando huella...' : 'Entrar con huella'}
      </Text>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  btn: {
    alignItems: 'center', justifyContent: 'center', gap: 6,
    borderWidth: 1.5, borderRadius: 14, paddingVertical: 14,
  },
  txt: {
    fontSize: 11, fontWeight: '800',
    textTransform: 'uppercase', letterSpacing: 0.8,
  },
});