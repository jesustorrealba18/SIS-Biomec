import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { useTheme } from '../context/ThemeContext';

export default function FormSection({ title, children }) {
  const { theme } = useTheme();

  return (
    <View style={[styles.box, { backgroundColor: theme.cardAlt, borderColor: theme.border }]}>
      {title ? <Text style={[styles.title, { color: theme.primary }]}>{title}</Text> : null}
      {children}
    </View>
  );
}

const styles = StyleSheet.create({
  box: { borderWidth: 1, borderRadius: 14, padding: 14, marginBottom: 14 },
  title: { fontSize: 10, fontWeight: '800', letterSpacing: 1.1, marginBottom: 10 },
});