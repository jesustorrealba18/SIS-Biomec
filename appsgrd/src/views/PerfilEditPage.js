import React from 'react';
import {
  Alert, KeyboardAvoidingView, Platform, Pressable, ScrollView,
  StyleSheet, Text, View,
} from 'react-native';
import { useForm } from 'react-hook-form';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import AppIcon from '../components/AppIcon';
import { useTheme } from '../context/ThemeContext';
import { useAuth } from '../hooks/useAuth';
import CampoTexto from '../components/CampoTexto';
import PrimaryButton from '../components/PrimaryButton';

export default function PerfilEditPage({ navigation }) {
  const { theme } = useTheme();
  const insets = useSafeAreaInsets();
  const { usuarioActual, editarPerfil } = useAuth();
  const { control, handleSubmit, formState: { isSubmitting } } = useForm({
    defaultValues: {
      nombres: usuarioActual?.nombres || '',
      apellidos: usuarioActual?.apellidos || '',
      email: usuarioActual?.email || '',
      telefono: usuarioActual?.telefono || '',
      cargo: usuarioActual?.cargo || '',
      bio: usuarioActual?.bio || '',
    },
  });

  const onSubmit = (data) => {
    editarPerfil({
      nombres: data.nombres.trim(),
      apellidos: data.apellidos.trim(),
      email: data.email.trim().toLowerCase(),
      telefono: data.telefono.trim(),
      cargo: data.cargo.trim(),
      bio: data.bio.trim(),
      avatarIniciales:
        `${data.nombres[0] || ''}${data.apellidos[0] || ''}`.toUpperCase(),
    });
    Alert.alert('Perfil actualizado', 'Tus datos se guardaron correctamente.', [
      { text: 'OK', onPress: () => navigation.goBack() },
    ]);
  };

  return (
    <KeyboardAvoidingView
      style={[styles.root, { backgroundColor: theme.bg }]}
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
    >
      <ScrollView
        contentContainerStyle={[
          styles.scroll,
          { paddingTop: insets.top + 16, paddingBottom: insets.bottom + 24 },
        ]}
        keyboardShouldPersistTaps="handled"
        showsVerticalScrollIndicator={false}
      >
        <View style={styles.topRow}>
          <Pressable onPress={() => navigation.goBack()} style={{ padding: 6 }}>
            <AppIcon name="arrow-left" size={20} color={theme.text} />
          </Pressable>
          <Text style={[styles.title, { color: theme.text }]}>Editar perfil</Text>
          <View style={{ width: 32 }} />
        </View>

        <View style={[styles.card, { backgroundColor: theme.card, borderColor: theme.border }]}>
          <CampoTexto
            control={control} name="nombres" label="Nombres"
            rules={{
              required: 'Obligatorio.',
              minLength: { value: 2, message: 'Mínimo 2 caracteres.' },
              pattern: { value: /^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/, message: 'Solo letras.' },
            }}
          />
          <CampoTexto
            control={control} name="apellidos" label="Apellidos"
            rules={{
              required: 'Obligatorio.',
              minLength: { value: 2, message: 'Mínimo 2 caracteres.' },
              pattern: { value: /^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/, message: 'Solo letras.' },
            }}
          />
          <CampoTexto
            control={control} name="email" label="Correo"
            keyboardType="email-address" autoCapitalize="none"
            rules={{
              required: 'Obligatorio.',
              pattern: { value: /^[^\s@]+@[^\s@]+\.[^\s@]+$/, message: 'Formato inválido.' },
            }}
          />
          <CampoTexto
            control={control} name="telefono" label="Teléfono"
            keyboardType="phone-pad" maxLength={11}
            rules={{
              required: 'Obligatorio.',
              pattern: { value: /^0\d{10}$/, message: 'Formato: 04141234567' },
            }}
          />
          <CampoTexto
            control={control} name="cargo" label="Cargo"
            rules={{ required: 'Obligatorio.' }}
          />
          <CampoTexto
            control={control} name="bio" label="Biografía"
            multiline numberOfLines={4}
            style={{ minHeight: 90, textAlignVertical: 'top' }}
            rules={{ maxLength: { value: 200, message: 'Máximo 200 caracteres.' } }}
          />
        </View>

        <PrimaryButton
          title={isSubmitting ? 'Guardando...' : 'Guardar cambios'}
          icon="save"
          onPress={handleSubmit(onSubmit)}
          disabled={isSubmitting}
        />
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1 },
  scroll: { paddingHorizontal: 20 },
  topRow: {
    flexDirection: 'row', alignItems: 'center',
    justifyContent: 'space-between', marginBottom: 20,
  },
  title: { fontSize: 20, fontWeight: '800' },
  card: { borderWidth: 1, borderRadius: 20, padding: 22, marginBottom: 20 },
});