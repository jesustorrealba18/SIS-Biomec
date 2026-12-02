import React from 'react';
import { Pressable, ScrollView, StyleSheet, Text } from 'react-native';
import AppIcon from './AppIcon';
import { useTheme } from '../context/ThemeContext';

export default function ActiveFilterChips({ items, onRemove }) {
  const { theme } = useTheme();
  if (!items || items.length === 0) return null;

  return (
    <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.row}>
      {items.map((item) => (
        <Pressable
          key={item.key}
          onPress={() => onRemove(item.key)}
          style={[styles.chip, { backgroundColor: theme.primarySoft, borderColor: theme.primary }]}
        >
          <Text style={[styles.text, { color: theme.primary }]}>{item.label}</Text>
          <AppIcon name="times" size={10} color={theme.primary} />
        </Pressable>
      ))}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', gap: 6, paddingTop: 2 },
  chip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    borderWidth: 1,
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 4,
  },
  text: { fontSize: 11, fontWeight: '700' },
});