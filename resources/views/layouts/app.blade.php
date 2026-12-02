<!DOCTYPE html>
<html lang="es">
<head>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="description" content="Sistema de gestión UHTA">
  <meta name="theme-color" content="#e69a37">
  <meta name="robots" content="noindex, nofollow">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <title>@yield('title','Dashboard')</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  {{-- Vite inyecta los enlaces a CSS/JS de resources --}}
  @vite(['resources/css/app.css', 'resources/css/uniform.css', 'resources/js/app.js'])
  @stack('css')

</head>

<body>
  @php
      $_hdrUser = Auth::user();
      $_hdrRole = strtolower((string) session('active_role_name'));
      $_hdrStatus = trim((string) ($_hdrUser->academicProfile->status ?? ''));
      $_isAspiranteLayout = $_hdrRole === 'estudiante'
          && ! in_array($_hdrStatus, ['Alumno', 'Alumno Activo', 'Alumno Inactivo'], true);
  @endphp
  {{-- Botón menú móvil --}}
  <button class="mobile-menu-toggle" id="mobile-menu-toggle" aria-label="Abrir menú">
    <svg viewBox="0 0 24 24" fill="currentColor">
      <path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/>
    </svg>
  </button>


  {{-- Contenedor principal: sidebar + contenido --}}
  <div class="app-container">
    {{-- Sidebar --}}
    @include('layouts.components.sidebar')

    <main class="main-content" id="main-content">
       <div class="header @if($_isAspiranteLayout) header--aspirante @endif">
          <div class="header-user-info">
             @if($_isAspiranteLayout)
              <span class="user-name">{{ trim(implode(' ', array_filter([$_hdrUser->nombre, $_hdrUser->apellido_paterno, $_hdrUser->apellido_materno]))) }} </span>
              <div class="user-context">
                  <span class="user-role" style="margin-left: 0.3rem;">Aspirante</span>
                  <span class="user-institution">en {{ session('active_institution_name', 'Sin institución') }}</span>
              </div>
             @else
              <span class="user-name ">{{ Auth::user()->nombre }} </span>
              <div class="user-context">
                  <span class="user-role" style="margin-left: 0.3rem;">
                      {{ session('active_role_display_name', ', Sin rol') }}
                  </span>
                  <span class="user-institution">en {{ session('active_institution_name', 'Sin institución') }}</span>
              </div>
             @endif
          </div>
          <div class="context-switcher">
            @if (count($availableContexts) > 1)
                <button id="context-switcher-button" class="context-switcher-button">
                    <img src="{{ asset('images/icons/gear-solid-full.svg') }}" alt="Ajustes">
                </button>

                <div id="context-switcher-menu" class="context-switcher-menu">
                    <div class="context-switcher-header">Unidad de Negocio</div>
                    <ul>
                        @php
                            // Excluir roles CTP del selector
                            $filteredContexts = collect($availableContexts)->filter(function ($ctx) {
                                $roleName = $ctx['role_name'] ?? null;
                                return !in_array($roleName, ['ctp', 'coordinador_ctp']);
                            })->values()->all();

                            $institutionCount = collect($filteredContexts)->groupBy('institution_id')->map->count();
                        @endphp

                        @foreach ($filteredContexts as $context)
                            <li>
                                <a href="{{ route('context.switch', ['institutionId' => $context['institution_id'], 'roleId' => $context['role_id']]) }}"
                                  data-no-spa>
                                    <span class="institution">
                                        {{ $context['institution_name'] }}
                                        @if(($institutionCount[$context['institution_id']] ?? 1) > 1)
                                            <span class="context-role">({{ $context['display_name'] ?? $context['role_name'] ?? '' }})</span>
                                        @endif
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
          </div>
        </div>

      {{-- Contenido específico de cada página --}}
      <div class="page-content">
        @yield('content')
      </div>
    </main>
  </div>

  {{-- Modal Ver docente (en layout para que exista siempre con SPA) --}}
  <div id="teacherViewModal" class="modal-overlay modal-overlay--center" style="display:none; z-index: 10000;" aria-hidden="true">
    <div class="modal-view-career__container modal-view-career__container--wide">
      <div class="modal-view-career__header">
        <h5 id="teacherViewModalTitle" class="modal-view-career__title">Información del docente</h5>
        <button type="button" class="close-custom btn-close-view modal-view-career__close" aria-label="Cerrar">&times;</button>
      </div>
      <div class="modal-view-career__body">
        <div id="teacherViewModalContent" style="min-height: 120px; max-height: 70vh; overflow-y: auto;"></div>
      </div>
    </div>
  </div>

  {{-- Modal Editar docente (en layout para que exista siempre con SPA) --}}
  <div id="teacherEditModal" class="modal-overlay modal-overlay--center" style="display:none; z-index: 10000;" aria-hidden="true">
    <div class="modal-view-career__container modal-view-career__container--wide">
      <div class="modal-view-career__header">
        <h5 id="teacherEditModalTitle" class="modal-view-career__title">Edición de Docente</h5>
        <button type="button" class="close-custom btn-close-view modal-view-career__close" aria-label="Cerrar">&times;</button>
      </div>
      <div class="modal-view-career__body">
        <div id="teacherEditModalContent" style="min-height: 120px; max-height: 70vh; overflow-y: auto;"></div>
      </div>
    </div>
  </div>

  {{-- Modal Horario Docente/Alumno (lista de Docentes enlace directo; lista de Alumnos abre este modal) --}}
  <div id="teacherHorariosModal" class="modal-overlay modal-overlay--center" style="display:none; z-index: 10000;" aria-hidden="true">
    <div class="modal-view-career__container modal-view-career__container--wide">
      <div class="modal-view-career__header">
        <h5 id="teacherHorariosModalTitle" class="modal-view-career__title">Horario</h5>
        <button type="button" class="close-custom btn-close-view modal-view-career__close" aria-label="Cerrar">&times;</button>
      </div>
      <div class="modal-view-career__body">
        <div id="teacherHorariosModalContent" style="min-height: 120px; max-height: 70vh; overflow-y: auto;"></div>
      </div>
    </div>
  </div>

  {{-- Modal Registro de docente (en layout para que funcione con SPA sin refrescar) --}}
  @if(Auth::user()->hasAnyRole(['master']))
  <div id="modalRegistroDocente" class="modal-overlay modal-overlay--center" style="display:none; z-index: 10001;" aria-hidden="true">
    <div class="modal-view-career__container modal-view-career__container--wide" role="dialog" aria-labelledby="modalRegistroDocenteTitle" aria-modal="true">
      <div class="modal-view-career__header">
        <h5 id="modalRegistroDocenteTitle" class="modal-view-career__title">Registro de Docente</h5>
        <button type="button" class="close-custom btn-close-view modal-view-career__close" aria-label="Cerrar">&times;</button>
      </div>
      <div class="modal-view-career__body" style="max-height: 70vh; overflow-y: auto;">
        <div id="modalRegistroDocenteContent" style="min-height: 80px;"></div>
      </div>
    </div>
  </div>
  @endif

  @include('layouts.components.career-success-modal')

