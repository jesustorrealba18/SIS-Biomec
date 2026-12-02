import React from 'react';
import { StyleSheet, TextInput, View } from 'react-native';
import AppIcon from './AppIcon';
import { useTheme } from '../context/ThemeContext';

export default function SearchBar({ value, onChangeText, placeholder = 'Buscar...', style }) {
  const { theme } = useTheme();

  return (
    <View style={[styles.box, { backgroundColor: theme.inputBg, borderColor: theme.inputBorder }, style]}>
      <AppIcon name="search" size={13} color={theme.textMuted} />
      <TextInput
        value={value}
        onChangeText={onChangeText}
        placeholder={placeholder}
        placeholderTextColor={theme.textMuted}
        style={[styles.input, { color: theme.text }]}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  box: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    borderWidth: 1,
    borderRadius: 12,
    paddingHorizontal: 12,
    height: 44,
  },
  input: { flex: 1, fontSize: 13.5, paddingVertical: 0 },
});
