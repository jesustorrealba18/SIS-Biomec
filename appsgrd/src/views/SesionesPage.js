import React from 'react';
import { Alert, FlatList, StyleSheet, Text, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import AppIcon from '../components/AppIcon';
import { useDispatch, useSelector } from 'react-redux';
import { deleteSesion } from '../store/slices/sesionesSlice';
import Header from '../components/Header';
import ScreenHeader from '../components/ScreenHeader';
import SesionCard from '../components/SesionesCard';
import EmptyState from '../components/EmptyState';
import { useTheme } from '../context/ThemeContext';
import { useSearch } from '../hooks/useSearch';

export default function SesionesPage({ navigation }) {
  const { theme } = useTheme();
  const dispatch = useDispatch();
  const sesiones = useSelector((state) => state.sesiones);
  const { query, setQuery, resultados } = useSearch(sesiones, ['tipoSesion', 'fecha', 'estado']);

  const verDetalle = (sesion) => {
    const seriesTexto = (sesion.series || [])
      .map(
        (s, i) =>
          `${i + 1}. [${s.bloque}] ${s.drill} · ${s.reps}x${s.metros}m · Ritmo ${s.ritmo || '—'} · Descanso ${s.descanso || 0}s · Zona ${s.zona || '—'}`
      )
      .join('\n');

    Alert.alert(
      `Sesión · ${sesion.tipoSesion}`,
      [
        `Fecha: ${sesion.fecha}`,
        `Duración: ${sesion.duracionMinutos} min`,
        `Estado: ${sesion.estado}`,
        '',
        `Volumen planificado: ${sesion.volumenPlanificado}m`,
        `Volumen ejecutado: ${sesion.volumenEjecutado != null ? `${sesion.volumenEjecutado}m` : '—'}`,
        '',
        `Calentamiento: ${sesion.calentamiento || '—'}`,
        `Vuelta a la calma: ${sesion.vueltaCalma || '—'}`,
        '',
        `Observaciones: ${sesion.observaciones || '—'}`,
        '',
        'SERIES:',
        seriesTexto || 'Sin series registradas.',
      ].join('\n')
    );
  };

  const confirmarEliminar = (sesion) => {
    Alert.alert(
      'Eliminar sesión',
      `¿Seguro que desea eliminar la sesión de ${sesion.tipoSesion} del ${sesion.fecha}? Esta acción se reflejará en el estado global.`,
      [
        { text: 'Cancelar', style: 'cancel' },
        {
          text: 'Eliminar',
          style: 'destructive',
          onPress: () => dispatch(deleteSesion(sesion.id)),
        },
      ]
    );
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]} edges={['left', 'right']}>
      <Header title="Sesiones" icon="swimming-pool" />
      <FlatList
        data={resultados}
        keyExtractor={(item) => item.id}
        contentContainerStyle={styles.content}
        ListHeaderComponent={
          <View style={styles.headerStack}>
            <ScreenHeader
              icon="swimming-pool"
              title="Planificación de Sesiones"
              subtitle="Diseño, planificación y seguimiento de entrenamientos."
              buttonTitle="Registrar Sesión"
              onPressButton={() => navigation.navigate('SesionForm')}
            />

            <View style={[styles.searchCard, { backgroundColor: theme.card, borderColor: theme.border }]}>
              <View
                style={[
                  styles.searchInput,
                  { backgroundColor: theme.inputBg, borderColor: theme.inputBorder },
                ]}
              >
                <AppIcon name="search" size={14} color={theme.textMuted} />
                <TextInput
                  value={query}
                  onChangeText={setQuery}
                  placeholder="Buscar por tipo, fecha o estado..."
                  placeholderTextColor={theme.textMuted}
                  style={[styles.searchText, { color: theme.text }]}
                />
              </View>
              <View style={[styles.countBadge, { backgroundColor: theme.primarySoft, borderColor: `${theme.primary}44` }]}>
                <Text style={[styles.countText, { color: theme.primary }]}>
                  {resultados.length} Registradas
                </Text>
              </View>
            </View>
          </View>
        }
        ListEmptyComponent={
          <EmptyState icon="search" message="No se encontraron sesiones que coincidan con la búsqueda." />
        }
        renderItem={({ item }) => (
          <SesionCard
            sesion={item}
            onView={() => verDetalle(item)}
            onEdit={() => navigation.navigate('SesionForm', { id: item.id })}
            onDelete={() => confirmarEliminar(item)}
            onComplete={() => navigation.navigate('SesionCompletar', { id: item.id })}
          />
        )}
      />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: {
    flex: 1,
  },
  content: {
    padding: 16,
    paddingBottom: 32,
  },
  headerStack: {
    marginBottom: 16,
    gap: 14,
  },
  searchCard: {
    borderRadius: 18,
    borderWidth: 1,
    padding: 14,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  searchInput: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    borderWidth: 1,
    borderRadius: 12,
    paddingHorizontal: 12,
    height: 44,
  },
  searchText: {
    flex: 1,
    fontSize: 13.5,
    paddingVertical: 0,
  },
  countBadge: {
    borderRadius: 999,
    borderWidth: 1,
    paddingHorizontal: 10,
    paddingVertical: 7,
  },
  countText: {
    fontSize: 10.5,
    fontWeight: '800',
  },
});