import React from 'react';
import { Alert, FlatList, StyleSheet, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useDispatch, useSelector } from 'react-redux';
import { deleteMarca } from '../store/slices/marcasSlice';
import Header from '../components/Header';
import ScreenHeader from '../components/ScreenHeader';
import StatCard from '../components/StatCard';
import MarcasFiltros from '../components/MarcasFiltros';
import MarcaCard from '../components/MarcaCard';
import EmptyState from '../components/EmptyState';
import { useTheme } from '../context/ThemeContext';
import { useMarcas } from '../hooks/useMarcas';
import { formatearDetalleMarca } from '../utils/tiempos';

export default function MarcasPage({ navigation }) {
  const { theme } = useTheme();
  const dispatch = useDispatch();
  const marcas = useSelector((state) => state.marcas);
  const atletas = useSelector((state) => state.atletas);
  const { filters, setFilter, quitarFiltro, limpiarFiltros, filtrosActivos, resultados, estadisticas } = useMarcas(marcas, atletas);
  const cronoMode = useSelector(
  (state) => state.auth?.usuarioActual?.configuracion?.cronoMode || 'manual'
);


  const opcionesAtletas = [
    { label: 'Todos los Atletas', value: '' },
    ...atletas.map((a) => ({ label: `${a.nombres} ${a.apellidos}`, value: a.id })),
  ];

  const stats = [
    { icon: 'stopwatch', value: estadisticas.total, label: 'Marcas', color: theme.primary },
    { icon: 'trophy', value: estadisticas.recordsPb, label: 'Récords (PB)', color: theme.warning },
    { icon: 'tachometer-alt', value: estadisticas.promedioSwolf, label: 'SWOLF Prom.', color: theme.success },
  ];

  const confirmarEliminar = (m) =>
    Alert.alert('Eliminar marca', `¿Eliminar ${m.distanciaM}m ${m.estilo} de ${m.atletaNombre}?`, [
      { text: 'Cancelar', style: 'cancel' },
      { text: 'Eliminar', style: 'destructive', onPress: () => dispatch(deleteMarca(m.id)) },
    ]);

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]} edges={['left', 'right']}>
      <Header title="Marcas y Tiempos" icon="stopwatch" />
      <FlatList
        data={resultados}
        keyExtractor={(item) => item.id}
        contentContainerStyle={styles.content}
        ListHeaderComponent={
          <View style={styles.headerStack}>
            <ScreenHeader
              icon="stopwatch"
              title="Repositorio de Marcas"
              subtitle="Control de tiempos, splits cada 25m e índice SWOLF."
              buttonTitle={cronoMode === 'live' ? 'Nueva Marca (Live)' : 'Registrar Marca'}
              onPressButton={() => navigation.navigate('MarcaForm')}
            />
            <View style={styles.statsRow}>
              {stats.map((s) => <StatCard key={s.label} {...s} />)}
            </View>
            <MarcasFiltros
                filters={filters}
                onChangeFilter={setFilter}
                onRemoveChip={quitarFiltro}
                onReset={limpiarFiltros}
                filtrosActivos={filtrosActivos}
                opcionesAtletas={opcionesAtletas}
              />
          </View>
        }
        ListEmptyComponent={<EmptyState icon="stopwatch" message="No hay marcas que coincidan con los filtros." />}
        renderItem={({ item }) => (
          <MarcaCard
            marca={item}
            onView={() => Alert.alert(`${item.atletaNombre} · ${item.distanciaM}m ${item.estilo}`, formatearDetalleMarca(item))}
            onEdit={() => navigation.navigate('MarcaForm', { id: item.id })}
            onDelete={() => confirmarEliminar(item)}
          />
        )}
      />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  content: { padding: 16, paddingBottom: 32 },
  headerStack: { marginBottom: 16, gap: 14 },
  statsRow: { flexDirection: 'row', gap: 10 },
});