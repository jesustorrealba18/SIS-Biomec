import React from 'react';
import CollapsibleFilterBar from './CollapsibleFilterBar';
import { DISTANCIAS_PRUEBA, ESTILOS_NATACION, MODOS_NORMALIZACION, TIPOS_PISCINA } from '../config/catalogos';

export default function MarcasFiltros({ filters, onChangeFilter, onRemoveChip, onReset, filtrosActivos, opcionesAtletas }) {
  const campos = [
    { key: 'atleta', label: 'Filtrar Nadador', options: opcionesAtletas },
    { key: 'estilo', label: 'Estilo Técnico', options: [{ label: 'Todos los Estilos', value: '' }, ...ESTILOS_NATACION] },
    { key: 'distancia', label: 'Distancia (Metros)', options: [{ label: 'Todas las Distancias', value: '' }, ...DISTANCIAS_PRUEBA] },
    { key: 'piscina', label: 'Tipo de Alberca', options: [{ label: 'Cualquier Longitud', value: '' }, ...TIPOS_PISCINA] },
    { key: 'normalizacion', label: 'Normalización FINA', options: MODOS_NORMALIZACION },
  ];

  return (
    <CollapsibleFilterBar
      query={filters.query}
      onChangeQuery={(txt) => onChangeFilter('query', txt)}
      placeholder="Buscar nadador, cédula o contexto..."
      campos={campos}
      values={filters}
      onChangeField={onChangeFilter}
      filtrosActivos={filtrosActivos}
      onRemoveChip={onRemoveChip}
      onReset={onReset}
    />
  );
}