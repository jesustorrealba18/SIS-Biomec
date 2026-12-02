import React, { useState } from 'react';
import { Pressable, StyleSheet, Text, TextInput, View } from 'react-native';
import { Controller } from 'react-hook-form';
import AppIcon from './AppIcon';
import { useTheme } from '../context/ThemeContext';

export default function CampoPassword({
  control,
  name,
  rules,
  label,
  placeholder = '••••••••',
  onChangeExtra,
}) {
  const { theme } = useTheme();
  const [visible, setVisible] = useState(false);

  return (
    <Controller
      control={control}
      name={name}
      rules={rules}
      render={({ field: { onChange, onBlur, value }, fieldState: { error } }) => (
        <View style={styles.wrapper}>
          {label ? (
            <Text style={[styles.label, { color: theme.textSecondary }]}>{label}</Text>
          ) : null}

          <View
            style={[
              styles.inputBox,
              {
                backgroundColor: theme.inputBg,
                borderColor: error ? theme.danger : theme.inputBorder,
              },
            ]}
          >
            <AppIcon name="key" size={14} color={theme.textMuted} />
            <TextInput
              value={value ?? ''}
              onChangeText={(txt) => {
                onChange(txt);
                onChangeExtra?.(txt);
              }}
              onBlur={onBlur}
              placeholder={placeholder}
              placeholderTextColor={theme.textMuted}
              secureTextEntry={!visible}
              autoCapitalize="none"
              style={[styles.input, { color: theme.text }]}
            />
            <Pressable onPress={() => setVisible((prev) => !prev)} style={styles.eyeBtn}>
              <AppIcon name={visible ? 'eye-slash' : 'eye'} size={15} color={theme.textSecondary} />
            </Pressable>
          </View>

          {error?.message ? (
            <Text style={[styles.error, { color: theme.dangerText }]}>{error.message}</Text>
          ) : null}
        </View>
      )}
    />
  );
}

const styles = StyleSheet.create({
  wrapper: { marginBottom: 14 },
  label: {
    fontSize: 11,
    fontWeight: '800',
    textTransform: 'uppercase',
    letterSpacing: 0.7,
    marginBottom: 6,
  },
  inputBox: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    borderWidth: 1,
    borderRadius: 12,
    paddingHorizontal: 12,
    height: 48,
  },
  input: { flex: 1, fontSize: 14, paddingVertical: 0 },
  eyeBtn: { padding: 6 },
  error: { fontSize: 11, fontWeight: '600', marginTop: 4 },
});