import React, { useEffect, useMemo, useState } from 'react';
import { Alert, KeyboardAvoidingView, Platform, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import AppIcon from '../components/AppIcon';
import { useDispatch, useSelector } from 'react-redux';
import { useFieldArray, useForm } from 'react-hook-form';
import { addSesion, updateSesion } from '../store/slices/sesionesSlice';
import Header from '../components/Header';
import Stepper from '../components/Stepper';
import CampoTexto from '../components/CampoTexto';
import CampoSeleccion from '../components/CampoSeleccion';
import PrimaryButton from '../components/PrimaryButton';
import EstadoBadge from '../components/EstadoBadge';
import { useTheme } from '../context/ThemeContext';
import {
  BLOQUES_SESION,
  TIPOS_SESION,
  ZONAS_ENTRENAMIENTO,
} from '../config/catalogos';
import { validarFechaSesion } from '../utils/validaciones';

const PASOS = [
  {
    titulo: 'Datos de Sesión',
    campos: [
      'idEntrenador', 'idGrupo', 'idMicrociclo', 'fecha',
      'tipoSesion', 'duracionMinutos', 'observaciones',
      'calentamiento', 'vueltaCalma',
    ],
  },
  {
    titulo: 'Series y Bloques',
    campos: ['series'],
  },
];

const VALORES_INICIALES = {
  idEntrenador: '',
  idGrupo: '',
  idMicrociclo: '',
  fecha: '',
  tipoSesion: 'Tecnica',
  duracionMinutos: '',
  observaciones: '',
  calentamiento: '',
  vueltaCalma: '',
  estado: 'Planificada',
  series: [],
};

const SERIE_VACIA = {
  bloque: 'Calentamiento',
  drill: '',
  ritmo: '',
  reps: '',
  metros: '',
  descanso: '',
  zona: '',
};

const REGLAS = {
  idEntrenador: { required: 'Seleccione un entrenador' },
  idGrupo: { required: 'Seleccione un grupo de entrenamiento' },
  fecha: {
    required: 'La fecha planificada es obligatoria',
    validate: validarFechaSesion,
  },
  tipoSesion: { required: 'Seleccione el tipo de sesión' },
  duracionMinutos: {
    required: 'La duración es obligatoria',
    min: { value: 15, message: 'Mínimo 15 minutos' },
    max: { value: 480, message: 'Máximo 480 minutos' },
  },
  observaciones: {
    maxLength: { value: 500, message: 'Máximo 500 caracteres' },
  },
  calentamiento: {
    maxLength: { value: 100, message: 'Máximo 100 caracteres' },
  },
  vueltaCalma: {
    maxLength: { value: 100, message: 'Máximo 100 caracteres' },
  },
};

const REGLAS_SERIE = {
  drill: { required: 'El drill o descripción es obligatorio' },
  reps: {
    required: 'Las repeticiones son obligatorias',
    min: { value: 1, message: 'Mínimo 1 repetición' },
  },
  metros: {
    required: 'Los metros son obligatorios',
    min: { value: 1, message: 'Mínimo 1 metro' },
  },
};

export default function SesionFormPage({ route, navigation }) {
  const { theme } = useTheme();
  const dispatch = useDispatch();
  const sesiones = useSelector((state) => state.sesiones);
  const grupos = useSelector((state) => state.grupos ?? []);
  const entrenadores = useSelector((state) => state.entrenadores ?? []);
  const microciclos = useSelector((state) => state.microciclos ?? []);

  const idEdicion = route.params?.id;
  const esEdicion = Boolean(idEdicion);
  const sesion = useMemo(
    () => sesiones.find((item) => item.id === idEdicion),
    [sesiones, idEdicion]
  );

  const { control, handleSubmit, trigger, reset, watch, formState: { errors } } = useForm({
    defaultValues: sesion ?? VALORES_INICIALES,
    mode: 'onBlur',
  });

  const { fields: seriesFields, append, remove } = useFieldArray({
    control,
    name: 'series',
  });

  const [paso, setPaso] = useState(1);
  const series = watch('series');

  useEffect(() => {
    reset(sesion ?? VALORES_INICIALES);
    setPaso(1);
  }, [idEdicion]);

  const volumenTotal = useMemo(() => {
    return (series || []).reduce((acc, serie) => {
      return acc + (Number(serie.reps) || 0) * (Number(serie.metros) || 0);
    }, 0);
  }, [series]);

  const desglosePorBloque = useMemo(() => {
    const base = { Calentamiento: 0, Principal: 0, 'Vuelta a la Calma': 0 };
    (series || []).forEach((serie) => {
      const subtotal = (Number(serie.reps) || 0) * (Number(serie.metros) || 0);
      if (base[serie.bloque] !== undefined) base[serie.bloque] += subtotal;
    });
    return base;
  }, [series]);

  const guardar = (datos) => {
    const grupoSeleccionado = grupos.find((g) => g.id === datos.idGrupo);
    const datosFinales = {
      ...datos,
      grupoNombre: grupoSeleccionado?.nombre || '',
      volumenPlanificado: volumenTotal,
      estado: datos.estado || 'Planificada',
    };
    if (esEdicion) {
      dispatch(updateSesion({ ...datosFinales, id: idEdicion }));
    } else {
      dispatch(addSesion(datosFinales));
    }
    Alert.alert(
      'Guardado exitoso',
      esEdicion
        ? 'La sesión fue actualizada en el estado global.'
        : 'La sesión fue registrada en el estado global.',
      [{ text: 'Aceptar', onPress: () => navigation.goBack() }]
    );
  };

  const avanzar = async () => {
    const camposDelPaso = PASOS[paso - 1].campos;
    const valido = await trigger(camposDelPaso);
    if (!valido) return;

    if (paso === 2 && seriesFields.length === 0) {
      Alert.alert('Sin series', 'Debe añadir al menos una serie antes de guardar la planificación.');
      return;
    }

    if (paso < PASOS.length) {
      setPaso(paso + 1);
    } else {
      handleSubmit(guardar)();
    }
  };

  const cancelar = () => {
    Alert.alert('Cancelar sesión', '¿Desea salir sin guardar los cambios?', [
      { text: 'Continuar editando', style: 'cancel' },
      { text: 'Salir', style: 'destructive', onPress: () => navigation.goBack() },
    ]);
  };

  const agregarSerie = () => {
    append({ ...SERIE_VACIA });
  };

  const eliminarSerie = (index) => {
    Alert.alert('Eliminar serie', '¿Desea eliminar esta serie?', [
      { text: 'Cancelar', style: 'cancel' },
      { text: 'Eliminar', style: 'destructive', onPress: () => remove(index) },
    ]);
  };

  const opcionesEntrenadores = entrenadores.map((e) => ({
    value: e.id,
    label: `${e.nombres} ${e.apellidos}`,
  }));

  const opcionesGrupos = grupos.map((g) => ({ value: g.id, label: g.nombre }));

  const opcionesMicrociclos = microciclos.map((m) => ({ value: m.id, label: m.nombre }));

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]} edges={['left', 'right']}>
      <Header
        title={esEdicion ? 'Editar Sesión' : 'Registrar Sesión'}
        icon="swimming-pool"
        showBack
      />
      <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={{ flex: 1 }}>
        <ScrollView
          contentContainerStyle={styles.content}
          keyboardShouldPersistTaps="handled"
          showsVerticalScrollIndicator={false}
        >
          <View style={[styles.card, { backgroundColor: theme.card, borderColor: theme.border }]}>
            <View style={styles.titleRow}>
              <View style={styles.titleIcon}>
                <AppIcon name="swimming-pool" size={16} color="#ffffff" />
              </View>
              <Text style={[styles.title, { color: theme.text }]}>
                {esEdicion ? 'Editar Sesión' : 'Registrar Sesión'}
              </Text>
            </View>
            <Text style={[styles.subtitle, { color: theme.textSecondary }]}>
              Diseño y planificación del entrenamiento. Cada paso se valida antes de avanzar.
            </Text>

            {esEdicion && (
              <View style={[styles.estadoInfo, { backgroundColor: theme.cardAlt, borderColor: theme.border }]}>
                <Text style={[styles.estadoInfoLabel, { color: theme.textSecondary }]}>
                  ESTADO ACTUAL
                </Text>
                <EstadoBadge estado={sesion?.estado || 'Planificada'} />
              </View>
            )}

            <Stepper steps={PASOS} currentStep={paso} onStepPress={(numero) => numero < paso && setPaso(numero)} />

            {}
            <View style={paso === 1 ? styles.paso : styles.oculto}>
              <CampoSeleccion
                control={control}
                name="idEntrenador"
                rules={REGLAS.idEntrenador}
                label="Entrenador"
                options={opcionesEntrenadores}
                placeholder="Seleccione un entrenador..."
              />
              <CampoSeleccion
                control={control}
                name="idGrupo"
                rules={REGLAS.idGrupo}
                label="Grupo de Entrenamiento"
                options={opcionesGrupos}
                placeholder="Seleccione un grupo..."
              />
              <CampoSeleccion
                control={control}
                name="idMicrociclo"
                rules={{}}
                label="Microciclo Vinculado"
                options={opcionesMicrociclos}
                placeholder="Microciclo (Ninguno)"
              />
              <CampoTexto
                control={control}
                name="fecha"
                rules={REGLAS.fecha}
                label="Fecha Planificada"
                placeholder="DD/MM/AAAA"
                keyboardType="numeric"
              />
              <CampoSeleccion
                control={control}
                name="tipoSesion"
                rules={REGLAS.tipoSesion}
                label="Tipo de Sesión"
                options={TIPOS_SESION}
              />
              <CampoTexto
                control={control}
                name="duracionMinutos"
                rules={REGLAS.duracionMinutos}
                label="Duración (Minutos)"
                placeholder="Ej: 90"
                keyboardType="numeric"
              />
              <CampoTexto
                control={control}
                name="observaciones"
                rules={REGLAS.observaciones}
                label="Observaciones Generales"
                placeholder="Indicaciones logísticas o notas para el grupo..."
                multiline
                numberOfLines={2}
              />
              <CampoTexto
                control={control}
                name="calentamiento"
                rules={REGLAS.calentamiento}
                label="Calentamiento General"
                placeholder="Ej: 200m Libre..."
              />
              <CampoTexto
                control={control}
                name="vueltaCalma"
                rules={REGLAS.vueltaCalma}
                label="Vuelta a la Calma General"
                placeholder="Ej: 100m..."
              />
            </View>

            <View style={paso === 2 ? styles.paso : styles.oculto}>
              <View style={[styles.seriesHeader, { borderColor: theme.border }]}>
                <Text style={[styles.seriesTitulo, { color: theme.primary }]}>
                  <AppIcon name="list-ol" size={12} color={theme.primary} /> Añadir Series
                </Text>
                <Pressable
                  onPress={agregarSerie}
                  style={({ pressed }) => [
                    styles.btnAgregarSerie,
                    { backgroundColor: theme.primary },
                    pressed && { opacity: 0.7 },
                  ]}
                >
                  <AppIcon name="plus" size={11} color="#ffffff" />
                  <Text style={styles.btnAgregarSerieTexto}>Añadir Serie</Text>
                </Pressable>
              </View>

              {seriesFields.length === 0 ? (
                <View style={[styles.seriesVacio, { borderColor: theme.border, backgroundColor: theme.cardAlt }]}>
                  <AppIcon name="list-ol" size={26} color={theme.textMuted} />
                  <Text style={[styles.seriesVacioTexto, { color: theme.textMuted }]}>
                    No hay series añadidas. Pulse "Añadir Serie" para comenzar.
                  </Text>
                </View>
              ) : (
                seriesFields.map((field, index) => (
                  <View
                    key={field.id}
                    style={[styles.serieCard, { borderColor: theme.border, backgroundColor: theme.cardAlt }]}
                  >
                    <View style={styles.serieHeader}>
                      <Text style={[styles.serieNumero, { color: theme.text }]}>
                        Serie #{index + 1}
                      </Text>
                      <Pressable
                        onPress={() => eliminarSerie(index)}
                        style={({ pressed }) => [pressed && { opacity: 0.6 }]}
                      >
                        <AppIcon name="trash" size={14} color={theme.danger} />
                      </Pressable>
                    </View>

                    <CampoSeleccion
                      control={control}
                      name={`series.${index}.bloque`}
                      rules={{}}
                      label="Bloque"
                      options={BLOQUES_SESION}
                    />
                    <CampoTexto
                      control={control}
                      name={`series.${index}.drill`}
                      rules={REGLAS_SERIE.drill}
                      label="Drill / Descripción"
                      placeholder="Ej: 4x100 Libre"
                    />
                    <CampoTexto
                      control={control}
                      name={`series.${index}.ritmo`}
                      rules={{}}
                      label="Ritmo"
                      placeholder="Ej: 1:30"
                    />
                    <CampoTexto
                      control={control}
                      name={`series.${index}.reps`}
                      rules={REGLAS_SERIE.reps}
                      label="Reps"
                      placeholder="Ej: 4"
                      keyboardType="numeric"
                    />
                    <CampoTexto
                      control={control}
                      name={`series.${index}.metros`}
                      rules={REGLAS_SERIE.metros}
                      label="Metros"
                      placeholder="Ej: 100"
                      keyboardType="numeric"
                    />
                    <CampoTexto
                      control={control}
                      name={`series.${index}.descanso`}
                      rules={{}}
                      label="Descanso (segundos)"
                      placeholder="Ej: 20"
                      keyboardType="numeric"
                    />
                    <CampoSeleccion
                      control={control}
                      name={`series.${index}.zona`}
                      rules={{}}
                      label="Zona"
                      options={ZONAS_ENTRENAMIENTO}
                      placeholder="Seleccione..."
                    />
                  </View>
                ))
              )}

              <View
                style={[
                  styles.volumenBox,
                  { backgroundColor: theme.primarySoft, borderColor: theme.primary },
                ]}
              >
                <Text style={[styles.volumenLabel, { color: theme.primary }]}>
                  Volumen Total Planificado
                </Text>
                <Text style={[styles.volumenValor, { color: theme.text }]}>
                  {volumenTotal}m
                </Text>
              </View>

              <View style={styles.desgloseRow}>
                <View style={[styles.desgloseItem, { borderColor: theme.border, backgroundColor: theme.cardAlt }]}>
                  <Text style={[styles.desgloseLabel, { color: theme.textSecondary }]}>Calentamiento</Text>
                  <Text style={[styles.desgloseValor, { color: theme.text }]}>
                    {desglosePorBloque.Calentamiento}m
                  </Text>
                </View>
                <View style={[styles.desgloseItem, { borderColor: theme.border, backgroundColor: theme.cardAlt }]}>
                  <Text style={[styles.desgloseLabel, { color: theme.textSecondary }]}>Principal</Text>
                  <Text style={[styles.desgloseValor, { color: theme.primary }]}>
                    {desglosePorBloque.Principal}m
                  </Text>
                </View>
                <View style={[styles.desgloseItem, { borderColor: theme.border, backgroundColor: theme.cardAlt }]}>
                  <Text style={[styles.desgloseLabel, { color: theme.textSecondary }]}>Vuelta Calma</Text>
                  <Text style={[styles.desgloseValor, { color: theme.success || '#10b981' }]}>
                    {desglosePorBloque['Vuelta a la Calma']}m
                  </Text>
                </View>
              </View>
            </View>

            <View style={styles.botones}>
              <BotonSecundario
                label="Cancelar"
                onPress={cancelar}
                color={theme.textSecondary}
                fondo={theme.cardAlt}
              />
              {paso > 1 ? (
                <BotonSecundario
                  label="Atrás"
                  icon="arrow-left"
                  onPress={() => setPaso(paso - 1)}
                  color={theme.textSecondary}
                  fondo={theme.cardAlt}
                />
              ) : null}
              <View style={styles.botonPrincipal}>
                <PrimaryButton
                  title={paso < PASOS.length ? 'Siguiente' : 'Guardar Planificación'}
                  icon={paso < PASOS.length ? 'arrow-right' : 'save'}
                  onPress={avanzar}
                />
              </View>
            </View>

            {Object.keys(errors).length > 0 ? (
              <Text style={[styles.errorGlobal, { color: theme.dangerText }]}>
                Revise los campos marcados en rojo para continuar.
              </Text>
            ) : null}
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

