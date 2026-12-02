import React, { useState } from 'react';
import {
  Alert, KeyboardAvoidingView, Platform, Pressable, ScrollView,
  StyleSheet, Switch, Text, View,
} from 'react-native';
import { useForm } from 'react-hook-form';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import AppIcon from '../components/AppIcon';
import { useTheme } from '../context/ThemeContext';
import { useAuth } from '../hooks/useAuth';
import CampoTexto from '../components/CampoTexto';
import CampoPassword from '../components/CampoPassword';
import PrimaryButton from '../components/PrimaryButton';
import BiometricButton from '../components/BiometricButton';

export default function LoginPage({ navigation }) {
  const { theme } = useTheme();
  const insets = useSafeAreaInsets();
  const { login, loginBiometrico, hayBiometriaDisponible } = useAuth();
  const { control, handleSubmit, formState: { isSubmitting } } = useForm({
    defaultValues: { usuario: '', password: '' },
  });
  const [recordarme, setRecordarme] = useState(true);
  const [verificandoHuella, setVerificandoHuella] = useState(false);

  const onSubmit = (data) => {
    const res = login({ usuario: data.usuario, password: data.password });
    if (!res.ok) Alert.alert('Acceso denegado', res.mensaje);
  };

  const onBiometrico = async () => {
    setVerificandoHuella(true);
    const res = await loginBiometrico();
    setVerificandoHuella(false);
    if (!res.ok) Alert.alert('Biometría', res.mensaje);
  };

  return (
    <KeyboardAvoidingView
      style={[styles.root, { backgroundColor: theme.bg }]}
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
    >
      <ScrollView
        contentContainerStyle={[
          styles.scroll,
          { paddingTop: insets.top + 32, paddingBottom: insets.bottom + 24 },
        ]}
        keyboardShouldPersistTaps="handled"
        showsVerticalScrollIndicator={false}
      >
        <View style={styles.hero}>
          <View style={[styles.logo, { backgroundColor: theme.primary }]}>
            <AppIcon name="swimmer" size={44} color="#ffffff" />
          </View>
          <Text style={[styles.title, { color: theme.text }]}>SGRD</Text>
          <Text style={[styles.subtitle, { color: theme.textSecondary }]}>
            Sistema de Gestión Deportiva
          </Text>
        </View>

        <View style={[styles.card, { backgroundColor: theme.card, borderColor: theme.border }]}>
          <Text style={[styles.cardTitle, { color: theme.text }]}>Iniciar Sesión</Text>
          <Text style={[styles.cardSub, { color: theme.textSecondary }]}>
            Ingresa tus credenciales para continuar
          </Text>

          <CampoTexto
            control={control}
            name="usuario"
            label="Usuario o correo"
            placeholder="entrenador"
            autoCapitalize="none"
            autoCorrect={false}
            keyboardType="email-address"
            rules={{
              required: 'Debes ingresar tu usuario o correo.',
              minLength: { value: 3, message: 'Mínimo 3 caracteres.' },
            }}
          />

          <CampoPassword
            control={control}
            name="password"
            label="Contraseña"
            placeholder="••••••••"
            rules={{
              required: 'Debes ingresar tu contraseña.',
              minLength: { value: 6, message: 'Mínimo 6 caracteres.' },
            }}
          />

          <View style={styles.rowSwitch}>
            <Text style={[styles.switchLabel, { color: theme.textSecondary }]}>
              Recordarme
            </Text>
            <Switch
              value={recordarme}
              onValueChange={setRecordarme}
              trackColor={{ false: theme.border, true: theme.primary }}
            />
          </View>

          <PrimaryButton
            title={isSubmitting ? 'Ingresando...' : 'Iniciar Sesión'}
            icon="sign-in"
            onPress={handleSubmit(onSubmit)}
            disabled={isSubmitting}
          />

          {hayBiometriaDisponible && (
            <View style={{ marginTop: 18 }}>
              <View style={[styles.divider, { backgroundColor: theme.border }]} />
              <BiometricButton onPress={onBiometrico} loading={verificandoHuella} />
            </View>
          )}

          <Pressable
            onPress={() => navigation.navigate('Register')}
            style={({ pressed }) => [styles.linkWrap, pressed && { opacity: 0.6 }]}
          >
            <Text style={[styles.link, { color: theme.textSecondary }]}>
              ¿No tienes cuenta?{' '}
              <Text style={{ color: theme.primary, fontWeight: '800' }}>Regístrate</Text>
            </Text>
          </Pressable>
        </View>

        <View style={styles.hint}>
          <AppIcon name="info-circle" size={12} color={theme.textMuted} />
          <Text style={[styles.hintText, { color: theme.textMuted }]}>
            Demo: <Text style={{ fontWeight: '700' }}>entrenador / entrenador123</Text>
          </Text>
        </View>
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1 },
  scroll: { paddingHorizontal: 20 },
  hero: { alignItems: 'center', marginBottom: 28 },
  logo: {
    width: 84, height: 84, borderRadius: 24,
    alignItems: 'center', justifyContent: 'center', marginBottom: 14,
    shadowColor: '#4f46e5', shadowOpacity: 0.4, shadowRadius: 20, elevation: 8,
  },
  title: { fontSize: 30, fontWeight: '900', letterSpacing: -0.8 },
  subtitle: { fontSize: 13, marginTop: 4 },
  card: { borderWidth: 1, borderRadius: 20, padding: 22 },
  cardTitle: { fontSize: 20, fontWeight: '800' },
  cardSub: { fontSize: 12, marginTop: 4, marginBottom: 20 },
  rowSwitch: {
    flexDirection: 'row', justifyContent: 'space-between',
    alignItems: 'center', marginBottom: 20,
  },
  switchLabel: { fontSize: 13, fontWeight: '600' },
  divider: { height: 1, marginBottom: 16 },
  linkWrap: { alignItems: 'center', marginTop: 20 },
  link: { fontSize: 13 },
  hint: {
    flexDirection: 'row', alignItems: 'center',
    justifyContent: 'center', gap: 6, marginTop: 20,
  },
  hintText: { fontSize: 11 },
});