import { useMemo, useState } from 'react';
import { normalizarTiempoFina } from '../utils/tiempos';

const FILTROS_INICIALES = {
  atleta: '',
  estilo: '',
  distancia: '',
  piscina: '',
  normalizacion: 'reales',
  query: '',
};

export function useMarcas(marcas, atletas) {
  const [filters, setFilters] = useState(FILTROS_INICIALES);

  const setFilter = (clave, valor) => setFilters((prev) => ({ ...prev, [clave]: valor }));
  const quitarFiltro = (clave) => setFilters((prev) => ({ ...prev, [clave]: FILTROS_INICIALES[clave] }));
  const limpiarFiltros = () => setFilters(FILTROS_INICIALES);

  const marcasEnriquecidas = useMemo(() => {
    return marcas.map((marca) => {
      const atleta = atletas.find((a) => a.id === marca.idAtleta);
      const norm = normalizarTiempoFina(marca.tiempoFinalSeg, marca.tipoPiscina, filters.normalizacion);
      return {
        ...marca,
        atletaNombre: atleta ? `${atleta.nombres} ${atleta.apellidos}` : 'Atleta no encontrado',
        atletaCedula: atleta?.cedula || '—',
        tiempoMostradoSeg: norm.segundos,
        esConvertido: norm.convertido,
        piscinaDestino: norm.destino,
      };
    });
  }, [marcas, atletas, filters.normalizacion]);

  const resultados = useMemo(() => {
    const texto = filters.query.trim().toLowerCase();
    return marcasEnriquecidas.filter((item) => {
      if (filters.atleta && item.idAtleta !== filters.atleta) return false;
      if (filters.estilo && item.estilo !== filters.estilo) return false;
      if (filters.distancia && String(item.distanciaM) !== String(filters.distancia)) return false;
      if (filters.piscina && item.tipoPiscina !== filters.piscina) return false;
      if (
        texto &&
        !item.atletaNombre.toLowerCase().includes(texto) &&
        !item.atletaCedula.toLowerCase().includes(texto) &&
        !item.estilo.toLowerCase().includes(texto) &&
        !String(item.contextoNombre || '').toLowerCase().includes(texto)
      ) {
        return false;
      }
      return true;
    });
  }, [marcasEnriquecidas, filters]);

  const filtrosActivos = useMemo(() => {
    const lista = [];
    if (filters.atleta) {
      const atl = atletas.find((a) => a.id === filters.atleta);
      lista.push({ key: 'atleta', label: atl ? atl.nombres : 'Atleta' });
    }
    if (filters.estilo) lista.push({ key: 'estilo', label: filters.estilo });
    if (filters.distancia) lista.push({ key: 'distancia', label: `${filters.distancia}m` });
    if (filters.piscina) lista.push({ key: 'piscina', label: `Piscina ${filters.piscina}` });
    if (filters.normalizacion !== 'reales') {
      lista.push({ key: 'normalizacion', label: `FINA ${filters.normalizacion === 'a_50m' ? '50m' : '25m'}` });
    }
    return lista;
  }, [filters, atletas]);

  const estadisticas = useMemo(() => {
    const total = resultados.length;
    const recordsPb = resultados.filter((m) => m.esPb).length;
    const conSwolf = resultados.filter((m) => m.swolf != null);
    const promedioSwolf = conSwolf.length
      ? Math.round(conSwolf.reduce((acc, m) => acc + m.swolf, 0) / conSwolf.length)
      : '—';
    return { total, recordsPb, promedioSwolf };
  }, [resultados]);

  return { filters, setFilter, quitarFiltro, limpiarFiltros, filtrosActivos, resultados, estadisticas };
}