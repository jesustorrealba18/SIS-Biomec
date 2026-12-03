
const API_ASISTENCIA = 'index.php?p=asistencia';
let html5QrCode; // Variable global para la cámara

async function peticionAjax(accion, datos = null) {
    const opciones = { method: datos ? 'POST' : 'GET' };
    if (datos) opciones.body = datos; 
    try {
        const res = await fetch(`${API_ASISTENCIA}&accion=${accion}`, opciones);
        return await res.json();
    } catch (error) {
        UI.error('Error de Conexión', 'No se pudo comunicar con el servidor.');
        return null;
    }
}

const Asistencia = {
    idSesionActual: null,
    procesandoLectura: false,
    camaraActiva: false,

    init: () => {
        Asistencia.cargarSesionesDropdown();


document.getElementById('selectSesion').addEventListener('change', async (e) => {
    const select = e.target;
    const idSesion = select.value;
    const optionSeleccionada = select.options[select.selectedIndex];
    const estado = optionSeleccionada?.dataset?.estado || '';

    if (Asistencia.camaraActiva) {
        await Asistencia.detenerCamara();
    }

    // Limpiar tabla si no hay sesión
    if (!idSesion) {
        Asistencia.idSesionActual = null;
        //document.getElementById('tablaAtletas').innerHTML = '<tr><td colspan="4" class="py-8 text-center text-gray-600 italic">Seleccione una sesión para cargar la lista.</td></tr>';
        Asistencia.limpiarTabla();
        return;
    }

    // Si la sesión está Parcial, cargar lista directamente
    if (estado === 'Parcial') {
        Asistencia.idSesionActual = idSesion;
        Asistencia.cargarListaAtletas();
        return;
    }

    // Si la sesión está Planificada, preguntar si iniciar
    if (estado === 'Planificada') {
        const confirmar = await UI.confirmar(
            'Iniciar Sesión',
            'La sesión seleccionada está planificada. ¿Deseas iniciarla para tomar asistencia?'
        );

        if (confirmar.isConfirmed) {
            // Llamar al endpoint de sesiones para cambiar el estado
            const formData = new FormData();
            formData.append('id_sesion', idSesion);
            
            try {
                const respuesta = await fetch('index.php?p=sesiones&accion=iniciarSesion', {
                    method: 'POST',
                    body: formData
                });
                const resultado = await respuesta.json();

                if (resultado && resultado.status === 'success') {
                    // Actualizar el estado en el select (visual)
                    optionSeleccionada.dataset.estado = 'Parcial';
                    optionSeleccionada.textContent = optionSeleccionada.textContent.replace(/\(Planificada\)/, '(Parcial)');
                    UI.exito('Iniciada', resultado.message);
                    
                    // Ahora cargar la lista (la sesión ya está Parcial)
                    Asistencia.idSesionActual = idSesion;
                    Asistencia.cargarListaAtletas();
                } else {
                    UI.error('Error', resultado?.message || 'No se pudo iniciar la sesión.');
                    // No cargar lista, mostrar mensaje en tabla
                   Asistencia.limpiarTabla('No se pudo iniciar la sesión. Intenta de nuevo.');
                }
            } catch (error) {
                UI.error('Error de Conexión', 'No se pudo comunicar con el servidor.');
                Asistencia.limpiarTabla('Error de conexión. Verifica tu red.');
            }
        } else {
            // Usuario canceló → NO cargar lista, mostrar mensaje
           Asistencia.limpiarTabla('Debes iniciar la sesión de entrenamiento para registrar asistencia.');
        }
        return; // Salir, no cargar lista por defecto
    }

    // Si el estado es otro (Completada, Cancelada, etc.) no debería aparecer, pero por seguridad
    if (estado) {
        UI.advertencia('Estado no válido', 'Esta sesión no está disponible para tomar asistencia.');
        document.getElementById('tablaAtletas').innerHTML = `<tr><td colspan="4" class="py-8 text-center text-gray-500 dark:text-gray-400">
            La sesión está ${estado}. No se puede registrar asistencia.
        </td></tr>`;
    } else {
        // Fallback (si no hay estado)
        Asistencia.idSesionActual = idSesion;
        Asistencia.cargarListaAtletas();
    }
});


       
        const btnCamara = document.getElementById('btnActivarCamara');
        if (btnCamara) {
            // Removemos eventos anteriores si los hay y asignamos el nuevo
            btnCamara.replaceWith(btnCamara.cloneNode(true));
            document.getElementById('btnActivarCamara').addEventListener('click', Asistencia.toggleCamara);
        }
    },

    /**
     * Renderiza las sesiones activas dentro del select del header
     */
    cargarSesionesDropdown: async () => {
        const select = document.getElementById('selectSesion');
        
        // Petición GET limpia al controlador pivote
        const respuesta = await peticionAjax('listar_sesiones_activas');

        if (!respuesta || respuesta.status !== 'success') {
            select.innerHTML = '<option value="">Error al cargar cronograma</option>';
            return;
        }

        const sesiones = respuesta.data;

        if (sesiones.length === 0) {
            select.innerHTML = '<option value="">No hay entrenamientos para hoy</option>';
            return;
        }

       
        select.innerHTML = '<option value="">Seleccione una sesión activa...</option>';
        sesiones.forEach(sesion => {
            select.innerHTML += `
                <option value="${sesion.id_sesion}" data-estado="${sesion.estado}">
                    ${sesion.grupo_nombre} - ${formatearFecha(sesion.fecha)} (${sesion.estado})
                </option>
            `;
        });
    },

    iniciarCamara: () => {
        if (!Asistencia.idSesionActual) {
            UI.advertencia('Falta Información', 'Debe seleccionar una sesión de entrenamiento antes de activar el escáner.');
            return;
        }

        const btn = document.getElementById('btnActivarCamara');
        btn.innerHTML = '<i class="fas fa-spinner animate-spin"></i> Conectando...';
        btn.disabled = true;

        html5QrCode = new Html5Qrcode("visorCamara");

        html5QrCode.start(
            { facingMode: "environment" }, // Prioriza la cámara trasera en celulares
            { fps: 10, qrbox: { width: 250, height: 250 } },
            Asistencia.alDetectarQR,
            (error) => { /* Ignoramos los frames donde no hay QR */ }
        ).then(() => {
            btn.innerHTML = '<i class="fas fa-camera text-emerald-400"></i> Cámara Activa';
            document.getElementById('txtScanEstado').textContent = 'Apunte el QR del atleta a la cámara...';
        }).catch(err => {
            console.error("Motivo exacto del bloqueo de cámara:", err);
            
            // Le damos al usuario un mensaje más inteligente
            let msjError = 'No se pudo acceder a la cámara. Verifique los Justificados del navegador.';
            if (err && err.name === 'NotAllowedError') msjError = 'El navegador bloqueó el Justificado de la cámara.';
            if (err && err.name === 'NotFoundError') msjError = 'No se detectó ninguna cámara en este dispositivo.';
            if (err && err.name === 'NotReadableError') msjError = 'La cámara ya está siendo usada por otra aplicación.';
            
            UI.error('Error de Hardware', msjError);
            btn.innerHTML = 'Reintentar Cámara';
            btn.disabled = false;

        });
    },

    alDetectarQR: async (tokenCapturado) => {
        if (Asistencia.procesandoLectura) return; // Evita lecturas dobles muy rápidas
        Asistencia.procesandoLectura = true;

        const txtEstado = document.getElementById('txtScanEstado');
        txtEstado.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> <span class="text-indigo-400">Procesando token...</span>';

        const formData = new FormData();
        formData.append('id_sesion', Asistencia.idSesionActual);
        formData.append('token_qr', tokenCapturado);

        const respuesta = await peticionAjax('registrar_por_qr', formData);

        const config = UI.obtenerConfig();

        if (respuesta && respuesta.status === 'success') {
            document.getElementById('beepSuccess')?.play();
            Asistencia.cargarListaAtletas(); 
            
            Swal.fire({
                /* toast: true, position: 'top-end', icon: 'success',
                title: `Asistencia: ${respuesta.nombre_atleta}`,
                showConfirmButton: false, timer: 2000, background: '#10b981', color: '#fff' */
                 ...config,
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: `Asistencia: ${respuesta.nombre_atleta}`,
            showConfirmButton: false,
            timer: 2000
            });
        } else if (respuesta && respuesta.status === 'info') {
            Swal.fire({
                /* toast: true, position: 'top-end', icon: 'info',
                title: respuesta.message,
                showConfirmButton: false, timer: 3000, background: '#3b82f6', color: '#fff' */
                ...config,
            toast: true,
            position: 'top-end',
            icon: 'info',
            title: respuesta.message,
            showConfirmButton: false,
            timer: 3000
            });
        } else {
            document.getElementById('beepError')?.play();
            Swal.fire({
               /*  toast: true, position: 'top-end', icon: 'error',
                title: respuesta?.message || 'Token inválido',
                showConfirmButton: false, timer: 3000, background: '#ef4444', color: '#fff' */
                  ...config,
            toast: true,
            position: 'top-end',
            icon: 'error',
            title: respuesta?.message || 'Token inválido',
            showConfirmButton: false,
            timer: 3000
            });
        }

        // Liberamos el candado para la siguiente lectura después de 2 segundos
        setTimeout(() => { 
            Asistencia.procesandoLectura = false; 
            // Restauramos el mensaje si la cámara sigue activa
            if(Asistencia.camaraActiva){
                txtEstado.innerHTML = '<i class="fas fa-qrcode fa-fade mr-1"></i> Apunte el QR del atleta a la cámara...';
            }
        }, 2000);
    },

   toggleCamara: async () => {
       
        if (!Asistencia.idSesionActual) {
            UI.advertencia('Falta Información', 'Debe seleccionar una sesión de entrenamiento antes de activar el escáner.');
            return;
        }

        const btn = document.getElementById('btnActivarCamara');
        const txtEstado = document.getElementById('txtScanEstado');
        const visor = document.getElementById('visorCamara');

        if (Asistencia.camaraActiva) {
            try {
                btn.innerHTML = '<i class="fas fa-spinner animate-spin mr-2"></i> Deteniendo...';
                btn.disabled = true;

                if (html5QrCode) {
                    await html5QrCode.stop();
                    html5QrCode.clear(); // Limpia el canvas de video
                }
                Asistencia.camaraActiva = false;
                
                // Restauramos el Botón a su estado original (Azul/Indigo)
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-camera mr-2"></i> Activar Cámara';
                btn.className = "w-full bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-3 rounded-xl transition duration-300 shadow-lg shadow-indigo-500/20 uppercase text-xs tracking-widest";
                
                // Restauramos textos e interfaz negra
                txtEstado.innerHTML = '<i class="fas fa-power-off mr-1"></i> Cámara apagada.';
                txtEstado.className = "text-[10px] text-gray-500 mt-3 font-mono";
                visor.innerHTML = '<span class="text-gray-600 text-sm"><i class="fas fa-video-slash text-3xl mb-2 block"></i> Cámara en espera</span>';
                
            } catch (err) {
                console.error("Error al detener la cámara", err);
                btn.disabled = false;
            }
            return; // Salimos de la función
        }

        // ==============================================================
        // SI LA CÁMARA ESTÁ APAGADA -> LA ENCENDEMOS 
        // ==============================================================
        btn.innerHTML = '<i class="fas fa-spinner animate-spin mr-2"></i> Conectando...';
        btn.disabled = true;

        if (!html5QrCode) {
            html5QrCode = new Html5Qrcode("visorCamara");
        }

        try {
            await html5QrCode.start(
                { facingMode: "environment" }, 
                { fps: 10, qrbox: { width: 250, height: 250 } },
                Asistencia.alDetectarQR, 
                (error) => { /* Ignoramos los frames donde no hay QR */ }
            );

           
            Asistencia.camaraActiva = true;
            btn.disabled = false;
            
            
            btn.innerHTML = '<i class="fas fa-times-circle mr-2"></i> Detener Cámara';
            btn.className = "w-full bg-red-600 hover:bg-red-500 text-white font-bold py-3 rounded-xl transition duration-300 shadow-lg shadow-red-500/20 uppercase text-xs tracking-widest";
            
            
            txtEstado.innerHTML = '<i class="fas fa-qrcode fa-fade mr-1"></i> Apunte el QR del atleta a la cámara...';
            txtEstado.className = "text-[10px] text-emerald-400 mt-3 font-mono transition-colors";

        } catch (err) {
            
            console.error("Motivo exacto del bloqueo de cámara:", err);
            Asistencia.camaraActiva = false;
            
            let msjError = 'No se pudo acceder a la cámara. Verifique los permisos del navegador.';
            if (err && err.name === 'NotAllowedError') msjError = 'El navegador bloqueó el permiso de la cámara.';
            if (err && err.name === 'NotFoundError') msjError = 'No se detectó ninguna cámara en este dispositivo.';
            if (err && err.name === 'NotReadableError') msjError = 'La cámara ya está siendo usada por otra aplicación.';
            
            UI.error('Error de Hardware', msjError);
            
            
            btn.innerHTML = '<i class="fas fa-camera mr-2"></i> Reintentar Cámara';
            btn.className = "w-full bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-3 rounded-xl transition duration-300 shadow-lg shadow-indigo-500/20 uppercase text-xs tracking-widest";
            btn.disabled = false;
            
            txtEstado.innerHTML = '<i class="fas fa-exclamation-triangle text-red-500 mr-1"></i> Error de hardware.';
        }
    },

    detenerCamara: async () => {
        if (!Asistencia.camaraActiva) return;

        const btn = document.getElementById('btnActivarCamara');
        const txtEstado = document.getElementById('txtScanEstado');
        const visor = document.getElementById('visorCamara');

        try {
            if (html5QrCode) {
                await html5QrCode.stop();
                html5QrCode.clear();
            }
        } catch (err) {
            console.error("Error al detener la cámara al cambiar de sesión", err);
        }finally {
            html5QrCode = null; // <-- Garantiza instancia limpia al volver a encender
            Asistencia.camaraActiva = false;
        }

        Asistencia.camaraActiva = false;

        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-camera mr-2"></i> Activar Cámara';
            btn.className = "w-full bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-3 rounded-xl transition duration-300 shadow-lg shadow-indigo-500/20 uppercase text-xs tracking-widest cursor-pointer";
        }
        if (txtEstado) {
            txtEstado.innerHTML = '<i class="fas fa-power-off mr-1"></i> Cámara apagada.';
            txtEstado.className = "text-[10px] text-gray-500 mt-3 font-mono";
        }
        if (visor) {
            visor.innerHTML = '<span class="text-gray-500 dark:text-gray-600 text-sm"><i class="fas fa-video-slash text-3xl mb-2 block"></i> Cámara en espera</span>';
        }
    },

    // =================================================================
    // ACCIONES MANUALES
    // =================================================================

    accionManual: async (id_atleta, estado, nombre_atleta) => {
        if (!Asistencia.idSesionActual) return;

        const accionVisual = estado === 'Ausente' ? 'FALTA' : estado.toUpperCase();
        const colorConf = estado === 'Presente' ? '#10b981' : (estado === 'Ausente' ? '#ef4444' : '#f59e0b');

        // REGLA 3: Evitar el error de "dedo gordo"
        const confirmacion = await UI.confirmar(
        `¿Registrar ${accionVisual}?`,
        `Atleta seleccionado: <b class="text-lg text-indigo-400">${nombre_atleta}</b>`
        );

        if (!confirmacion.isConfirmed) return;

        let justificacion = 'Asistencia validada manualmente';

       
        if (estado === 'Justificado') {
            const result = await UI.pedirJustificacion(
                `Motivo del Estado`, 
                `Explique el motivo por el cual ${nombre_atleta} no participará.`
            );
            
            if (!result.isConfirmed) return; // Canceló la acción
            justificacion = result.value;
        }

        const formData = new FormData();
        formData.append('id_sesion', Asistencia.idSesionActual);
        formData.append('id_atleta', id_atleta);
        formData.append('estado_asistencia', estado);
        formData.append('justificacion', justificacion);
        formData.append('tipo', 'Manual');

        const respuesta = await peticionAjax('registrar_manual', formData);

        if (respuesta && respuesta.status === 'success') {
            UI.exito('Guardado', 'El estado fue actualizado correctamente.');
            Asistencia.cargarListaAtletas();
        } else {
           
            UI.error('Error', respuesta.message || 'Ocurrió un error inesperado al procesar los datos.');
        }
    },

