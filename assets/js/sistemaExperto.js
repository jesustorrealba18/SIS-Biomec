(function() {
    'use strict';

    const API_URL = 'index.php?p=sistemaExperto';

    // Estado del modulo servido por el controlador (estadoInicial/evaluar)
    let ESTADO = null;
    let graficaRiesgo = null;
    let selectsPoblados = false;

    const ESTILOS_SEVERIDAD = {
        alerta: {
            borde: 'border-l-4 border-l-red-500',
            icono: 'fa-triangle-exclamation',
            iconoColor: 'text-red-500 bg-red-500/10',
            badge: 'bg-red-500/15 text-red-600 dark:text-red-400',
            badgeTxt: 'Alerta'
        },
        aviso: {
            borde: 'border-l-4 border-l-amber-500',
            icono: 'fa-circle-exclamation',
            iconoColor: 'text-amber-500 bg-amber-500/10',
            badge: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
            badgeTxt: 'Aviso'
        },
        info: {
            borde: 'border-l-4 border-l-emerald-500',
            icono: 'fa-arrow-trend-up',
            iconoColor: 'text-emerald-500 bg-emerald-500/10',
            badge: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
            badgeTxt: 'Info'
        }
    };

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));

    const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

    function fmtFecha(iso) {
        if (!iso) return '';
        const d = new Date(String(iso).replace(' ', 'T'));
        if (isNaN(d)) return esc(iso);
        const hoy = new Date();
        const mismoDia = d.toDateString() === hoy.toDateString();
        const ayer = new Date(hoy);
        ayer.setDate(hoy.getDate() - 1);
        const hh = String(d.getHours()).padStart(2, '0');
        const mm = String(d.getMinutes()).padStart(2, '0');
        if (mismoDia) return `Hoy, ${hh}:${mm}`;
        if (d.toDateString() === ayer.toDateString()) return `Ayer, ${hh}:${mm}`;
        return `${d.getDate()} ${MESES[d.getMonth()]}, ${hh}:${mm}`;
    }

    // ----------------------------------------------------------------
    // Carga de datos
    // ----------------------------------------------------------------

    async function cargarEstado() {
        try {
            const res = await fetch(`${API_URL}&accion=estadoInicial`, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            if (data.ok) {
                aplicar(data);
                if (!data.servicio_online) {
                    mostrarToast('Microservicio offline — se muestra la ultima evaluacion guardada.', 'aviso');
                }
            }
        } catch {
            mostrarToast('No se pudo cargar el estado del Sistema Experto.', 'error');
        }
    }

    async function evaluarAhora() {
        const btn = document.getElementById('btnEvaluar');
        if (!btn || btn.disabled) return;
        const icono = btn.querySelector('i');
        btn.disabled = true;
        icono.classList.remove('fa-sync-alt');
        icono.classList.add('fa-spinner', 'fa-spin');

        try {
            const res = await fetch(`${API_URL}&accion=evaluar`, { method: 'POST', headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.error || `Error HTTP ${res.status}`);
            }
            aplicar(data);
            const ev = data.evaluacion || {};
            mostrarToast(`Motor ${ev.motor || 'simbolico'} ejecutado · ${ev.total_reglas || 0} reglas · ${ev.reglas_disparadas || 0} disparos · ${ev.atletas_evaluados || 0} atletas evaluados.`);
        } catch (e) {
            mostrarToast(e.message || 'El motor no pudo ejecutarse. Verifica que el microservicio este activo.', 'error');
        } finally {
            icono.classList.add('fa-sync-alt');
            icono.classList.remove('fa-spinner', 'fa-spin');
            btn.disabled = false;
        }
    }

    // ----------------------------------------------------------------
    // Render
    // ----------------------------------------------------------------

    function aplicar(data) {
        ESTADO = data;
        poblarSelects();
        renderKpis();
        renderFeed();
        renderGrafica();
    }

    function poblarSelects() {
        const filtro = document.getElementById('filtroAtleta');
        const selector = document.getElementById('selectorAtletaGrafica');
        if (!filtro || !selector || !ESTADO) return;

        const valorFiltro = filtro.value;
        const valorSelector = selector.value;
        filtro.innerHTML = '<option value="">Todos los atletas</option>';
        selector.innerHTML = '<option value="">Equipo (promedio)</option>';

        (ESTADO.atletas || []).forEach((a) => {
            filtro.insertAdjacentHTML('beforeend',
                `<option value="${esc(a.id)}">${esc(a.nombre)}${a.categoria ? ' · ' + esc(a.categoria) : ''}</option>`);
            selector.insertAdjacentHTML('beforeend',
                `<option value="${esc(a.id)}">${esc(a.nombre)}</option>`);
        });

        if ([...filtro.options].some((o) => o.value === valorFiltro)) filtro.value = valorFiltro;
        if ([...selector.options].some((o) => o.value === valorSelector)) selector.value = valorSelector;
        selectsPoblados = true;
    }

    function renderKpis() {
        if (!ESTADO) return;
        const k = ESTADO.kpis || {};

        const elAlertas = document.getElementById('kpiAlertas');
        const elRiesgo = document.getElementById('kpiAtletasRiesgo');
        const elRecom = document.getElementById('kpiRecomVigentes');
        const elDetalle = document.getElementById('kpiRecomDetalle');
        const elIndice = document.getElementById('kpiIndice');
        const elIndiceSub = document.getElementById('kpiIndiceSub');

        if (elAlertas) elAlertas.textContent = k.alertas_activas ?? 0;
        if (elRiesgo) elRiesgo.textContent = k.atletas_en_riesgo ?? 0;
        if (elRecom) elRecom.textContent = k.recomendaciones_vigentes ?? 0;
        if (elDetalle && k.detalle) elDetalle.textContent = k.detalle;
        if (elIndice) elIndice.innerHTML = (k.indice_equipo ?? '--') + '<span class="text-sm font-bold text-gray-400">/100</span>';

        if (elIndiceSub && k.delta_semana !== null && k.delta_semana !== undefined) {
            const d = Number(k.delta_semana);
            const color = d > 0 ? 'text-red-500 dark:text-red-400' : 'text-emerald-500 dark:text-emerald-400';
            const icono = d > 0 ? 'fa-arrow-up' : 'fa-arrow-down';
            elIndiceSub.className = `text-[10px] ${color}`;
            elIndiceSub.innerHTML = `<i class="fas ${icono} mr-1"></i> ${d > 0 ? '+' : ''}${d}% vs semana anterior`;
        }
    }

    function renderFeed() {
        const cont = document.getElementById('feedRecomendaciones');
        if (!cont || !ESTADO) return;

        const fAtleta = document.getElementById('filtroAtleta').value;
        const fTipo = document.getElementById('filtroTipo').value;
        const fSev = document.getElementById('filtroSeveridad').value;

        let visibles = 0;
        const total = (ESTADO.feed || []).reduce((n, f) => n + (f.recomendaciones || []).length, 0);
        const cards = [];

        (ESTADO.feed || []).forEach((f) => {
            (f.recomendaciones || []).forEach((r) => {
                if (fAtleta && String(f.id_atleta) !== fAtleta) return;
                if (fTipo && r.tipo !== fTipo) return;
                if (fSev && r.severidad !== fSev) return;
                visibles++;
                cards.push(renderCard(f, r));
            });
        });

        cont.innerHTML = cards.length
            ? cards.join('')
            : '<p class="text-xs text-gray-400 text-center py-6">Sin recomendaciones para los filtros seleccionados. Ejecuta el motor con el boton Evaluar ahora.</p>';

        const contador = document.getElementById('contadorFeed');
        if (contador) contador.textContent = `Mostrando ${visibles} de ${total} recomendaciones`;

        cont.querySelectorAll('[data-rec]').forEach((b) => {
            b.addEventListener('click', () => abrirArbol(b.dataset.rec));
        });
    }

    function renderCard(f, r) {
        const st = ESTILOS_SEVERIDAD[r.severidad] || ESTILOS_SEVERIDAD.info;
        const evidencia = (r.evidencia || []).map((e) =>
            `<span class="text-[10px] px-2 py-1 rounded-lg bg-gray-100 dark:bg-[#252345] text-gray-600 dark:text-gray-300">${esc(e)}</span>`
        ).join('');

        return `
        <div class="border border-gray-200 dark:border-[#252345] rounded-xl p-4 ${st.borde} hover:shadow-md transition">
            <div class="flex flex-col sm:flex-row gap-4">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 ${st.iconoColor}">
                    <i class="fas ${st.icono}"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">${esc(r.titulo || r.nombre_regla)}</h4>
                        <span class="text-[10px] px-2 py-0.5 rounded-full font-bold ${st.badge}">${st.badgeTxt}</span>
                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-indigo-500/10 text-indigo-500 dark:text-indigo-300 font-bold">${esc(r.tipo)}</span>
                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-gray-100 dark:bg-[#252345] text-gray-500 dark:text-gray-400 font-mono font-bold">${esc(r.codigo_regla)}</span>
                        <span class="text-[10px] text-gray-400 sm:ml-auto">${esc(fmtFecha(f.fecha))}</span>
                    </div>
                    <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">
                        <i class="fas fa-swimmer mr-1 text-gray-400"></i><strong class="text-gray-800 dark:text-gray-200">${esc(f.nombre)}</strong>
                        <span class="text-gray-400">· ${esc(f.categoria || 'Sin categoria')}</span>
                        <span class="text-gray-400">· Riesgo ${parseInt(f.indice_riesgo, 10)}/100</span>
                    </p>
                    <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">${esc(r.descripcion)}</p>
                    <div class="flex flex-wrap gap-2 mt-2">${evidencia}</div>
                    <div class="flex flex-wrap gap-2 mt-3">
                        <button type="button" data-rec="${esc(r.codigo_regla + ':' + f.id_atleta)}" class="btnVerArbol text-[11px] font-bold px-3 py-1.5 rounded-lg bg-indigo-500/10 text-indigo-500 dark:text-indigo-300 hover:bg-indigo-500/20 transition">
                            <i class="fas fa-diagram-project mr-1"></i> Ver arbol de decision
                        </button>
                        <a href="index.php?p=${esc(r.modulo || 'inicio')}" class="text-[11px] font-bold px-3 py-1.5 rounded-lg bg-gray-100 dark:bg-[#252345] text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-[#3a3663] transition">
                            <i class="fas fa-arrow-right mr-1"></i> ${esc(r.modulo_txt || 'Ver modulo')}
                        </a>
                    </div>
                </div>
            </div>
        </div>`;
    }

    function buscarRecomendacion(clave) {
        if (!ESTADO) return null;
        const [codigo, idAtleta] = clave.split(':');
        for (const f of ESTADO.feed || []) {
            if (String(f.id_atleta) !== idAtleta) continue;
            for (const r of f.recomendaciones || []) {
                if (r.codigo_regla === codigo) return r;
            }
        }
        return null;
    }

    function abrirArbol(clave) {
        const rec = buscarRecomendacion(clave);
        const modal = document.getElementById('modalArbol');
        if (!rec || !modal) return;

        document.getElementById('modalArbolTitulo').textContent = rec.arbol?.titulo || `Arbol de decision · ${rec.codigo_regla}`;

        const pasos = (rec.arbol?.pasos || []).map((p) => `
            <div class="arbol-nodo">
                <p class="text-xs font-semibold text-gray-800 dark:text-gray-200">${esc(p.pregunta)}</p>
                <span class="inline-block mt-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">Si \u2193</span>
                <p class="arbol-no">No \u2192 ${esc(p.alternativa || 'la regla no aplicaria')}</p>
            </div>
            <div class="text-center text-gray-400 text-xs py-0.5"><i class="fas fa-arrow-down"></i></div>
        `).join('');

        const colorFinal = rec.severidad === 'alerta'
            ? { borde: 'border-red-500', fondo: 'bg-red-500/10', texto: 'text-red-600 dark:text-red-400', icono: 'fa-triangle-exclamation' }
            : rec.severidad === 'aviso'
                ? { borde: 'border-amber-500', fondo: 'bg-amber-500/10', texto: 'text-amber-600 dark:text-amber-400', icono: 'fa-circle-exclamation' }
                : { borde: 'border-emerald-500', fondo: 'bg-emerald-500/10', texto: 'text-emerald-600 dark:text-emerald-400', icono: 'fa-circle-check' };

        document.getElementById('modalArbolContenido').innerHTML = pasos + `
            <div class="arbol-nodo final ${colorFinal.borde} ${colorFinal.fondo}">
                <p class="text-xs font-bold ${colorFinal.texto}">
                    <i class="fas ${colorFinal.icono} mr-1"></i>${esc(rec.arbol?.final || rec.descripcion)}
                </p>
            </div>`;

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function cerrarArbol() {
        const modal = document.getElementById('modalArbol');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function renderGrafica() {
        const canvas = document.getElementById('graficaRiesgo');
        if (!canvas || typeof Chart === 'undefined' || !ESTADO) return;

        const sel = document.getElementById('selectorAtletaGrafica').value;
        const historico = ESTADO.historico || [];

        if (!historico.length) {
            if (graficaRiesgo) { graficaRiesgo.destroy(); graficaRiesgo = null; }
            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.fillStyle = '#9ca3af';
            ctx.font = '13px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('Sin historico todavia — ejecuta el motor para generar evaluaciones', canvas.width / 2, canvas.height / 2);
            return;
        }

        // Agrupar por fecha: promedio del equipo o el atleta seleccionado
        const porFecha = new Map();
        historico.forEach((h) => {
            if (sel && String(h.id_atleta) !== sel) return;
            const lista = porFecha.get(h.fecha) || [];
            lista.push(parseInt(h.indice, 10));
            porFecha.set(h.fecha, lista);
        });

        const fechas = [...porFecha.keys()].sort();
        const datos = fechas.map((f) => Math.round(porFecha.get(f).reduce((a, b) => a + b, 0) / porFecha.get(f).length));
        const labels = fechas.map((f) => {
            const d = new Date(f + 'T00:00:00');
            return `${d.getDate()} ${MESES[d.getMonth()]}`;
        });

        const ultimo = datos[datos.length - 1] ?? 0;
        const color = ultimo >= 60 ? '#ef4444' : ultimo >= 40 ? '#f59e0b' : '#10b981';

        const esOscuro = document.documentElement.classList.contains('dark');
        const colorTexto = esOscuro ? '#6b7280' : '#4b5563';
        const colorGrid = esOscuro ? '#25234540' : '#e5e7eb40';

        if (graficaRiesgo) graficaRiesgo.destroy();

        graficaRiesgo = new Chart(canvas, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Indice de riesgo',
                    data: datos,
                    borderColor: color,
                    backgroundColor: color + '1A',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointRadius: 4,
                    pointBackgroundColor: color
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { color: colorGrid }, ticks: { color: colorTexto, maxTicksLimit: 8 } },
                    y: {
                        grid: { color: colorGrid },
                        ticks: { color: colorTexto },
                        min: 0, max: 100
                    }
                }
            }
        });
    }

    // ----------------------------------------------------------------
    // Utilidades / eventos
    // ----------------------------------------------------------------

    function mostrarToast(texto, tipo) {
        const toast = document.getElementById('toastDemo');
        const span = document.getElementById('toastDemoTexto');
        const icono = toast ? toast.querySelector('i') : null;
        if (!toast || !span) return;
        span.textContent = texto;
        if (icono) {
            icono.className = tipo === 'error'
                ? 'fas fa-circle-exclamation text-red-500 mt-0.5'
                : tipo === 'aviso'
                    ? 'fas fa-circle-exclamation text-amber-500 mt-0.5'
                    : 'fas fa-circle-check text-indigo-500 mt-0.5';
        }
        toast.classList.remove('hidden');
        clearTimeout(toast._t);
        toast._t = setTimeout(() => toast.classList.add('hidden'), 4000);
    }

    function init() {
        cargarEstado();

        ['filtroAtleta', 'filtroTipo', 'filtroSeveridad'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.addEventListener('change', renderFeed);
        });

        const selG = document.getElementById('selectorAtletaGrafica');
        if (selG) selG.addEventListener('change', renderGrafica);

        const btnCerrar = document.getElementById('modalArbolCerrar');
        const backdrop = document.getElementById('modalArbolBackdrop');
        if (btnCerrar) btnCerrar.addEventListener('click', cerrarArbol);
        if (backdrop) backdrop.addEventListener('click', cerrarArbol);
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') cerrarArbol();
        });

        const btnEvaluar = document.getElementById('btnEvaluar');
        if (btnEvaluar) btnEvaluar.addEventListener('click', evaluarAhora);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
