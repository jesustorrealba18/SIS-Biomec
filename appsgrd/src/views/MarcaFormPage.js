import React, { useEffect } from 'react';
import {
  Alert,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import AppIcon from '../components/AppIcon';
import Header from '../components/Header';
import CampoTexto from '../components/CampoTexto';
import CampoSeleccion from '../components/CampoSeleccion';
import FormSection from '../components/FormSection';
import SplitTramoCard from '../components/SplitTramoCard';
import FormAcciones from '../components/FormAcciones';
import PrimaryButton from '../components/PrimaryButton';
import { useTheme } from '../context/ThemeContext';
import { consumirCapturaLivePendiente, useMarcaForm } from '../hooks/useMarcaForm';
import {
  DISTANCIAS_PRUEBA,
  ESTILOS_NATACION,
  EVENTOS_DEMO,
  TIPOS_PISCINA,
} from '../config/catalogos';
import {
  validarDecimalOpcional,
  validarFechaNoFutura,
} from '../utils/validaciones';

export default function MarcaFormPage({ route, navigation }) {
  const { theme } = useTheme();

  const {
    control,
    errors,
    esEdicion,
    idSesion,
    idEvento,
    splitsFields,
    coherencia,
    tamanoPiscina,
    distanciaNum,
    cronoMode,
    bloqueadoPorLive,
    opcionesAtletas,
    opcionesSesiones,
    generarTramos,
    validateTiempoFinalDinamico,
    validarYAbrirCrono,
    aplicarResultadoLive,
    desbloquearLive,
    onSubmit,
  } = useMarcaForm(route.params?.id, () => navigation.goBack(), route.params?.idSesion);

  useEffect(() => {
    const unsubscribe = navigation.addListener('focus', () => {
      const captura = consumirCapturaLivePendiente();
      if (captura?.liveResult) {
        aplicarResultadoLive(captura.liveResult, captura.datosCompetidor);
      }
    });
    return unsubscribe;
  }, [navigation, aplicarResultadoLive]);

  const cronoDisponible = cronoMode === 'live' && !esEdicion && !bloqueadoPorLive;

  const handleRecapturar = () => {
    Alert.alert(
      'Recapturar tiempo',
      'Se descartarán los tiempos actuales. ¿Continuar?',
      [
        { text: 'Cancelar', style: 'cancel' },
        {
          text: 'Recapturar',
          style: 'destructive',
          onPress: () => {
            desbloquearLive();
            validarYAbrirCrono((params) =>
              navigation.navigate('CronometroLive', params)
            );
          },
        },
      ]
    );
  };

  const titulo = esEdicion
    ? 'Editar Marca'
    : bloqueadoPorLive
    ? 'Revisar Captura Live'
    : 'Registrar Marca';

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]} edges={['left', 'right']}>
      <Header title={titulo} icon="stopwatch" showBack />
      <KeyboardAvoidingView
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        style={{ flex: 1 }}
      >
        <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
          <View style={[styles.card, { backgroundColor: theme.card, borderColor: theme.border }]}>
            <Text style={[styles.title, { color: theme.text }]}>
              {esEdicion
                ? 'Editar Control de Tiempo'
                : bloqueadoPorLive
                ? 'Revisar Captura Live'
                : 'Registrar Control de Tiempo'}
            </Text>

            {cronoDisponible && (
              <View
                style={[
                  styles.cronoBanner,
                  { backgroundColor: theme.primarySoft, borderColor: theme.primary },
                ]}
              >
                <View style={{ flex: 1, gap: 4 }}>
                  <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
                    <AppIcon name="stopwatch" size={14} color={theme.primary} />
                    <Text style={[styles.cronoBannerTitle, { color: theme.primary }]}>
                      CAPTURA EN VIVO DISPONIBLE
                    </Text>
                  </View>
                  <Text style={[styles.cronoBannerTxt, { color: theme.textSecondary }]}>
                    Completa los datos del competidor y presiona Iniciar para llenar los tiempos automáticamente.
                  </Text>
                </View>
                <PrimaryButton
                  title="Iniciar"
                  icon="play"
                  small
                  onPress={() =>
                    validarYAbrirCrono((params) =>
                      navigation.navigate('CronometroLive', params)
                    )
                  }
                />
              </View>
            )}

            <FormSection title="CONTEXTO DE LA MARCA *">
              {!idEvento && (
                <CampoSeleccion
                  control={control}
                  name="idSesion"
                  label="Entrenamiento (Sesión)"
                  options={opcionesSesiones}
                />
              )}
              {!idSesion && (
                <CampoSeleccion
                  control={control}
                  name="idEvento"
                  label="Competencia (Evento)"
                  options={EVENTOS_DEMO}
                />
              )}
            </FormSection>

            <CampoSeleccion
              control={control}
              name="idAtleta"
              rules={{ required: 'Seleccione el atleta' }}
              label="Atleta Participante *"
              options={opcionesAtletas}
            />
            <CampoTexto
              control={control}
              name="fecha"
              rules={{ required: 'Obligatorio', validate: validarFechaNoFutura }}
              label="Fecha *"
              placeholder="DD/MM/AAAA"
              editable={!idSesion}
            />
            <CampoSeleccion
              control={control}
              name="estilo"
              rules={{ required: 'Obligatorio' }}
              label="Estilo *"
              options={ESTILOS_NATACION}
            />
            <CampoSeleccion
              control={control}
              name="distanciaM"
              rules={{ required: 'Obligatorio' }}
              label="Distancia Total *"
              options={DISTANCIAS_PRUEBA}
            />
            <CampoSeleccion
              control={control}
              name="tipoPiscina"
              rules={{ required: 'Obligatorio' }}
              label="Tipo de Piscina *"
              options={TIPOS_PISCINA}
            />

            <FormSection
              title={
                bloqueadoPorLive
                  ? 'TIEMPOS CAPTURADOS POR CRONÓMETRO'
                  : 'MÉTRICAS DE TIEMPO Y SWOLF'
              }
            >
              <CampoTexto
                control={control}
                name="tiempoFinalHumano"
                rules={{ validate: validateTiempoFinalDinamico }}
                label="Tiempo Final (MM:SS.cc o SS.cc) *"
                placeholder="Ej: 01:02.45"
                editable={!bloqueadoPorLive}
              />
              <CampoTexto
                control={control}
                name="tiempoReaccionSeg"
                rules={{ validate: validarDecimalOpcional }}
                label="Reacción (s)"
                placeholder="00.68"
                keyboardType="decimal-pad"
                editable={!bloqueadoPorLive}
              />
              <CampoTexto
                control={control}
                name="brazadasPorLargo"
                rules={{
                  min: { value: 1, message: 'Mínimo 1' },
                  max: { value: 999, message: 'Máximo 999' },
                }}
                label="Brazadas / Largo (SWOLF)"
                placeholder="16"
                keyboardType="numeric"
              />
            </FormSection>

            <View style={[styles.splitsHead, { borderColor: theme.border }]}>
              <Text style={[styles.splitsTitle, { color: theme.success }]}>
                SPLITS CADA 25m Y VIRAJES
              </Text>
              {!bloqueadoPorLive && (
                <Pressable
                  onPress={generarTramos}
                  style={[styles.btnSplits, { backgroundColor: theme.primary }]}
                >
                  <AppIcon name="th-large" size={11} color="#fff" />
                  <Text style={styles.btnSplitsText}>Generar Tramos</Text>
                </Pressable>
              )}
            </View>

            {splitsFields.map((field, index) => (
              <SplitTramoCard
                key={field.id}
                control={control}
                index={index}
                distanciaParcial={field.distanciaParcialM}
                tieneViraje={
                  field.distanciaParcialM % tamanoPiscina === 0 &&
                  field.distanciaParcialM < distanciaNum
                }
                editable={!bloqueadoPorLive}
              />
            ))}

            {bloqueadoPorLive && (
              <View style={{ marginBottom: 12 }}>
                <PrimaryButton
                  title="Recapturar con cronómetro"
                  icon="stopwatch"
                  small
                  secondary
                  onPress={handleRecapturar}
                />
              </View>
            )}

            {coherencia.estado !== 'neutral' && (
              <Text
                style={[
                  styles.alertaText,
                  {
                    color:
                      coherencia.estado === 'error' ? theme.dangerText : theme.successText,
                  },
                ]}
              >
                {coherencia.estado === 'error'
                  ? `Incoherencia: Parciales (${coherencia.suma.toFixed(
                      2
                    )}s) ≠ Final (${coherencia.total.toFixed(2)}s)`
                  : `Tiempos coherentes (${coherencia.suma.toFixed(2)}s)`}
              </Text>
            )}

            <CampoTexto
              control={control}
              name="observaciones"
              rules={{ maxLength: { value: 255, message: 'Máx 255 caracteres' } }}
              label="Observaciones Técnicas"
              placeholder="Detalles sobre las condiciones de nado o comentarios del entrenador..."
              multiline
            />

            <FormAcciones
              onCancel={() => navigation.goBack()}
              onSubmit={onSubmit}
              submitTitle={esEdicion ? 'Actualizar Marca' : 'Guardar Registro'}
              hasErrors={Object.keys(errors).length > 0}
            />
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  content: { padding: 16, paddingBottom: 40 },
  card: { borderRadius: 18, borderWidth: 1, padding: 20 },
  title: { fontSize: 19, fontWeight: '800', marginBottom: 16 },
  cronoBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    borderWidth: 1,
    borderRadius: 12,
    padding: 12,
    marginBottom: 16,
  },
  cronoBannerTitle: { fontSize: 10, fontWeight: '800', letterSpacing: 1 },
  cronoBannerTxt: { fontSize: 11.5, fontWeight: '600' },
  splitsHead: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    borderBottomWidth: 1,
    paddingBottom: 10,
    marginBottom: 12,
  },
  splitsTitle: { fontSize: 11, fontWeight: '800', letterSpacing: 1 },
  btnSplits: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  btnSplitsText: {
    color: '#fff',
    fontSize: 11,
    fontWeight: '800',
    textTransform: 'uppercase',
  },
  alertaText: {
    fontSize: 11.5,
    fontWeight: '700',
    textAlign: 'center',
    marginBottom: 12,
  },
});