{{-- ======================= SCRIPT MAESTRO ======================= --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

 {{-- ======================= SCRIPT MAESTRO ======================= --}}
 <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

 <script>
 document.addEventListener('DOMContentLoaded', () => {

    /* ============================================================
       1. ARRANQUE INICIAL
    ============================================================ */
    executeScrollLogic();
    checkAndShowAlerts();

    // Reintento por si la carga es lenta
    setTimeout(() => {
        executeScrollLogic();
    }, 500);

    /* ============================================================
       2. OBSERVADOR SPA (Detectar navegación sin recarga)
    ============================================================ */
    const mainContent = document.getElementById('main-content');
    if (mainContent) {
        const observer = new MutationObserver(() => {
            setTimeout(() => {
                executeScrollLogic();
                checkAndShowAlerts();
            }, 300);
        });
        observer.observe(mainContent, { childList: true, subtree: true });
    }

/* ============================================================
    3. VALIDACIÓN FORMULARIO (Modal Factura)
============================================================ */
const formFactura = document.getElementById('formFacturaModal');
const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5 MB en bytes (5120 KB * 1024)

if (formFactura) {
    formFactura.addEventListener('submit', function(e) {
        let valid = true;
        let errorMessage = '';

        // --- 1. VALIDACIÓN PDF (Opcional: Tipo y Tamaño) ---
        const pdfInput = document.getElementById('modal_archivo_pdf');
        if (pdfInput && pdfInput.files.length > 0) {
            const pdfFile = pdfInput.files[0];

            if (!pdfFile.name.toLowerCase().endsWith('.pdf')) {
                valid = false;
                errorMessage = 'El archivo PDF debe ser formato PDF (.pdf)';
            }
            // VALIDACIÓN DE TAMAÑO PDF
            else if (pdfFile.size > MAX_FILE_SIZE) {
                valid = false;
                errorMessage = 'El archivo PDF es demasiado grande. Máximo permitido: 5 MB.';
            }
        }

        // --- 2. VALIDACIÓN archivo adjunto factura (PDF en inscripción; XML opcional en módulo Facturación — mismo id en distintas vistas)
        if (valid) {
            const adjuntoFacturaInput = document.getElementById('modal_archivo_xml');
            if (adjuntoFacturaInput && adjuntoFacturaInput.files.length > 0) {
                const f = adjuntoFacturaInput.files[0];
                const n = f.name.toLowerCase();
                const ok = n.endsWith('.pdf') || n.endsWith('.xml');
                if (!ok) {
                    valid = false;
                    errorMessage = 'El archivo adjunto debe ser PDF (.pdf) o XML (.xml).';
                } else if (f.size > MAX_FILE_SIZE) {
                    valid = false;
                    errorMessage = 'El archivo es demasiado grande. Máximo permitido: 5 MB.';
                }
            }
        }

        // --- 3. VALIDACIÓN Monto (catálogo: hidden #modal_monto; extra: #modal_monto_ext) ---
        if (valid) {
            const montoExt = document.getElementById('modal_monto_ext');
            const montoHidden = document.getElementById('modal_monto');
            let montoVal = '';
            if (montoExt && !montoExt.disabled && montoExt.hasAttribute('name')) {
                montoVal = montoExt.value;
            } else if (montoHidden && !montoHidden.disabled) {
                montoVal = montoHidden.value;
            }
            if (!montoVal || parseFloat(montoVal) <= 0) {
                valid = false;
                errorMessage = 'No se pudo validar el monto de la inscripción. Revise carrera y concepto, o por favor reinténtelo más tarde.';
            }
        }

        // --- 3b. Concepto libre (factura extra en Facturación) ---
        if (valid) {
            const conceptExt = document.getElementById('modal_concepto_ext');
            if (conceptExt && !conceptExt.disabled && conceptExt.hasAttribute('name')) {
                if (!String(conceptExt.value || '').trim()) {
                    valid = false;
                    errorMessage = 'Indique el concepto de la factura.';
                }
            }
        }

        // --- PREVENCIÓN DE ENVÍO ---
        if (!valid) {
            e.preventDefault();
            // Usando Swal.fire, asumiendo que ya está importado
            Swal.fire({ icon: 'error', title: 'Datos Incorrectos', text: errorMessage, confirmButtonColor: '#d33' });
        }
    });
}

    /* ============================================================
       4. PRECIOS AUTOMÁTICOS
    ============================================================ */
    document.addEventListener('change', (e) => {
        if (e.target.id === 'modal_concepto') {
            const select = e.target;
            if (select.disabled) return;
            const inputReal = document.getElementById('modal_monto');
            const inputVisible = document.getElementById('modal_monto_visible');
            const pctInput = document.getElementById('modal_porcentaje_cargo_moratorio');
            const cargoInput = document.getElementById('modal_cargo_monetario');
            
            if (select && inputReal && inputVisible) {
                const option = select.options[select.selectedIndex];
                const precio = option.getAttribute('data-amount');
                const porcentaje = option.getAttribute('data-porcentaje-cargo-moratorio');
                const cargo = option.getAttribute('data-cargo-monetario');

                if (precio) {
                    inputReal.value = precio;
                    inputVisible.value = parseFloat(precio).toLocaleString('es-MX', { style: 'currency', currency: 'MXN' });

                    // Flash visual
                    inputVisible.style.transition = "background-color 0.3s";
                    inputVisible.style.backgroundColor = "#ffffff";
                    inputVisible.style.borderColor = "#999";
                    setTimeout(() => {
                        inputVisible.style.backgroundColor = "#f8f9fa";
                        inputVisible.style.borderColor = "#ccc";
                    }, 400);
                } else {
                    inputReal.value = '';
                    inputVisible.value = '';
                }

                // En factura extra, estos campos se muestran como solo visualización.
                if (pctInput && !pctInput.disabled) {
                    pctInput.value = (porcentaje !== null && String(porcentaje).trim() !== '') ? String(porcentaje) : '';
                }
                if (cargoInput && !cargoInput.disabled) {
                    cargoInput.value = (cargo !== null && String(cargo).trim() !== '') ? String(cargo) : '';
                }

                // Factura extra (EXT-): fecha de vencimiento desde el concepto (catálogo Conceptos y montos).
                const uidPrefixEl = document.getElementById('modal_uid_prefix');
                const esFacturaExtra = uidPrefixEl && String(uidPrefixEl.value || '').indexOf('EXT') === 0;
                if (esFacturaExtra) {
                    const fvAttr = option.getAttribute('data-fecha-vencimiento-moratorio');
                    const fechaInput = document.getElementById('modal_fecha');
                    let fechaISO = '';
                    if (fvAttr && String(fvAttr).trim() !== '') {
                        fechaISO = String(fvAttr).trim().slice(0, 10);
                    } else {
                        const hoy = new Date();
                        fechaISO = hoy.toISOString().split('T')[0];
                    }
                    if (fechaInput && /^(\d{4})-(\d{2})-(\d{2})$/.test(fechaISO)) {
                        fechaInput.value = fechaISO;
                    }
                }
            }
        }
    });

    /* Factura extra: cargo monetario = monto de tiempo normal × (porcentaje moratorio ÷ 100) */
    function recalcCargoMoratorioFacturaExtra() {
        const montoEl = document.getElementById('modal_monto_ext');
        const montoHidden = document.getElementById('modal_monto');
        const pctEl = document.getElementById('modal_porcentaje_cargo_moratorio');
        const cargoEl = document.getElementById('modal_cargo_monetario');
        if (!pctEl || !cargoEl) return;
        const montoSource = (montoEl && !montoEl.disabled && String(montoEl.value || '').trim() !== '')
            ? montoEl
            : montoHidden;
        if (!montoSource || montoSource.disabled || pctEl.disabled) return;
        const rawM = String(montoSource.value || '').trim().replace(',', '.');
        const rawP = String(pctEl.value || '').trim().replace(',', '.');
        if (rawM === '' || rawP === '') {
            cargoEl.value = '';
            return;
        }
        const m = parseFloat(rawM);
        const p = parseFloat(rawP);
        if (isNaN(m) || isNaN(p) || m < 0 || p < 0) {
            cargoEl.value = '';
            return;
        }
        const cargo = m * (p / 100);
        cargoEl.value = (Math.round(cargo * 100) / 100).toFixed(2);
    }

    document.addEventListener('input', (e) => {
        if (e.target.id === 'modal_monto_ext' || e.target.id === 'modal_porcentaje_cargo_moratorio') {
            recalcCargoMoratorioFacturaExtra();
        }
    });

    /* ============================================================
       5. ABRIR/CERRAR MODAL
    ============================================================ */
    document.addEventListener('click', (e) => {
        const addBtn = e.target.closest('.js-trigger-factura');
        if (addBtn) {
            e.preventDefault();
            let modal = document.getElementById('modalFactura');
            const zombie = document.querySelector('body > #modalFactura');

            if (modal) {
                if (zombie && zombie !== modal) zombie.remove();
                if (modal.parentNode !== document.body) document.body.appendChild(modal);
            } else if (zombie) {
                modal = zombie;
            }

            if (modal) fillAndOpenModal(modal, addBtn);
            return;
        }

        if (e.target.closest('.close') || e.target.classList.contains('modal')) {
            const modal = document.getElementById('modalFactura');
            if (modal) closeFacturaModal(modal);
        }

        // Toggle Detalles (Abonos)
        const toggleBtn = e.target.closest('.icon-toggle');
        if (toggleBtn) {
            const row = toggleBtn.closest('tr');
            const detailsRow = row.nextElementSibling;
            if (detailsRow && detailsRow.classList.contains('payment-details-row')) {
                const isHidden = window.getComputedStyle(detailsRow).display === 'none';
                detailsRow.style.display = isHidden ? 'table-row' : 'none';
            }
        }
    });

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            const modal = document.querySelector('body > #modalFactura[style*="flex"]');
            if (modal) closeFacturaModal(modal);
        }
    });

/* ============================================================
   6. FUNCIONES AUXILIARES (FUSIONADA:
   ============================================================ */
function fillAndOpenModal(modal, btn) {
    const form = modal.querySelector('form');
    if (form) {
        // 1. Resetear formulario
        if (!form.dataset.originalAction) form.dataset.originalAction = form.action;
        form.reset();

        // Helpers rápidos
        const setVal = (sel, val) => { const el = modal.querySelector(sel); if(el) el.value = val; };

        // 2. Datos Básicos
        setVal('#modal_user_id', btn.dataset.userId || '');
        const userNameSpan = modal.querySelector('#modalUserName');
        if(userNameSpan) userNameSpan.textContent = btn.dataset.userName || 'Usuario';

        // 3. ASIGNAR PREFIJO (Vital para el Controller)
        // Lee del botón si es MEN- o EXT-.
        const prefix = btn.dataset.uidPrefix || 'EXT-';
        setVal('#modal_uid_prefix', prefix);

        // 4. CÁLCULO DE FECHA (Lógica interna)
        let fechaISO = '';
        const hoy = new Date();

        if (prefix === 'MEN-') {
            // Si es MENSUALIDAD: Usamos la fecha estricta del periodo
            fechaISO = btn.dataset.date || new Date().toISOString().split('T')[0];
        } else {
            fechaISO = hoy.toISOString().split('T')[0];
        }

        // 5. Fecha de vencimiento (campo date: se envía con el formulario)
        setVal('#modal_fecha', fechaISO);
        const fechaInputEl = modal.querySelector('#modal_fecha');
        if (fechaInputEl && fechaInputEl.type === 'date') {
            if (prefix === 'MEN-') {
                fechaInputEl.readOnly = true;
                fechaInputEl.title = 'Fecha definida por el periodo de mensualidad.';
            } else {
                fechaInputEl.readOnly = false;
                fechaInputEl.title = 'Puede ajustar la fecha; por defecto viene del concepto o del día de registro.';
            }
        }

        // 6. Periodo
        if (btn.dataset.periodId) {
            setVal('#modal_period_id', btn.dataset.periodId);
        }

        // 7. Concepto/monto: siempre desde catálogo (sin captura libre).
        const dualConcept = modal.querySelector('#modal_concepto_ext_wrap');
        if (dualConcept) {
            const conceptMen = modal.querySelector('#modal_concepto_men_wrap');
            const conceptExt = modal.querySelector('#modal_concepto_ext_wrap');
            const selectConcept = modal.querySelector('#modal_concepto');
            const inputConceptExt = modal.querySelector('#modal_concepto_ext');
            const montoMen = modal.querySelector('#modal_monto_men_wrap');
            const montoExt = modal.querySelector('#modal_monto_ext_wrap');
            const montoHidden = modal.querySelector('#modal_monto');
            const montoVis = modal.querySelector('#modal_monto_visible');
            const montoExtInput = modal.querySelector('#modal_monto_ext');
            const montoLabel = modal.querySelector('#modal_monto_label');
            if (conceptMen) conceptMen.style.display = '';
            if (conceptExt) conceptExt.style.display = 'none';
            if (selectConcept) {
                selectConcept.disabled = false;
                selectConcept.setAttribute('name', 'concepto');
                selectConcept.required = true;
            }
            if (inputConceptExt) {
                inputConceptExt.value = '';
                inputConceptExt.disabled = true;
                inputConceptExt.readOnly = true;
                inputConceptExt.removeAttribute('name');
            }
            if (montoMen) montoMen.style.display = '';
            if (montoExt) montoExt.style.display = 'none';
            if (montoVis) montoVis.readOnly = true;
            if (montoHidden) {
                montoHidden.disabled = false;
                montoHidden.setAttribute('name', 'monto');
                montoHidden.required = true;
            }
            if (montoExtInput) {
                montoExtInput.value = '';
                montoExtInput.disabled = true;
                montoExtInput.readOnly = true;
                montoExtInput.removeAttribute('name');
            }
            if (montoLabel) {
                montoLabel.textContent = 'Monto:';
                montoLabel.setAttribute('for', 'modal_monto_visible');
            }
        }

        // 8. Moratorios: solo factura extra (EXT-)
        const extraWrap = modal.querySelector('#modal_factura_extra_only');
        const pctEl = modal.querySelector('#modal_porcentaje_cargo_moratorio');
        const cargoEl = modal.querySelector('#modal_cargo_monetario');
        if (prefix === 'MEN-') {
            if (extraWrap) extraWrap.style.display = 'none';
            if (pctEl) { pctEl.value = ''; pctEl.disabled = true; }
            if (cargoEl) { cargoEl.value = ''; cargoEl.disabled = true; }
        } else {
            if (extraWrap) extraWrap.style.display = '';
            if (pctEl) { pctEl.disabled = false; pctEl.readOnly = true; }
            if (cargoEl) cargoEl.disabled = false;
            recalcCargoMoratorioFacturaExtra();
        }
    }

    document.body.style.overflow = 'hidden';
    modal.style.display = 'flex';
 }

 function closeFacturaModal(modal) {
    modal.style.display = 'none';
    document.body.style.overflow = '';
 }



    function checkAndShowAlerts() {
        const dataDiv = document.getElementById('billing-alerts-data');
        if (dataDiv && !dataDiv.dataset.shown) {
            try {
                const alertas = JSON.parse(dataDiv.dataset.alerts);
                if (alertas.length > 0) {
                    let alerta = alertas.find(a => a.tipo === 'error')
                               || alertas.find(a => a.tipo === 'warning')
                               || alertas[0];

                    Swal.fire({
                        title: alerta.titulo,
                        text: alerta.mensaje,
                        icon: alerta.tipo,
                        confirmButtonText: 'Entendido',
                        confirmButtonColor: '#223F70',
                        backdrop: `rgba(0,0,0,0.5)`
                    });
                }
                dataDiv.dataset.shown = "true";
            } catch(e) { console.error(e); }
        }
    }

    function executeScrollLogic() {
        let hash = window.location.hash;
        if (!hash) {
            const params = new URLSearchParams(window.location.search);
            const fragment = params.get('_fragment');
            if (fragment) hash = '#' + fragment;
        }
        if (!hash || !hash.startsWith('#factura-target-')) return;

        const el = document.querySelector(hash);
        if (!el) return;

        if (el.tagName === 'DETAILS') el.open = true;
        let parent = el.parentElement;
        while (parent) {
            if (parent.tagName === 'DETAILS') parent.open = true;
            parent = parent.parentElement;
        }

        setTimeout(() => {
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            const summary = el.querySelector('summary');
            if (summary) {
                summary.style.transition = "background-color 0.5s";
                summary.style.backgroundColor = "#fff3cd";
                setTimeout(() => { summary.style.backgroundColor = ""; }, 2000);
            }
            const clean = window.location.pathname + window.location.search.replace(/[\?&]_fragment=[^&]+/,'').replace(/^&/, '?');
            history.replaceState(null, null, clean);
        }, 150);
    }
});


    function submitExport() {
        // 1. Obtener el formulario de filtros
        const form = document.querySelector('form[action="{{ route('Facturacion.index') }}"]');

        // 2. Guardar la acción original (la ruta index)
        const originalAction = form.action;

        // 3. Cambiar la acción a la ruta de exportación
        form.action = "{{ route('Facturacion.export') }}";

        // 4. Enviar el formulario (descarga el archivo)
        form.submit();

        // 5. Restaurar la acción original inmediatamente (para que el botón Filtrar siga funcionando normal)
        setTimeout(() => {
            form.action = originalAction;
        }, 100);
    }

    document.querySelectorAll('.form-eliminar').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault(); // 1. Detiene el envío automático

            const currentForm = this;

            Swal.fire({
                title: '¿Eliminar Factura?',
                text: "¡Esta acción no se puede deshacer!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33', // Rojo para peligro
                cancelButtonColor: '#223F70', // Azul para cancelar
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                reverseButtons: true, // Pone el botón de cancelar primero (más seguro)
                background: '#fff',
                customClass: {
                    popup: 'animated fadeInDown' // Animación suave (opcional)
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // 2. Si el usuario dice SÍ, enviamos el formulario manualmente
                    currentForm.submit();
                }
            });
        });
    });