function BotonSecundario({ label, icon, onPress, color, fondo }) {
  return (
    <Pressable
      onPress={onPress}
      style={({ pressed }) => [styles.btnSecundario, { backgroundColor: fondo }, pressed && { opacity: 0.7 }]}
    >
      {icon ? <AppIcon name={icon} size={11} color={color} /> : null}
      <Text style={[styles.btnSecundarioTexto, { color }]}>{label}</Text>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  safe: {
    flex: 1,
  },
  content: {
    padding: 16,
    paddingBottom: 40,
  },
  card: {
    borderRadius: 18,
    borderWidth: 1,
    padding: 20,
  },
  titleRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    marginBottom: 6,
  },
  titleIcon: {
    width: 34,
    height: 34,
    borderRadius: 10,
    backgroundColor: '#4f46e5',
    alignItems: 'center',
    justifyContent: 'center',
  },
  title: {
    fontSize: 19,
    fontWeight: '800',
  },
  subtitle: {
    fontSize: 12,
    marginBottom: 20,
    lineHeight: 17,
  },
  estadoInfo: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    borderWidth: 1,
    borderRadius: 12,
    paddingHorizontal: 14,
    paddingVertical: 10,
    marginBottom: 12,
  },
  estadoInfoLabel: {
    fontSize: 10,
    fontWeight: '800',
    letterSpacing: 1,
  },
  paso: {
    gap: 2,
  },
  oculto: {
    display: 'none',
  },
  seriesHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    borderBottomWidth: 1,
    paddingBottom: 10,
    marginBottom: 10,
    marginTop: 4,
  },
  seriesTitulo: {
    fontSize: 12,
    fontWeight: '800',
    letterSpacing: 1,
    textTransform: 'uppercase',
  },
  btnAgregarSerie: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  btnAgregarSerieTexto: {
    color: '#ffffff',
    fontSize: 11,
    fontWeight: '800',
    textTransform: 'uppercase',
    letterSpacing: 0.5,
  },
  seriesVacio: {
    borderWidth: 1,
    borderRadius: 14,
    padding: 24,
    alignItems: 'center',
    gap: 8,
    marginBottom: 12,
  },
  seriesVacioTexto: {
    fontSize: 12,
    textAlign: 'center',
  },
  serieCard: {
    borderWidth: 1,
    borderRadius: 14,
    padding: 14,
    marginBottom: 10,
  },
  serieHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 10,
  },
  serieNumero: {
    fontSize: 13,
    fontWeight: '800',
  },
  volumenBox: {
    borderWidth: 1,
    borderRadius: 14,
    padding: 16,
    alignItems: 'center',
    marginTop: 6,
    marginBottom: 12,
  },
  volumenLabel: {
    fontSize: 10,
    fontWeight: '800',
    letterSpacing: 1,
    textTransform: 'uppercase',
    marginBottom: 4,
  },
  volumenValor: {
    fontSize: 30,
    fontWeight: '800',
  },
  desgloseRow: {
    flexDirection: 'row',
    gap: 8,
  },
  desgloseItem: {
    flex: 1,
    borderWidth: 1,
    borderRadius: 12,
    paddingVertical: 10,
    paddingHorizontal: 6,
    alignItems: 'center',
  },
  desgloseLabel: {
    fontSize: 9,
    fontWeight: '800',
    textTransform: 'uppercase',
    letterSpacing: 0.5,
    marginBottom: 3,
    textAlign: 'center',
  },
  desgloseValor: {
    fontSize: 15,
    fontWeight: '800',
  },
  botones: {
    flexDirection: 'row',
    gap: 10,
    marginTop: 24,
    alignItems: 'center',
  },
  btnSecundario: {
    borderRadius: 14,
    paddingHorizontal: 16,
    paddingVertical: 13,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 7,
  },
  btnSecundarioTexto: {
    fontSize: 11.5,
    fontWeight: '800',
    textTransform: 'uppercase',
    letterSpacing: 0.6,
  },
  botonPrincipal: {
    flex: 1,
  },
  errorGlobal: {
    fontSize: 11.5,
    fontWeight: '600',
    textAlign: 'center',
    marginTop: 14,
  },
});