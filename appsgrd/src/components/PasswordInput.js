import React, { useState } from 'react';
import { Pressable, StyleSheet, Text, TextInput, View } from 'react-native';
import AppIcon from './AppIcon';
import { useTheme } from '../context/ThemeContext';

export default function PasswordInput({ label, error, value, onChangeText, ...rest }) {
  const { theme } = useTheme();
  const [visible, setVisible] = useState(false);

  return (
    <View style={styles.container}>
      {label ? <Text style={[styles.label, { color: theme.primary }]}>{label}</Text> : null}
      <View
        style={[
          styles.wrap,
          {
            backgroundColor: theme.inputBg,
            borderColor: error ? theme.danger : theme.inputBorder,
          },
        ]}
      >
        <TextInput
          {...rest}
          value={value}
          onChangeText={onChangeText}
          secureTextEntry={!visible}
          placeholderTextColor={theme.textMuted}
          style={[styles.input, { color: theme.text }]}
        />
        <Pressable onPress={() => setVisible((v) => !v)} hitSlop={10} style={styles.eye}>
          <AppIcon name={visible ? 'eye-slash' : 'eye'} size={16} color={theme.textMuted} />
        </Pressable>
      </View>
      {error ? <Text style={[styles.error, { color: theme.dangerText }]}>• {error}</Text> : null}
    </View>
  );
}

const styles = StyleSheet.create({
  container: { marginBottom: 14 },
  label: {
    fontSize: 10, fontWeight: '800', letterSpacing: 1.2,
    textTransform: 'uppercase', marginBottom: 6,
  },
  wrap: {
    flexDirection: 'row', alignItems: 'center',
    borderWidth: 1, borderRadius: 12, paddingHorizontal: 14,
  },
  input: { flex: 1, fontSize: 14, paddingVertical: 12 },
  eye: { padding: 6 },
  error: { fontSize: 11, fontWeight: '600', marginTop: 5 },
});