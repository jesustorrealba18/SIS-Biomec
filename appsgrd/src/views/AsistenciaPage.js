import React from 'react';
import { FlatList, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import Header from '../components/Header';
import ScreenHeader from '../components/ScreenHeader';
import LabeledSelect from '../components/LabeledSelect';
import StatCard from '../components/StatCard';
import QrScannerCard from '../components/QrScannerCard';
import SearchBar from '../components/SearchBar';
import AsistenciaAtletaCard from '../components/AsistenciaAtletaCard';
import EmptyState from '../components/EmptyState';
import JustificacionModal from '../components/JustificacionModal';
import { useTheme } from '../context/ThemeContext';
import { useAsistencia } from '../hooks/useAsistencia';

const ESTADOS_FILTRO = [
  { label: 'Todos', value: '' },
  { label: 'Pendiente', value: 'Pendiente' },
  { label: 'Presente', value: 'Presente' },
  { label: 'Ausente', value: 'Ausente' },
  { label: 'Justificado', value: 'Justificado' },
];

export default function AsistenciaPage({ navigation }) {
  const { theme } = useTheme();
  const {
    idSesionActual,
    sesionHabilitada,
    opcionesSesiones,
    seleccionarSesion,
    camaraActiva,
    procesandoQR,
    mensajeScan,
    toggleCamara,
    procesarTokenQR,
    listaConvocados,
    convocadosFiltrados,
    estadisticas,
    query,
    setQuery,
    filtroEstado,
    setFiltroEstado,
    solicitarAccionManual,
    modalJustificacion,
    cerrarModalJustificacion,
    confirmarJustificacion,
  } = useAsistencia((idSesion) => navigation.navigate('MarcaForm', { idSesion }));

  const stats = [
    { icon: 'check-circle', value: estadisticas.presentes, label: 'Presentes', color: theme.success },
    { icon: 'times-circle', value: estadisticas.ausentes, label: 'Aus. / Just.', color: theme.danger },
    { icon: 'users', value: estadisticas.total, label: 'Total', color: theme.primary },
  ];

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]} edges={['left', 'right']}>
      <Header title="Control de Asistencia" icon="clipboard-check" />
      <FlatList
        data={convocadosFiltrados}
        keyExtractor={(item) => item.id}
        contentContainerStyle={styles.content}
        ListHeaderComponent={
          <View style={styles.headerStack}>
            <ScreenHeader
              icon="clipboard-check"
              title="Registro por Sesión"
              subtitle="Escaneo de código QR y validación manual."
            />

            <View style={[styles.sesionBox, { backgroundColor: theme.card, borderColor: theme.border }]}>
              <LabeledSelect
                label="Sesión de Entrenamiento Activa *"
                options={opcionesSesiones}
                selectedValue={idSesionActual}
                onSelect={seleccionarSesion}
              />
            </View>

            <View style={styles.statsRow}>
              {stats.map((s) => (
                <StatCard key={s.label} {...s} />
              ))}
            </View>

            <QrScannerCard
              activa={camaraActiva}
              procesando={procesandoQR}
              mensaje={mensajeScan}
              onToggle={toggleCamara}
              onScanToken={procesarTokenQR}
              convocados={listaConvocados}
            />

            {sesionHabilitada && (
              <View style={styles.filtrosStack}>
                <SearchBar
                  value={query}
                  onChangeText={setQuery}
                  placeholder="Buscar atleta convocado, cédula o categoría..."
                />
                <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.chipsRow}>
                  {ESTADOS_FILTRO.map((est) => {
                    const activo = filtroEstado === est.value;
                    return (
                      <Pressable
                        key={est.label}
                        onPress={() => setFiltroEstado(est.value)}
                        style={[
                          styles.chip,
                          {
                            backgroundColor: activo ? theme.primary : theme.card,
                            borderColor: activo ? theme.primary : theme.border,
                          },
                        ]}
                      >
                        <Text style={[styles.chipText, { color: activo ? '#ffffff' : theme.textSecondary }]}>
                          {est.label}
                        </Text>
                      </Pressable>
                    );
                  })}
                </ScrollView>
              </View>
            )}
          </View>
        }
        ListEmptyComponent={
          <EmptyState
            icon="clipboard-check"
            message={
              sesionHabilitada
                ? 'No hay atletas convocados que coincidan con el filtro.'
                : 'Seleccione una sesión activa (Parcial) para cargar la lista.'
            }
          />
        }
        renderItem={({ item }) => (
          <AsistenciaAtletaCard atleta={item} onAccion={solicitarAccionManual} />
        )}
      />

      <JustificacionModal
        visible={modalJustificacion.visible}
        atleta={modalJustificacion.atleta}
        onClose={cerrarModalJustificacion}
        onConfirm={confirmarJustificacion}
      />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  content: { padding: 16, paddingBottom: 32 },
  headerStack: { marginBottom: 14, gap: 14 },
  sesionBox: { borderRadius: 16, borderWidth: 1, paddingHorizontal: 14, paddingTop: 12 },
  statsRow: { flexDirection: 'row', gap: 10 },
  filtrosStack: { gap: 8 },
  chipsRow: { flexDirection: 'row', gap: 6 },
  chip: { borderWidth: 1, borderRadius: 999, paddingHorizontal: 12, paddingVertical: 6 },
  chipText: { fontSize: 11.5, fontWeight: '700' },
});