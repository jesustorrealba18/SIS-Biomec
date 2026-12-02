import React, { useMemo, useState } from 'react';
import { Alert, KeyboardAvoidingView, Platform, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import AppIcon from '../components/AppIcon';
import { useDispatch, useSelector } from 'react-redux';
import { completarSesion } from '../store/slices/sesionesSlice';
import Header from '../components/Header';
import CampoTexto from '../components/CampoTexto';
import PrimaryButton from '../components/PrimaryButton';
import { useTheme } from '../context/ThemeContext';
import { useForm } from 'react-hook-form';

const VALORES_INICIALES = {
  volumenEjecutado: '',
  observacionesEjecucion: '',
};

export default function SesionCompletarPage({ route, navigation }) {
  const { theme } = useTheme();
  const dispatch = useDispatch();
  const sesiones = useSelector((state) => state.sesiones);
  const id = route.params?.id;

  const sesion = useMemo(
    () => sesiones.find((item) => item.id === id),
    [sesiones, id]
  );

  const { control, handleSubmit, formState: { errors } } = useForm({
    defaultValues: sesion
      ? {
          volumenEjecutado: String(sesion.volumenPlanificado ?? ''),
          observacionesEjecucion: sesion.observacionesEjecucion || '',
        }
      : VALORES_INICIALES,
    mode: 'onBlur',
  });

  const guardar = (datos) => {
    dispatch(
      completarSesion({
        id,
        volumenEjecutado: Number(datos.volumenEjecutado),
        observacionesEjecucion: datos.observacionesEjecucion,
      })
    );
    Alert.alert('Sesión completada', 'El cierre de sesión se registró correctamente.', [
      { text: 'Aceptar', onPress: () => navigation.goBack() },
    ]);
  };

  if (!sesion) {
    return (
      <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]} edges={['left', 'right']}>
        <Header title="Completar Sesión" icon="check-circle" showBack />
        <View style={styles.centro}>
          <Text style={{ color: theme.textSecondary }}>Sesión no encontrada.</Text>
        </View>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]} edges={['left', 'right']}>
      <Header title="Completar Sesión" icon="check-circle" showBack />
      <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={{ flex: 1 }}>
        <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
          <View style={[styles.card, { backgroundColor: theme.card, borderColor: theme.border }]}>
            <View style={styles.titleRow}>
              <View style={[styles.titleIcon, { backgroundColor: theme.success }]}>
                <AppIcon name="check-circle" size={16} color="#ffffff" />
              </View>
              <Text style={[styles.title, { color: theme.text }]}>Cierre de Sesión</Text>
            </View>

            <View style={[styles.resumen, { backgroundColor: theme.cardAlt, borderColor: theme.border }]}>
              <Text style={[styles.resumenLinea, { color: theme.textSecondary }]}>
                <Text style={{ fontWeight: '800' }}>Grupo: </Text>
                {sesion.grupoNombre || sesion.idGrupo}
              </Text>
              <Text style={[styles.resumenLinea, { color: theme.textSecondary }]}>
                <Text style={{ fontWeight: '800' }}>Fecha: </Text>
                {sesion.fecha} · <Text style={{ fontWeight: '800' }}>Tipo: </Text>
                {sesion.tipoSesion}
              </Text>
              <Text style={[styles.resumenLinea, { color: theme.primary, fontWeight: '700' }]}>
                <Text style={{ fontWeight: '800' }}>Volumen planificado: </Text>
                {sesion.volumenPlanificado}m
              </Text>
            </View>

            <CampoTexto
              control={control}
              name="volumenEjecutado"
              rules={{
                required: 'El volumen ejecutado es obligatorio',
                min: { value: 0, message: 'No puede ser negativo' },
              }}
              label="Volumen Real Ejecutado (Metros)"
              placeholder="Ej: 3200"
              keyboardType="numeric"
            />

            <CampoTexto
              control={control}
              name="observacionesEjecucion"
              rules={{ maxLength: { value: 500, message: 'Máximo 500 caracteres' } }}
              label="Observaciones de Ejecución / Rendimiento"
              placeholder="Ej: Excelentes ritmos..."
              multiline
              numberOfLines={3}
            />

            <View style={styles.botones}>
              <PrimaryButton title="Cerrar Entrenamiento" icon="lock" onPress={handleSubmit(guardar)} />
            </View>

            {Object.keys(errors).length > 0 ? (
              <Text style={[styles.errorGlobal, { color: theme.dangerText }]}>
                Revise los campos marcados en rojo.
              </Text>
            ) : null}
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  centro: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  content: { padding: 16, paddingBottom: 40 },
  card: { borderRadius: 18, borderWidth: 1, padding: 20 },
  titleRow: { flexDirection: 'row', alignItems: 'center', gap: 10, marginBottom: 16 },
  titleIcon: {
    width: 34, height: 34, borderRadius: 10,
    alignItems: 'center', justifyContent: 'center',
  },
  title: { fontSize: 19, fontWeight: '800' },
  resumen: { borderWidth: 1, borderRadius: 14, padding: 12, marginBottom: 16, gap: 4 },
  resumenLinea: { fontSize: 12.5 },
  botones: { marginTop: 10 },
  errorGlobal: { fontSize: 11.5, fontWeight: '600', textAlign: 'center', marginTop: 14 },
});