import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import CampoTexto from './CampoTexto';
import { useTheme } from '../context/ThemeContext';
import { validarDecimalOpcional } from '../utils/validaciones';

export default function SplitTramoCard({ control, index, distanciaParcial, tieneViraje, editable = true }) {
  const { theme } = useTheme();

  return (
    <View style={[styles.card, { backgroundColor: theme.cardAlt, borderColor: theme.border }]}>
      <Text style={[styles.titulo, { color: theme.text }]}>
        Tramo {distanciaParcial}m {tieneViraje ? '· Pared / Viraje' : ''}
      </Text>

      <CampoTexto
        control={control}
        name={`splits.${index}.tiempoParcialSeg`}
        rules={{ validate: validarDecimalOpcional }}
        label={`Parcial ${distanciaParcial}m (s)`}
        placeholder="00.00"
        keyboardType="decimal-pad"
        editable={editable}
      />

      {tieneViraje ? (
        <CampoTexto
          control={control}
          name={`splits.${index}.tiempoVirajeSeg`}
          rules={{ validate: validarDecimalOpcional }}
          label={`Tiempo de Viraje ${distanciaParcial}m (s)`}
          placeholder="00.00"
          keyboardType="decimal-pad"
          editable={editable}
        />
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  card: { borderWidth: 1, borderRadius: 14, padding: 12, marginBottom: 10 },
  titulo: { fontSize: 12.5, fontWeight: '800', marginBottom: 8 },
});


/*import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import CampoTexto from './CampoTexto';
import { useTheme } from '../context/ThemeContext';
import { validarDecimalOpcional } from '../utils/validaciones';

export default function SplitTramoCard({ control, index, distanciaParcial, tieneViraje }) {
  const { theme } = useTheme();

  return (
    <View style={[styles.card, { backgroundColor: theme.cardAlt, borderColor: theme.border }]}>
      <Text style={[styles.titulo, { color: theme.text }]}>
        Tramo {distanciaParcial}m {tieneViraje ? '· Pared / Viraje' : ''}
      </Text>

      <CampoTexto
        control={control}
        name={`splits.${index}.tiempoParcialSeg`}
        rules={{ validate: validarDecimalOpcional }}
        label={`Parcial ${distanciaParcial}m (s)`}
        placeholder="00.00"
        keyboardType="decimal-pad"
      />

      {tieneViraje ? (
        <CampoTexto
          control={control}
          name={`splits.${index}.tiempoVirajeSeg`}
          rules={{ validate: validarDecimalOpcional }}
          label={`Tiempo de Viraje ${distanciaParcial}m (s)`}
          placeholder="00.00"
          keyboardType="decimal-pad"
        />
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  card: { borderWidth: 1, borderRadius: 14, padding: 12, marginBottom: 10 },
  titulo: { fontSize: 12.5, fontWeight: '800', marginBottom: 8 },
});*/