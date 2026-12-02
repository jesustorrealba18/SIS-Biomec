import React from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import AppIcon from './AppIcon';
import { useTheme } from '../context/ThemeContext';

export default function CaptchaBox({ codigo, onRefresh }) {
  const { theme } = useTheme();

  return (
    <View style={styles.row}>
      <View style={[styles.badge, { backgroundColor: theme.cardAlt, borderColor: theme.primary }]}>
        <Text style={[styles.code, { color: theme.primary }]}>{codigo}</Text>
      </View>
      <Pressable
        onPress={onRefresh}
        style={[styles.refreshBtn, { backgroundColor: theme.cardAlt, borderColor: theme.border }]}
      >
        <AppIcon name="sync" size={14} color={theme.primary} />
        <Text style={[styles.refreshText, { color: theme.textSecondary }]}>Nuevo</Text>
      </Pressable>
    </View>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', alignItems: 'center', gap: 10, marginBottom: 10 },
  badge: {
    flex: 1,
    height: 44,
    borderRadius: 12,
    borderWidth: 1,
    borderStyle: 'dashed',
    alignItems: 'center',
    justifyContent: 'center',
  },
  code: {
    fontSize: 18,
    fontWeight: '900',
    letterSpacing: 6,
    fontStyle: 'italic',
  },
  refreshBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    height: 44,
    paddingHorizontal: 14,
    borderRadius: 12,
    borderWidth: 1,
  },
  refreshText: { fontSize: 12, fontWeight: '700' },
});