cargarListaAtletas: async () => {
    if (!Asistencia.idSesionActual) return;

    const tbody = document.getElementById('tablaAtletas');
    
    if ($.fn.DataTable.isDataTable('#tablaAsistenciaDT')) {
        $('#tablaAsistenciaDT').DataTable().destroy();
    }

    tbody.innerHTML = `
        <tr>
            <td colspan="4" class="py-8 text-center text-gray-500 dark:text-gray-400">
                <i class="fas fa-spinner animate-spin mr-2 text-indigo-500"></i> Cargando convocados...
            </td>
        </tr>`;

    const respuesta = await peticionAjax(`cargar_atletas&id_sesion=${Asistencia.idSesionActual}`);

    if (!respuesta || respuesta.status !== 'success') {
        tbody.innerHTML = `<tr><td colspan="4" class="py-8 text-center text-red-600 dark:text-red-400">${respuesta?.message || 'Error al cargar los datos.'}</td></tr>`;
        return;
    }

    const atletas = respuesta.data;
    
    if (atletas.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" class="py-8 text-center text-gray-500 dark:text-gray-400 italic">No hay atletas activos registrados para esta sesión.</td></tr>';
        document.getElementById('statTotal').textContent = '0';
        document.getElementById('statPresentes').textContent = '0';
        document.getElementById('statAusentes').textContent = '0';
        return;
    }

    let html = '';
    let contPresentes = 0;
    let contAusentes = 0;

    atletas.forEach(atleta => {
        
        if (atleta.estado === 'Presente') contPresentes++;
        else if (atleta.estado === 'Ausente' || atleta.estado === 'Justificado') contAusentes++;

        let badgeClass = 'bg-gray-100 dark:bg-gray-500/10 text-gray-600 dark:text-gray-400 border-gray-300 dark:border-gray-500/20';
        let textoEstado = '<i class="fas fa-minus mr-1"></i> Pendiente';
        let etiquetaQR = atleta.tipo === 'QR' ? ' <span class="ml-1 text-[9px] text-blue-600 dark:text-blue-400 font-bold">(QR)</span>' : '';
        
        if (atleta.estado === 'Presente') {
            badgeClass = 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-200 dark:border-emerald-500/30';
            textoEstado = `<i class="fas fa-check-circle mr-1"></i> Presente${etiquetaQR}`;
        } else if (atleta.estado === 'Ausente') {
            badgeClass = 'bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 border-red-200 dark:border-red-500/30';
            textoEstado = '<i class="fas fa-times-circle mr-1"></i> Faltó';
        } else if (atleta.estado === 'Justificado') {
            badgeClass = 'bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-200 dark:border-amber-500/30';
            textoEstado = '<i class="fas fa-user-clock mr-1"></i> Justificado';
        }

        const esInmutableQR = (atleta.tipo === 'QR' && atleta.estado === 'Presente');

        const renderBtn = (accionBtn, iconoNormal) => {
            const baseClass = "w-7 h-7 rounded border transition-all shadow-sm flex items-center justify-center";
            
            if (esInmutableQR) {
                return `
                    <button class="${baseClass} opacity-30 cursor-not-allowed border-gray-300 dark:border-gray-500/30 bg-gray-100 dark:bg-gray-500/10 text-gray-500 dark:text-gray-400" 
                            disabled title="Inmutable: Validado mediante Escáner QR">
                        <i class="fas fa-lock text-xs"></i>
                    </button>`;
            }

            const estilos = {
                'Presente': { 
                    color: 'emerald', 
                    bg: 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-200 dark:border-emerald-500/20' 
                },
                'Ausente': { 
                    color: 'red', 
                    bg: 'bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 border-red-200 dark:border-red-500/20' 
                },
                'Justificado': { 
                    color: 'amber', 
                    bg: 'bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-200 dark:border-amber-500/20' 
                }
            };

            const cfg = estilos[accionBtn];

            if (atleta.estado === accionBtn) {
                return `
                    <button class="${baseClass} opacity-30 cursor-not-allowed ${cfg.bg}" 
                            disabled title="El atleta ya se encuentra registrado como ${accionBtn}">
                        <i class="fas ${iconoNormal} text-xs"></i>
                    </button>`;
            }

            return `
                <button onclick="Asistencia.accionManual(${atleta.id_atleta}, '${accionBtn}', '${atleta.nombres} ${atleta.apellidos}')" 
                        class="${baseClass} ${cfg.bg} hover:bg-${cfg.color}-500 hover:text-white cursor-pointer" 
                        title="Marcar como ${accionBtn}">
                    <i class="fas ${iconoNormal} text-xs"></i>
                </button>`;
        };

        html += `
            <tr class="border-b border-gray-200 dark:border-[#252345] hover:bg-gray-100 dark:hover:bg-[#1b1937] transition-colors">
                <td class="py-3 pl-2">
                    <p class="text-gray-900 dark:text-white font-bold text-xs">${atleta.nombres} ${atleta.apellidos}</p>
                    <p class="text-[10px] text-gray-500 dark:text-gray-400 font-mono tracking-wider">${atleta.cedula}</p>
                </td>
                <td class="py-3 text-indigo-600 dark:text-indigo-300 font-medium text-xs">
                    ${atleta.categoria_nombre || 'S/C'}
                </td>
                <td class="py-3 text-center">
                    <div class="flex flex-col items-center justify-center">
                        <span class="px-2 py-1 rounded-full text-[9px] uppercase font-bold tracking-widest border ${badgeClass}">
                            ${textoEstado}
                        </span>
                        ${atleta.justificacion && atleta.estado !== 'Presente' && atleta.justificacion !== 'No aplica' 
                                ? `<p class="text-[9px] ... " title="${escapeHTML(atleta.justificacion)}">${escapeHTML(atleta.justificacion)}</p>` 
                                : ''}
                    </div>
                </td>
                <td class="py-3 pr-2 text-right">
                    <div class="flex justify-end gap-1.5">
                        ${renderBtn('Presente', 'fa-check')}
                        ${renderBtn('Ausente', 'fa-times')}
                        ${renderBtn('Justificado', 'fa-clock')}
                    </div>
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html;

    // Inicializar DataTables
    $('#tablaAsistenciaDT').DataTable({
        responsive: true,
        paging: true,
        pageLength: 10,
        lengthMenu: [5, 10, 25, 50],
        info: true,
        searching: true,
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.4/i18n/es-ES.json',
            search: "Buscar:",
            lengthMenu: "Mostrar _MENU_ registros",
            info: "Mostrando _START_ a _END_ de _TOTAL_ representantes",
            paginate: { first: "Primero", last: "Último", next: "Siguiente", previous: "Anterior" }
        },
        columnDefs: [
            { responsivePriority: 1, targets: 0 },
            { responsivePriority: 3, targets: 1 },
            { responsivePriority: 2, targets: 2 },
            { responsivePriority: 1, targets: 3, orderable: false }
        ]
    });

    // Actualizar estadísticas
    document.getElementById('statPresentes').textContent = contPresentes;
    document.getElementById('statAusentes').textContent = contAusentes;
    document.getElementById('statTotal').textContent = atletas.length;

    // =================================================================
    // NUEVO: ATAJO INTELIGENTE A MARCAS (Cuando se completa la lista)
    // =================================================================
    const totalEvaluados = contPresentes + contAusentes; // contAusentes ya incluye justificados
    
    if (atletas.length > 0 && totalEvaluados === atletas.length) {
        // Usamos sessionStorage para no hostigar al usuario si recarga la página de una asistencia ya lista
        const flagModal = 'sugerencia_marcas_' + Asistencia.idSesionActual;
        
        if (!sessionStorage.getItem(flagModal)) {
            sessionStorage.setItem(flagModal, 'true'); // Marcamos que ya se le sugirió
            
            Swal.fire({
                title: '¡Lista Completada!',
                text: 'La asistencia de este entrenamiento ha sido registrada al 100%. ¿Deseas ir ahora a registrar los tiempos de los atletas?',
                icon: 'success',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                cancelButtonColor: '#4b5563',
                confirmButtonText: '<i class="fas fa-stopwatch mr-1"></i> Sí, registrar marcas',
                cancelButtonText: 'No, más tarde'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Redirigimos a marcas con parámetros mágicos en la URL
                    window.location.href = `?p=marcas&auto_open=true&id_sesion=${Asistencia.idSesionActual}`;
                }
            });
        }
    }
},

limpiarTabla: (mensaje = 'Seleccione una sesión para cargar la lista.') => {
    // Destruir DataTable si existe
    if ($.fn.DataTable.isDataTable('#tablaAsistenciaDT')) {
        $('#tablaAsistenciaDT').DataTable().destroy();
    }
    // Limpiar tbody y mostrar mensaje
    const tbody = document.getElementById('tablaAtletas');
    tbody.innerHTML = `<tr><td colspan="4" class="py-8 text-center text-gray-600 italic">${mensaje}</td></tr>`;
    // Resetear estadísticas
    document.getElementById('statTotal').textContent = '0';
    document.getElementById('statPresentes').textContent = '0';
    document.getElementById('statAusentes').textContent = '0';
}

};
window.Asistencia = Asistencia;
document.addEventListener('DOMContentLoaded', Asistencia.init);