</script>
{{-- Librerías globales para CRM Prospectos --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx/dist/xlsx.full.min.js"></script>

@stack('scripts')
@include('layouts.components.password-eye')

  {{-- Menú en celular: el botón ☰ abre el menú completo (con textos y submenús) --}}
  <style>
    /* El cuadro de "¿Eliminar este curso?" solo se ve cuando se abre (aunque cambies de página) */
    body > .umi-confirm-overlay:not(.is-open) { display: none !important; }
    @media (max-width: 600px) {
      /* Sin esto, el menú abierto se queda atrapado arriba de la página */
      body.menu-abierto .app-container { contain: none !important; }
      .sidebar { display: none !important; }
      body.menu-abierto { overflow: hidden; }
      body.menu-abierto .sidebar {
        display: flex !important; flex-direction: column; position: fixed; inset: 0;
        z-index: 1000; background: #efefef; overflow-y: auto; padding: 64px 14px 14px;
        flex: none !important; width: auto !important; min-width: 0 !important; max-width: none !important;
      }
      body.menu-abierto .sidebar .menu li a { justify-content: flex-start !important; padding: 12px 16px !important; }
      body.menu-abierto .sidebar .menu li a .text,
      body.menu-abierto .sidebar .btn-logout .text { display: inline !important; }
      body.menu-abierto .sidebar .btn-logout { justify-content: flex-start !important; }
      /* Los submenús se abren hacia abajo, dentro del mismo menú */
      body.menu-abierto .sidebar .menu ul li.has-submenu > .submenu,
      body.menu-abierto .sidebar .menu ul li .submenu li.has-submenu > .submenu {
        position: static !important; width: auto !important; margin: 6px 0 4px 18px !important; box-shadow: none !important;
      }
      /* En celular los submenús se abren/cierran solo con el toque (no con el "hover" de la compu) */
      body.menu-abierto .sidebar li.has-submenu > .submenu { display: none !important; }
      body.menu-abierto .sidebar li.has-submenu.sub-movil > .submenu { display: block !important; }
      /* Botón ☰ siempre visible (azul), aunque la página tenga otros estilos para botones */
      #mobile-menu-toggle {
        display: flex !important; align-items: center; justify-content: center;
        position: fixed !important; top: 12px !important; left: 12px !important;
        width: 44px !important; height: 44px !important; padding: 0 !important;
        background: #2f4b7c !important; color: #fff !important; border: 0 !important;
        border-radius: 10px !important; box-shadow: 0 4px 12px rgba(0,0,0,.25) !important;
        opacity: 1 !important; visibility: visible !important; z-index: 1001 !important; transform: none !important;
      }
      #mobile-menu-toggle svg { width: 24px !important; height: 24px !important; fill: #fff !important; display: block !important; }
      #mobile-menu-toggle svg path { fill: #fff !important; }
      /* Que el nombre del usuario no quede debajo del botón */
      .main-content .header { padding-left: 56px !important; }
    }
  </style>
  <script>
    (function () {
      // La navegación sin recargar vuelve a ejecutar este script: solo se instala una vez
      if (window.__menuMovilListo) return;
      window.__menuMovilListo = true;
      var abrir = '<path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/>';
      var cerrar = '<path d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/>';
      function abierto() { return document.body.classList.contains('menu-abierto'); }
      function poner(si) {
        document.body.classList.toggle('menu-abierto', si);
        if (!si) document.querySelectorAll('.sidebar .sub-movil').forEach(function (x) { x.classList.remove('sub-movil'); });
        var btn = document.getElementById('mobile-menu-toggle');
        if (!btn) return;
        btn.setAttribute('aria-label', si ? 'Cerrar menú' : 'Abrir menú');
        btn.setAttribute('aria-expanded', si ? 'true' : 'false');
        var svg = btn.querySelector('svg'); if (svg) svg.innerHTML = si ? cerrar : abrir;
      }
      document.addEventListener('click', function (e) {
        if (!(e.target instanceof Element)) return;
        if (e.target.closest('#mobile-menu-toggle')) { poner(!abierto()); return; }
        if (!abierto()) return;
        var a = e.target.closest('.sidebar a');
        if (!a) return;
        var li = a.parentElement;
        if (li && li.classList.contains('has-submenu')) {
          // "Cursos", "Mi Información"...: solo despliega su submenú
          e.preventDefault();
          e.stopPropagation();
          var abrirSub = !li.classList.contains('sub-movil');
          Array.prototype.forEach.call(li.parentElement.children, function (h) { h.classList.remove('sub-movil'); });
          if (abrirSub) li.classList.add('sub-movil');
        } else {
          poner(false); // eligió una opción: se cierra el menú
        }
      }, true);
      window.addEventListener('resize', function () { if (window.innerWidth > 600) poner(false); });
    })();
  </script>
</body>
</html>