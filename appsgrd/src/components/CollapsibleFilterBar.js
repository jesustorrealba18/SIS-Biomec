import React, { useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import AppIcon from './AppIcon';
import SearchBar from './SearchBar';
import ActiveFilterChips from './ActiveFilterChips';
import LabeledSelect from './LabeledSelect';
import { useTheme } from '../context/ThemeContext';

export default function CollapsibleFilterBar({
  query,
  onChangeQuery,
  placeholder,
  campos,
  values,
  onChangeField,
  filtrosActivos,
  onRemoveChip,
  onReset,
}) {
  const { theme } = useTheme();
  const [abierto, setAbierto] = useState(false);
  const totalActivos = filtrosActivos.length;

  return (
    <View style={styles.wrapper}>
      <View style={styles.topRow}>
        <SearchBar value={query} onChangeText={onChangeQuery} placeholder={placeholder} style={{ flex: 1 }} />

        <Pressable
          onPress={() => setAbierto((prev) => !prev)}
          style={[
            styles.btnToggle,
            {
              backgroundColor: abierto || totalActivos > 0 ? theme.primary : theme.card,
              borderColor: abierto || totalActivos > 0 ? theme.primary : theme.border,
            },
          ]}
        >
          <AppIcon name="sliders" size={14} color={abierto || totalActivos > 0 ? '#fff' : theme.text} />
          <Text style={[styles.btnText, { color: abierto || totalActivos > 0 ? '#fff' : theme.text }]}>
            Filtros{totalActivos > 0 ? ` (${totalActivos})` : ''}
          </Text>
          <AppIcon
            name={abierto ? 'chevron-up' : 'chevron-down'}
            size={10}
            color={abierto || totalActivos > 0 ? '#fff' : theme.textMuted}
          />
        </Pressable>
      </View>

      {!abierto && <ActiveFilterChips items={filtrosActivos} onRemove={onRemoveChip} />}

      {abierto && (
        <View style={[styles.panel, { backgroundColor: theme.card, borderColor: theme.border }]}>
          {campos.map((campo) => (
            <LabeledSelect
              key={campo.key}
              label={campo.label}
              options={campo.options}
              selectedValue={values[campo.key]}
              onSelect={(val) => onChangeField(campo.key, val)}
            />
          ))}

          <View style={[styles.footer, { borderTopColor: theme.border }]}>
            <Pressable onPress={onReset}>
              <Text style={[styles.resetText, { color: theme.danger }]}>Limpiar todo</Text>
            </Pressable>
            <Pressable onPress={() => setAbierto(false)} style={[styles.btnListo, { backgroundColor: theme.primary }]}>
              <Text style={styles.btnListoText}>Listo</Text>
            </Pressable>
          </View>
        </View>
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  wrapper: { gap: 8 },
  topRow: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  btnToggle: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    height: 44,
    paddingHorizontal: 12,
    borderRadius: 12,
    borderWidth: 1,
  },
  btnText: { fontSize: 12.5, fontWeight: '700' },
  panel: { borderRadius: 16, borderWidth: 1, padding: 14, marginTop: 2 },
  footer: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    borderTopWidth: 1,
    paddingTop: 12,
    marginTop: 4,
  },
  resetText: { fontSize: 12, fontWeight: '700' },
  btnListo: { borderRadius: 10, paddingHorizontal: 16, paddingVertical: 8 },
  btnListoText: { color: '#fff', fontSize: 12, fontWeight: '800' },
});