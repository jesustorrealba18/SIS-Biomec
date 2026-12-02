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
import CampoPassword from '../components/CampoPassword';
import PrimaryButton from '../components/PrimaryButton';
import { REGEX, validarCorreo } from '../utils/validaciones';
import { evaluarFortalezaPassword } from '../utils/seguridad';

export default function RegisterPage({ navigation }) {
  const { theme } = useTheme();
  const insets = useSafeAreaInsets();
  const { registrar } = useAuth();

  const {
    control,
    watch,
    handleSubmit,
    formState: { isSubmitting },
  } = useForm({
    mode: 'onChange',
    reValidateMode: 'onChange',
    defaultValues: {
      nombres: '',
      apellidos: '',
      cedula: '',
      email: '',
      telefono: '',
      usuario: '',
      password: '',
      confirmar: '',
    },
  });

  const passwordActual = watch('password');
  const fortaleza = evaluarFortalezaPassword(passwordActual);

  const onSubmit = (data) => {
    const res = registrar({
      nombres: data.nombres.trim(),
      apellidos: data.apellidos.trim(),
      cedula: data.cedula.trim(),
      email: data.email.trim().toLowerCase(),
      telefono: data.telefono.trim(),
      usuario: data.usuario.trim().toLowerCase(),
      password: data.password,
      rol: 'Entrenador',
      cargo: 'Entrenador de Natación',
      bio: '',
    });

    if (res && !res.ok) {
      Alert.alert('No se pudo crear la cuenta', res.mensaje || 'Verifica los datos ingresados.');
    }
  };

  const onInvalid = () => {
    Alert.alert(
      'Formulario incompleto',
      'Corrige los campos marcados en rojo antes de continuar.'
    );
  };

  return (
    <KeyboardAvoidingView
      style={[styles.root, { backgroundColor: theme.bg }]}
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
    >
      <ScrollView
        contentContainerStyle={[
          styles.scroll,
          { paddingTop: insets.top + 20, paddingBottom: insets.bottom + 24 },
        ]}
        keyboardShouldPersistTaps="handled"
        showsVerticalScrollIndicator={false}
      >
        <Pressable onPress={() => navigation.goBack()} style={styles.back}>
          <AppIcon name="arrow-left" size={20} color={theme.text} />
        </Pressable>

        <Text style={[styles.title, { color: theme.text }]}>Crear cuenta</Text>
        <Text style={[styles.subtitle, { color: theme.textSecondary }]}>
          Completa tus datos para registrarte
        </Text>

        <View style={[styles.card, { backgroundColor: theme.card, borderColor: theme.border }]}>
          <CampoTexto
            control={control}
            name="nombres"
            label="Nombres *"
            placeholder="José Antonio"
            rules={{
              required: 'Obligatorio.',
              minLength: { value: 2, message: 'Mínimo 2 caracteres.' },
              maxLength: { value: 50, message: 'Máximo 50 caracteres.' },
              pattern: { value: REGEX.letras, message: 'Solo letras.' },
            }}
          />
          <CampoTexto
            control={control}
            name="apellidos"
            label="Apellidos *"
            placeholder="Pérez García"
            rules={{
              required: 'Obligatorio.',
              minLength: { value: 2, message: 'Mínimo 2 caracteres.' },
              maxLength: { value: 50, message: 'Máximo 50 caracteres.' },
              pattern: { value: REGEX.letras, message: 'Solo letras.' },
            }}
          />
          <CampoTexto
            control={control}
            name="cedula"
            label="Cédula *"
            placeholder="12345678"
            keyboardType="number-pad"
            maxLength={8}
            rules={{
              required: 'Obligatorio.',
              pattern: { value: /^\d{7,8}$/, message: 'Debe tener 7 u 8 dígitos.' },
            }}
          />
          <CampoTexto
            control={control}
            name="email"
            label="Correo electrónico *"
            placeholder="correo@ejemplo.com"
            keyboardType="email-address"
            autoCapitalize="none"
            autoCorrect={false}
            rules={{
              required: 'El correo electrónico es obligatorio.',
              validate: validarCorreo,
            }}
          />
          <CampoTexto
            control={control}
            name="telefono"
            label="Teléfono *"
            placeholder="04141234567"
            keyboardType="phone-pad"
            maxLength={11}
            rules={{
              required: 'Obligatorio.',
              pattern: { value: /^0\d{10}$/, message: 'Formato: 04141234567' },
            }}
          />
          <CampoTexto
            control={control}
            name="usuario"
            label="Nombre de usuario *"
            placeholder="jperez"
            autoCapitalize="none"
            autoCorrect={false}
            rules={{
              required: 'Obligatorio.',
              minLength: { value: 3, message: 'Mínimo 3 caracteres.' },
              pattern: { value: /^[a-zA-Z0-9_]+$/, message: 'Solo letras, números y _.' },
            }}
          />
          <CampoPassword
            control={control}
            name="password"
            label="Contraseña *"
            placeholder="Mínimo 8 caracteres"
            rules={{
              required: 'Obligatorio.',
              minLength: { value: 8, message: 'Mínimo 8 caracteres.' },
              pattern: {
                value: /^(?=.*[A-Za-z])(?=.*\d).+$/,
                message: 'Debe tener al menos una letra y un número.',
              },
            }}
          />

          {Boolean(passwordActual) && (
            <View style={styles.strengthWrap}>
              <View style={[styles.strengthTrack, { backgroundColor: theme.border }]}>
                <View
                  style={[
                    styles.strengthFill,
                    { width: fortaleza.porcentaje, backgroundColor: fortaleza.color },
                  ]}
                />
              </View>
              <Text style={[styles.strengthLabel, { color: fortaleza.color }]}>
                Seguridad: {fortaleza.label}
              </Text>
            </View>
          )}

          <CampoPassword
            control={control}
            name="confirmar"
            label="Confirmar contraseña *"
            placeholder="Repite la contraseña"
            rules={{
              required: 'Debes confirmar.',
              validate: (v, valores) =>
                v === valores.password || 'Las contraseñas no coinciden.',
            }}
          />

          <PrimaryButton
            title={isSubmitting ? 'Creando...' : 'Crear cuenta'}
            icon="user-plus"
            onPress={handleSubmit(onSubmit, onInvalid)}
            disabled={isSubmitting}
          />
        </View>
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1 },
  scroll: { paddingHorizontal: 20 },
  back: { width: 40, height: 40, justifyContent: 'center', marginBottom: 12 },
  title: { fontSize: 26, fontWeight: '900', letterSpacing: -0.5 },
  subtitle: { fontSize: 13, marginTop: 4, marginBottom: 20 },
  card: { borderWidth: 1, borderRadius: 20, padding: 22 },
  strengthWrap: { marginTop: -8, marginBottom: 14 },
  strengthTrack: { height: 5, borderRadius: 4, overflow: 'hidden' },
  strengthFill: { height: '100%', borderRadius: 4 },
  strengthLabel: { fontSize: 11, fontWeight: '700', marginTop: 4, textAlign: 'right' },
});