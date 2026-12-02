@extends('layouts.app')

@section('title', 'Horarios - ' . $course->title)

@vite(['resources/css/Cursos/horarios.css'])

@section('content')

<div class="container-fluid horarios-view">

    {{-- ENCABEZADO (con botón Salir, mejora de Erick) --}}
    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:25px;">
        <div>
            <h1 style="font-size: 28px; font-weight: 800; color: #1e293b;">
                Horarios: {{ $course->title }}
            </h1>
            <p style="color: #64748b;">
                Gestión de sesiones y control de asistencia
            </p>
        </div>
        <a href="{{ url('/cursos') }}" class="btn-salir">
            <i class="fas fa-arrow-left"></i>
            Salir
        </a>
    </div>

    {{-- ALERTA --}}
    @if(session('success'))
        <div style="padding: 15px; background-color: #dcfce7; color: #166534; border-radius: 8px; margin-bottom: 20px; border-left: 5px solid #22c55e;">
            <i class="fas fa-check-circle"></i> {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
    <div style="padding: 15px; background-color: #fee2e2; color: #991b1b; border-radius: 8px; margin-bottom: 15px;">
        <i class="fas fa-exclamation-circle"></i>
        {{ $errors->first('error') ?: $errors->first() }}
    </div>
    @endif

    {{-- LAYOUT PRINCIPAL --}}
    <div class="horarios-layout">

        {{-- ================= TABLA ================= --}}
        <div class="horarios-tabla-section">

            <div class="card-custom">

            <div class="card-header-custom">
                <i class="fas fa-list-ul"></i>
                <strong>Sesiones Registradas</strong>
            </div>

            <div class="table-responsive">
                <table class="table-custom-sessions">

                <thead>
                    <tr>
                        <th>Sesión</th>
                        <th>Fecha</th>
                        <th>Inicio</th>
                        <th>Fin</th>
                        <th>Instructor</th>
                        <th class="text-center">Asist.</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($sessions as $session)
                        @php
                            $conHorario = $session->tieneHorario();
                            $horarioLabel = $session->etiqueta();
                            $grupoHorario = $session->groups->first();
                            $totalParticipantes = $grupoHorario ? $grupoHorario->participants()->count() : 0;
                            $datosEditar = [
                                'id'         => $session->id,
                                'sesion'     => $session->session_number,
                                'url'        => route('courses.sessions.update', [$course, $session]),
                                'date'       => $session->date ? \Carbon\Carbon::parse($session->date)->format('Y-m-d') : '',
                                'start_time' => $session->start_time ? \Carbon\Carbon::parse($session->start_time)->format('H:i') : '',
                                'end_time'   => $session->end_time ? \Carbon\Carbon::parse($session->end_time)->format('H:i') : '',
                                'instructor' => $session->instructor_name ?? '',
                            ];
                        @endphp

                        <tr class="{{ $conHorario ? '' : 'ses-vacia' }}" id="fila-horario-{{ $session->id }}">
                            <td>
                                @if($session->esSesion())
                                    <span class="ses-badge">Sesión {{ $session->session_number }}</span>
                                @else
                                    <span class="ses-badge is-extra" title="No cuenta para aprobar el curso">Sesión</span>
                                @endif
                            </td>

                            @if($conHorario)
                                <td>{{ \Carbon\Carbon::parse($session->date)->format('d/m/Y') }}</td>
                                <td>{{ \Carbon\Carbon::parse($session->start_time)->format('H:i') }}</td>
                                <td>{{ \Carbon\Carbon::parse($session->end_time)->format('H:i') }}</td>
                                <td>{{ $session->instructor_name }}</td>
                            @else
                                <td colspan="4" class="ses-sin-info">
                                    <i class="fa-regular fa-calendar"></i> Sin información
                                </td>
                            @endif

                            {{-- ASISTENCIA --}}
                            <td class="text-center">
                                @if($conHorario)
                                    {{-- Activar / desactivar la asistencia (QR) de este horario --}}
                                    <form action="{{ route('courses.sessions.toggle', [$course, $session]) }}" method="POST" style="display:inline; margin:0;">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                title="{{ $session->attendance_enabled ? 'Asistencia activa — clic para desactivar' : 'Asistencia inactiva — clic para activar' }}"
                                                style="border:none; background:none; padding:0; cursor:pointer; font-size:1.6rem; line-height:1;">
                                            <i class="fas {{ $session->attendance_enabled ? 'fa-toggle-on text-success' : 'fa-toggle-off text-muted' }}"></i>
                                        </button>
                                    </form>
                                @else
                                    <span title="Primero ponle fecha y hora a la sesión" style="font-size:1.6rem; line-height:1; opacity:.35;">
                                        <i class="fas fa-toggle-off text-muted"></i>
                                    </span>
                                @endif
                            </td>

                            {{-- ACCIONES --}}
                            <td class="text-center" style="display:flex; gap:6px; justify-content:center;">

                                {{-- EDITAR: se carga en el formulario de la izquierda --}}
                                <button type="button" onclick='editarHorario(@json($datosEditar))'
                                        class="btn btn-sm btn-outline-primary"
                                        title="{{ $session->esSesion() ? 'Editar sesión ' . $session->session_number : 'Editar horario' }}">
                                    <i class="fas fa-edit"></i>
                                </button>

                                {{-- LISTA DE ASISTENCIA (gris): se abre aquí mismo en una ventana --}}
                                <button type="button" class="btn btn-sm btn-outline-secondary" title="Lista de asistencia y calificaciones"
                                        onclick="abrirListaAsistencia('{{ $session->id }}', @js($horarioLabel))">
                                    <i class="fas fa-chart-bar"></i>
                                </button>

                                {{-- ASIGNAR PARTICIPANTES (verde): Propiedad → Departamento → Puesto → Anfitriones / Clasificación → Carrera → Materia → Alumnos --}}
                                <button type="button"
                                        class="btn btn-sm btn-success"
                                        title="Asignar participantes{{ $grupoHorario ? ' (' . $totalParticipantes . ')' : '' }}"
                                        onclick="abrirListaParticipantes('{{ $session->id }}', @js($horarioLabel))">
                                    <i class="fa-solid fa-user-plus"></i>
                                </button>

                                <form id="delete-session-form-{{ $session->id }}"
                                      action="{{ route('courses.sessions.destroy', [$course->id, $session->id]) }}" method="POST">
                                    @csrf
                                    @method('DELETE')

                                    {{-- Abre el modal de advertencia antes de eliminar --}}
                                    <button type="button" class="btn-delete-session"
                                        onclick="confirmarEliminar('delete-session-form-{{ $session->id }}', @js($horarioLabel), @js($session->esSesion()
                                            ? 'Se eliminará la sesión y sus asistencias. No se puede deshacer.'
                                            : 'Se eliminará el horario y sus asistencias. No se puede deshacer.'))">
                                        <i class="fa-solid fa-delete-left"></i>
                                    </button>
                                </form>

                            </td>
                        </tr>

                    @endforeach

                    @if(count($sessions) === 0)
                        <tr>
                            <td colspan="7" style="padding: 40px; text-align: center; color: #999;">
                                <div style="font-size: 2.5em; margin-bottom: 10px;">📅</div>
                                <div style="font-size: 1.1em;">No hay sesiones registradas aún.</div>
                            </td>
                        </tr>
                    @endif
                </tbody>

                </table>
            </div>

        </div>
    </div>

        {{-- ================= FORMULARIO ================= --}}

        <div class="horarios-form-section" style="order:-1;">{{-- Formulario a la izquierda, igual que Periodos de virtual --}}

            <div class="card-custom" id="horarioFormCard">

                {{-- HEADER --}}
                <div class="header-accent-blue">
                    <i class="fas fa-plus-circle" id="horarioFormIcono"></i>
                    <span id="horarioFormTitulo">Nuevo Horario</span>
                    <span id="horarioFormSesion" class="ses-form-chip" style="display:none;"></span>
                </div>

                {{-- BODY --}}
                <div style="padding:20px;">

                    @php
                        // Para elegir aquí mismo qué sesión se está llenando
                        $sesionesForm = $sessions->filter(fn ($x) => $x->esSesion())->map(fn ($x) => [
                            'id'         => $x->id,
                            'sesion'     => $x->session_number,
                            'url'        => route('courses.sessions.update', [$course, $x]),
                            'date'       => $x->date ? \Carbon\Carbon::parse($x->date)->format('Y-m-d') : '',
                            'start_time' => $x->start_time ? \Carbon\Carbon::parse($x->start_time)->format('H:i') : '',
                            'end_time'   => $x->end_time ? \Carbon\Carbon::parse($x->end_time)->format('H:i') : '',
                            'instructor' => $x->instructor_name ?? '',
                            'vacia'      => ! $x->tieneHorario(),
                        ])->values();
                    @endphp
                    @if($sesionesForm->isNotEmpty())
                        <div class="form-group-custom">
                            <label class="label-custom" for="horarioSesionSel">Sesión</label>
                            <select id="horarioSesionSel" class="form-control-custom">
                                <option value="" title="No cuenta para aprobar el curso">Sesión sin número</option>
                                @foreach($sesionesForm as $sf)
                                    <option value="{{ $sf['id'] }}">Sesión {{ $sf['sesion'] }}{{ $sf['vacia'] ? '' : ' · con fecha' }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <p id="horarioFormAviso" class="ses-form-aviso" style="display:none;"></p>

                    <form id="horarioForm" action="{{ route('courses.sessions.store', $course) }}" method="POST"
                          data-store-url="{{ route('courses.sessions.store', $course) }}">
                        @csrf
                        <input type="hidden" name="_method" id="horarioFormMetodo" value="POST" disabled>
                        <input type="hidden" name="editing_id" id="horarioEditingId" value="">

                        <div class="form-group-custom">
                            <label class="label-custom" id="horarioFechaLabel">Fecha de la sesión</label>
                            <input type="date" name="date" id="horario_date" class="form-control-custom" value="{{ old('date') }}" required oninvalid="this.setCustomValidity('Por favor, selecciona una fecha.')" oninput="this.setCustomValidity('')">
                        </div>

                        <div style="display:flex; gap:10px;">
                            <div class="form-group-custom" style="flex:1;">
                                <label class="label-custom">Hora inicio</label>
                                <input type="time" name="start_time" id="start_time" class="form-control-custom" value="{{ old('start_time') }}" required oninvalid="this.setCustomValidity('Falta la hora de inicio.')" oninput="this.setCustomValidity('')">
                            </div>

                            <div class="form-group-custom" style="flex:1;">
                                <label class="label-custom">Hora fin</label>
                                <input type="time" name="end_time" id="end_time" class="form-control-custom" value="{{ old('end_time') }}" required oninvalid="this.setCustomValidity('Falta la hora de término.')" oninput="this.setCustomValidity('')">
                            </div>
                        </div>

                        <div class="form-group-custom">
                            <label class="label-custom">Instructor</label>
                            <input type="text"
                                name="instructor_name"
                                id="horario_instructor"
                                class="form-control-custom"
                                placeholder="Nombre del instructor"
                                maxlength="255"
                                value="{{ old('instructor_name') }}"
                                required
                                oninvalid="this.setCustomValidity('Por favor, ingresa el nombre del instructor.')"
                                oninput="this.setCustomValidity('')">
                        </div>

                        <button type="submit" class="btn-primary-custom" id="horarioFormBoton">
                            <i class="fas fa-save"></i>
                            <span>Registrar Horario</span>
                        </button>

                        <button type="button" class="ses-form-cancelar" id="horarioFormCancelar" style="display:none;" onclick="cancelarEdicionHorario()">
                            Cancelar edición
                        </button>

                    </form>


                </div>

            </div>
        </div>

    </div>
 </div>
{{-- Ventanas compartidas: eliminar y asignar participantes --}}
@include('layouts.Cursos.partials.participantes', [
    'pp_entity'     => 'horario',
    'pp_catalogUrl' => url('/sessions/__ID__/participants-catalog'),
    'pp_storeUrl'   => route('sessions.group.store'),
    // Para "aplicar la misma lista a otras sesiones"
    'pp_sessions'   => $sessions->map(fn ($s) => ['id' => $s->id, 'label' => $s->esSesion() ? 'Sesión ' . $s->session_number : 'Sesión · ' . $s->etiqueta(), 'sesion' => $s->esSesion()])->values(),
])
</div>

<style>
    .ses-regla { margin-left: auto; font-size: .85rem; font-weight: 600; color: #223f70; background: #eef2f8; border-radius: 99px; padding: 4px 12px; }
    .card-header-custom { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .ses-badge { display: inline-block; padding: 4px 10px; border-radius: 99px; background: #e0e9f8; color: #223f70; font-weight: 700; font-size: .82rem; white-space: nowrap; }
    .ses-badge.is-extra { background: #f1f5f9; color: #64748b; }
    .ses-vacia td { background: #fafbfd; }
    .ses-sin-info { color: #94a3b8; font-style: italic; }
    .ses-sin-info small { display: block; font-style: normal; font-size: .78rem; color: #a0aec0; }
    .ses-form-chip { margin-left: 8px; padding: 2px 10px; border-radius: 99px; background: rgba(255,255,255,.2); font-weight: 700; font-size: .85rem; }
    .ses-form-aviso { margin: 0 0 14px; padding: 10px 12px; border-radius: 8px; background: #eef2f8; color: #223f70; font-weight: 600; font-size: .9rem; }
    .ses-form-cancelar { width: 100%; margin-top: 8px; padding: 10px; border-radius: 8px; border: 1px solid #0d2240; background: #fff; color: #0d2240; font-weight: 600; cursor: pointer; }
    .ses-form-cancelar:hover { background: #f1f4f9; }
    .ses-form-nota { margin: 14px 0 0; font-size: .85rem; color: #64748b; }
    .is-editing-row td { background: #fff8e1 !important; }
    .asis-cert { display:inline-flex; align-items:center; gap:6px; margin-top:6px; padding:3px 10px; border-radius:99px; background:#dcfce7; color:#166534 !important; font-size:.75rem; font-weight:700; text-decoration:none; white-space:nowrap; }
    .asis-cert:hover { background:#bbf7d0; }
</style>


<script>
// AUTO CALCULAR HORA FIN con las horas del curso
document.addEventListener('DOMContentLoaded', function () {
    const startInput = document.getElementById('start_time');
    const endInput = document.getElementById('end_time');
    if (!startInput) return;

    startInput.addEventListener('change', function () {
        const hours = Number({{ (int) ($course->hours ?? 0) }});
        if (!this.value) return;
        const [h, m] = this.value.split(':').map(Number);
        const date = new Date();
        date.setHours(h, m, 0, 0);
        date.setHours(date.getHours() + hours);
        endInput.value = String(date.getHours()).padStart(2, '0') + ':' + String(date.getMinutes()).padStart(2, '0');
    });
});

// EDITAR: el horario o la sesión se cargan en el formulario de la izquierda
(function () {
    const $ = (id) => document.getElementById(id);
    const form = $('horarioForm');
    let filaActiva = null;

    const sesionesForm = @json($sesionesForm);
    const selSesion = $('horarioSesionSel');
    if (selSesion) {
        selSesion.addEventListener('change', function () {
            const d = sesionesForm.find((x) => String(x.id) === this.value);
            if (d) editarHorario(d); else cancelarEdicionHorario();
        });
    }

    window.editarHorario = function (d) {
        if (selSesion) selSesion.value = d.sesion ? String(d.id) : '';
        form.action = d.url;
        $('horarioEditingId').value = d.id;
        $('horarioFormMetodo').value = 'PUT';
        $('horarioFormMetodo').disabled = false;
        $('horario_date').value = d.date || '';
        $('start_time').value = d.start_time || '';
        $('end_time').value = d.end_time || '';
        $('horario_instructor').value = d.instructor || '';

        const esSesion = !!d.sesion;
        $('horarioFormTitulo').textContent = esSesion ? (d.date ? 'Editar horario' : 'Nuevo Horario') : 'Editar horario';
        $('horarioFormSesion').textContent = esSesion ? 'Sesión ' + d.sesion : '';
        $('horarioFormSesion').style.display = esSesion ? 'inline-block' : 'none';
        $('horarioFormIcono').className = 'fas fa-edit';
        $('horarioFechaLabel').textContent = esSesion ? 'Fecha de la sesión ' + d.sesion : 'Fecha del horario';
        $('horarioFormBoton').querySelector('span').textContent = esSesion ? 'Guardar sesión ' + d.sesion : 'Guardar cambios';
        $('horarioFormCancelar').style.display = 'block';
        // El encabezado ya indica qué se edita: sin avisos extra

        if (filaActiva) filaActiva.classList.remove('is-editing-row');
        filaActiva = $('fila-horario-' + d.id);
        if (filaActiva) filaActiva.classList.add('is-editing-row');

        $('horarioFormCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
        $('horario_date').focus({ preventScroll: true });
    };

    window.cancelarEdicionHorario = function () {
        form.action = form.dataset.storeUrl;
        $('horarioEditingId').value = '';
        $('horarioFormMetodo').value = 'POST';
        $('horarioFormMetodo').disabled = true;
        form.reset();
        ['horario_date', 'start_time', 'end_time', 'horario_instructor'].forEach((id) => { $(id).value = ''; });
        $('horarioFormTitulo').textContent = 'Nuevo Horario';
        $('horarioFormSesion').style.display = 'none';
        $('horarioFormIcono').className = 'fas fa-plus-circle';
        $('horarioFechaLabel').textContent = 'Fecha de la sesión';
        $('horarioFormBoton').querySelector('span').textContent = 'Registrar Horario';
        $('horarioFormCancelar').style.display = 'none';
        $('horarioFormAviso').style.display = 'none';
        if (selSesion) selSesion.value = '';
        if (filaActiva) filaActiva.classList.remove('is-editing-row');
        filaActiva = null;
    };

    // Si al guardar una edición hubo un error, se regresa al formulario en modo edición con lo escrito
    @php
        $editandoId = old('editing_id');
        $editando = $editandoId ? $sessions->firstWhere('id', (int) $editandoId) : null;
    @endphp
    @if($editando)
        document.addEventListener('DOMContentLoaded', function () {
            editarHorario({
                id: {{ $editando->id }},
                sesion: @json($editando->session_number),
                url: @json(route('courses.sessions.update', [$course, $editando])),
                date: @json(old('date', '')),
                start_time: @json(old('start_time', '')),
                end_time: @json(old('end_time', '')),
                instructor: @json(old('instructor_name', '')),
            });
        });
    @endif
})();
</script>


{{-- ================= VENTANA: LISTA DE ASISTENCIA DEL HORARIO (botón gris) ================= --}}
@php
    $puedeDescargarLista = in_array(strtolower((string) session('active_role_name')), ['master', 'gerente_capacitacion', 'docente'], true);
    // Horarios del curso, para los filtros de fecha y horario de la ventana
    $horariosAsistencia = $sessions->map(function ($h) {
        $conHorario = $h->tieneHorario();
        return [
            'id'         => $h->id,
            'sesion'     => $h->session_number,
            'fecha'      => $conHorario ? \Carbon\Carbon::parse($h->date)->format('Y-m-d') : null,
            'label'      => $conHorario ? \Carbon\Carbon::parse($h->date)->format('d/m/Y') . ' · ' . \Carbon\Carbon::parse($h->start_time)->format('H:i') . ' - ' . \Carbon\Carbon::parse($h->end_time)->format('H:i') : 'Sin información',
            'instructor' => $h->instructor_name,
        ];
    })->values();
@endphp
<div id="asisModal" class="umi-gm-overlay" role="dialog" aria-modal="true" aria-labelledby="asisModalTitle" aria-hidden="true">
    <div class="umi-gm-box">
        <div class="umi-gm-header">
            <div>
                <h5 id="asisModalTitle">Lista de asistencia <span id="asisTipo" class="asis-tipo"></span></h5>
                <span id="asisModalHorario" class="umi-gm-sub"></span>
            </div>
            <button type="button" class="umi-gm-close" onclick="cerrarListaAsistencia()" aria-label="Cerrar">&times;</button>
        </div>

        <div class="umi-gm-body">
            <div id="asisLoading" class="umi-gm-loading">Cargando información…</div>
            <div id="asisError" class="umi-gm-error" style="display:none;"></div>

            <div id="asisContent" style="display:none;">
                <div class="asis-stats">
                    <div class="asis-card">
                        <span class="asis-card-label" style="color:#2f4b7c;"><i class="fa-solid fa-users"></i> Total inscritos</span>
                        <strong class="asis-card-value" id="asisTotal">0</strong>
                    </div>
                    <div class="asis-card">
                        <span class="asis-card-label" style="color:#1e8449;"><i class="fa-solid fa-user-check"></i> Asistieron</span>
                        <strong class="asis-card-value" id="asisPresentes">0</strong>
                    </div>
                    <div class="asis-card">
                        <span class="asis-card-label" style="color:#b7791f;"><i class="fa-solid fa-percent"></i> Porcentaje de asistencia</span>
                        <strong class="asis-card-value" id="asisPorcentaje">0%</strong>
                        <div class="asis-bar"><div id="asisBarra" style="width:0%;"></div></div>
                    </div>
                </div>

                <div class="asis-filters">
                    <div class="asis-filter">
                        <label for="asisBuscar">Buscar por nombre o RFC</label>
                        <input type="text" id="asisBuscar" class="umi-gm-input" placeholder="Escribe un nombre o RFC…">
                    </div>
                    <div class="asis-filter asis-filter-btn" id="asisCalifWrap" style="display:none;">
                        <button type="button" id="asisGuardarCalif" class="asis-btn-pdf asis-btn-calif">
                            <i class="fa-solid fa-floppy-disk"></i> Guardar calificaciones
                        </button>
                    </div>
                    @if($puedeDescargarLista)
                        <div class="asis-filter asis-filter-btn">
                            <a id="asisPdf" href="#" class="asis-btn-pdf">
                                <i class="fa-solid fa-file-pdf"></i> Descargar PDF
                            </a>
                        </div>
                    @endif
                </div>

                <div id="asisMensaje" class="asis-msg" style="display:none;"></div>
                <div class="asis-top">
                    <div class="asis-reglas" id="asisReglas"></div>
                    {{-- Calificar varios a la vez --}}
                    <div class="asis-masiva" id="asisMasiva" style="display:none;">
                        <label for="asisCalifMasiva">Calificación</label>
                        <input type="number" id="asisCalifMasiva" class="asis-calif" min="0" max="100" step="0.1" placeholder="0-100">
                        <button type="button" id="asisAplicarMasiva" class="asis-btn-masiva">Aplicar a todos</button>
                    </div>
                </div>
                <div class="asis-table-title" id="asisTitulo"></div>
                <div class="asis-table-wrap">
                    <table class="table-custom-sessions asis-table">
                        <thead id="asisHead"></thead>
                        <tbody id="asisBody"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="umi-gm-footer">
            <button type="button" class="umi-gm-btn-outline" onclick="cerrarListaAsistencia()">Cerrar</button>
        </div>
    </div>
</div>

<style>
    .asis-stats { display:grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap:14px; margin-bottom:14px; }
    .asis-card { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:14px 18px; box-shadow:0 2px 6px rgba(0,0,0,.06); }
    .asis-card-label { display:flex; align-items:center; gap:8px; font-size:.85rem; font-weight:700; }
    .asis-card-value { display:block; font-size:1.8rem; color:#1e293b; margin-top:4px; }
    .asis-bar { height:7px; background:#edf2f7; border-radius:99px; overflow:hidden; margin-top:6px; }
    .asis-bar > div { height:100%; background:#2f4b7c; border-radius:99px; }
    .asis-filters { display:flex; flex-wrap:wrap; gap:12px; align-items:flex-end; background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:12px 16px; margin-bottom:14px; }
    .asis-filter { flex:1 1 220px; display:flex; flex-direction:column; gap:5px; }
    .asis-filter label { font-size:.8rem; font-weight:600; color:#475569; }
    .asis-filter-sm { flex:0 1 180px; }
    .asis-filter-btn { flex:0 0 auto; }
    .asis-btn-pdf { display:inline-flex; align-items:center; gap:8px; min-height:42px; padding:0 18px; border-radius:8px; background:#2f4b7c; color:#fff !important; font-weight:700; text-decoration:none; white-space:nowrap; }
    .asis-btn-pdf:hover { background:#0d2240; }
    .asis-btn-pdf.is-disabled { opacity:.5; pointer-events:none; cursor:not-allowed; }
    .asis-table-title { font-weight:700; color:#1e293b; padding:12px 4px 10px; }
    .asis-table th, .asis-table td { text-align:left !important; vertical-align:middle; }
    .asis-tipo { font-size:.95rem; font-weight:700; color:#2f4b7c; }
    .asis-tipo.is-open { color:#2f4b7c; }
    .asis-table-wrap { max-height: 42vh; overflow:auto; border:1px solid #e2e8f0; border-radius:10px; }
    .asis-table thead th { position: sticky; top: 0; z-index: 1; }
    .asis-badge { display:inline-block; padding:4px 12px; border-radius:99px; font-size:.8rem; font-weight:700; white-space:nowrap; }
    .asis-badge.is-ok { background:#dcfce7; color:#166534; }
    .asis-badge.is-no { background:#fee2e2; color:#991b1b; }
    .asis-empty { padding:30px !important; text-align:center; color:#94a3b8; }
    .asis-btn-calif { border:none; cursor:pointer; background:#1e3a5f; }
    .asis-btn-calif:disabled { opacity:.6; cursor:wait; }
    .asis-reglas { display:flex; flex-wrap:wrap; gap:8px; margin:0 0 4px; }
    .asis-top { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:6px; }
    .asis-masiva { display:flex; align-items:center; gap:8px; margin-left:auto; }
    .asis-masiva label { margin:0; font-weight:600; color:#223f70; font-size:.88rem; }
    .asis-btn-masiva { border:1px solid #2f4b7c; background:#fff; color:#2f4b7c; font-weight:700; border-radius:6px; padding:6px 12px; cursor:pointer; white-space:nowrap; }
    .asis-btn-masiva:hover { background:#eef2f8; }
    .asis-sel { width:16px; height:16px; cursor:pointer; }
    .asis-regla { background:#eef2f8; color:#223f70; border-radius:99px; padding:4px 12px; font-size:.82rem; font-weight:600; }
    .asis-msg { padding:10px 14px; border-radius:8px; margin-bottom:10px; font-weight:600; }
    .asis-msg.is-ok { background:#dcfce7; color:#166534; }
    .asis-msg.is-error { background:#fee2e2; color:#991b1b; }
    .asis-calif { width:78px; min-height:34px; padding:4px 8px; border:1px solid #cfd6e6; border-radius:6px; text-align:center; }
    .asis-calif.is-ok { border-color:#86c79b; background:#f0fdf4; }
    .asis-calif.is-bajo { border-color:#e3a3a3; background:#fef2f2; }
    .asis-calif-txt.is-ok { color:#166534; font-weight:700; }
    .asis-calif-txt.is-bajo { color:#991b1b; font-weight:700; }
    .asis-prog { min-width:130px; }
    .asis-prog-txt { font-size:.82rem; color:#334155; white-space:nowrap; }
    .asis-prog-bar { height:6px; background:#edf2f7; border-radius:99px; overflow:hidden; margin:4px 0; }
    .asis-prog-bar > div { height:100%; background:#2f4b7c; }
    .asis-estado { display:inline-block; padding:2px 10px; border-radius:99px; font-size:.75rem; font-weight:700; }
    .asis-estado.is-aprobado { background:#dcfce7; color:#166534; }
    .asis-estado.is-progreso { background:#fef3c7; color:#92400e; }
    .asis-estado.is-inicio { background:#f1f5f9; color:#64748b; }
    @media (max-width: 768px) { .asis-stats { grid-template-columns: 1fr; } }
</style>

<script>
(function () {
    const overlay = document.getElementById('asisModal');
    const $ = (id) => document.getElementById(id);
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    let filas = [];
    let universidad = false;
    let info = {};          // datos de la sesión (calificación mínima, permisos, etc.)
    let sesionActual = null;
    let etiquetaActual = '';
    // Horarios del curso, para los filtros de fecha y horario
    const horarios = @json($horariosAsistencia);

    window.abrirListaAsistencia = async function (sessionId, label, mensaje) {
        sesionActual = sessionId;
        etiquetaActual = label;
        const h = horarios.find((x) => String(x.id) === String(sessionId));
        $('asisModalHorario').textContent = label || '';
        $('asisTitulo').textContent = h ? `${h.sesion ? 'Sesión ' + h.sesion + (h.fecha ? ' · ' : '') : 'Horario del '}${h.fecha ? h.label : ''}${h.instructor ? ' · Instructor: ' + h.instructor : ''}` : '';
        $('asisMensaje').style.display = mensaje ? 'block' : 'none';
        $('asisMensaje').className = 'asis-msg is-ok';
        $('asisMensaje').textContent = mensaje || '';
        $('asisTipo').textContent = '';
        $('asisBuscar').value = '';
        $('asisLoading').style.display = 'block';
        $('asisError').style.display = 'none';
        $('asisContent').style.display = 'none';
        if ($('asisPdf')) $('asisPdf').classList.add('is-disabled');
        overlay.classList.add('is-open');
        overlay.setAttribute('aria-hidden', 'false');

        try {
            const res = await fetch(`/sessions/${sessionId}/asistencia`, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            filas = data.rows || [];
            marcados.clear();
            universidad = !!data.universidad;
            info = data;
            // Reglas del curso por sesiones
            const reglas = [];
            if (data.total_sesiones) reglas.push(`Aprueba con ${data.min_sesiones} de ${data.total_sesiones} sesiones`);
            if (data.min_calif !== null && data.min_calif !== undefined) reglas.push(`Mínimo ${data.min_calif} por sesión`);
            $('asisReglas').innerHTML = reglas.map((r) => `<span class="asis-regla">${esc(r)}</span>`).join('');
            // Capturar calificaciones: solo quien puede y si alguien asistió
            const hayAsistentes = filas.some((r) => r.asistio);
            $('asisCalifWrap').style.display = data.puede_calificar && hayAsistentes ? '' : 'none';
            $('asisMasiva').style.display = data.puede_calificar && hayAsistentes ? '' : 'none';
            $('asisCalifMasiva').value = '';
            actualizarMasiva();
            // Tipo de curso y duración junto a la fecha y hora
            $('asisTipo').textContent = data.abierto ? '· Curso abierto' : '· Curso cerrado';
            $('asisTipo').classList.toggle('is-open', !!data.abierto);
            $('asisModalHorario').textContent = (label || '') + (data.duracion ? ` · Duración: ${data.duracion}` : '');
            // Curso abierto: solo cuentan quienes asistieron (no hay convocados que comparar)
            $('asisTotal').textContent = data.abierto ? 'Abierto' : data.total;
            $('asisPresentes').textContent = data.asistieron;
            $('asisPorcentaje').textContent = data.abierto ? '—' : data.porcentaje + '%';
            $('asisBarra').style.width = data.abierto ? '0%' : Math.min(100, data.porcentaje) + '%';
            if ($('asisPdf')) {
                // Siempre visible para quien puede descargar; desactivado si el horario no tiene participantes
                $('asisPdf').href = filas.length ? data.pdf_url : '#';
                $('asisPdf').classList.toggle('is-disabled', !filas.length);
                $('asisPdf').title = filas.length ? 'Descargar la lista de asistencia en PDF' : 'Asigna participantes (botón verde) para poder descargar la lista';
            }
            pintar('');
            $('asisLoading').style.display = 'none';
            $('asisContent').style.display = 'block';
        } catch (e) {
            console.error('Lista de asistencia:', e);
            $('asisLoading').style.display = 'none';
            $('asisError').textContent = 'No se pudo cargar la lista de asistencia. Intenta de nuevo.';
            $('asisError').style.display = 'block';
        }
    };

    const califClase = (v) => (v === null || v === undefined || v === '' || info.min_calif === null || info.min_calif === undefined)
        ? '' : (Number(v) >= Number(info.min_calif) ? 'is-ok' : 'is-bajo');

    function progresoHtml(p) {
        if (!p || !p.total) return '—';
        const clase = p.aprobado ? 'is-aprobado' : (p.asistidas ? 'is-progreso' : 'is-inicio');
        return `<div class="asis-prog">
            <div class="asis-prog-txt">${p.asistidas} de ${p.total} sesiones · ${p.porcentaje}%</div>
            <div class="asis-prog-bar"><div style="width:${Math.min(100, p.porcentaje)}%"></div></div>
            <span class="asis-estado ${clase}">${esc(p.estado)}</span>
            ${p.final !== null && p.final !== undefined ? `<span class="asis-prog-txt"> · Final: ${p.final}</span>` : ''}
        </div>`;
    }

    function califHtml(r) {
        if (!r.asistio) return '<span class="asis-prog-txt">—</span>';
        if (info.puede_calificar) {
            return `<input type="number" class="asis-calif ${califClase(r.calificacion)}" min="0" max="100" step="0.1"
                        data-rfc="${esc(r.rfc)}" value="${r.calificacion ?? ''}" placeholder="0-100" aria-label="Calificación de ${esc(r.nombre)}">`;
        }
        return r.calificacion !== null && r.calificacion !== undefined
            ? `<span class="asis-calif-txt ${califClase(r.calificacion)}">${r.calificacion}</span>`
            : '<span class="asis-prog-txt">Sin calificar</span>';
    }

    // Selección para calificar varios a la vez (solo quienes asistieron)
    const marcados = new Set();
    const puedeMarcar = () => info.puede_calificar && filas.some((r) => r.asistio);
    function actualizarMasiva() {
        const n = [...marcados].filter((rfc) => filas.some((r) => r.rfc === rfc && r.asistio)).length;
        $('asisAplicarMasiva').textContent = n ? `Aplicar a ${n}` : 'Aplicar a todos';
        const todo = $('asisSelTodos');
        if (todo) {
            const asist = filas.filter((r) => r.asistio).length;
            todo.checked = asist > 0 && n === asist;
            todo.indeterminate = n > 0 && n < asist;
        }
    }

    function pintar(q) {
        const sel = puedeMarcar();
        const cols = (universidad ? ['#', 'Nombre completo', 'RFC', 'Carrera', 'Fecha y hora', 'Estado', 'Calificación', 'Progreso del curso']
                                  : ['#', 'Nombre completo', 'RFC', 'Departamento', 'Puesto', 'Fecha y hora', 'Estado', 'Calificación', 'Progreso del curso']);
        if (sel) cols.unshift('<input type="checkbox" id="asisSelTodos" class="asis-sel" title="Seleccionar a todos los que asistieron">');
        $('asisHead').innerHTML = '<tr>' + cols.map((c) => `<th>${c}</th>`).join('') + '</tr>';
        const lista = filas.filter((r) => !q || (r.nombre + ' ' + r.rfc).toLowerCase().includes(q));
        if (!filas.length) {
            $('asisBody').innerHTML = `<tr><td colspan="${cols.length}" class="asis-empty">${$('asisTipo').classList.contains('is-open') ? 'Todavía nadie ha registrado su asistencia.' : 'Este horario aún no tiene participantes asignados (botón verde).'}</td></tr>`;
            return;
        }
        if (!lista.length) {
            $('asisBody').innerHTML = `<tr><td colspan="${cols.length}" class="asis-empty">No hay coincidencias con la búsqueda.</td></tr>`;
            return;
        }
        $('asisBody').innerHTML = lista.map((r, i) => `<tr>
            ${sel ? `<td>${r.asistio ? `<input type="checkbox" class="asis-sel asis-sel-fila" data-rfc="${esc(r.rfc)}" ${marcados.has(r.rfc) ? 'checked' : ''}>` : ''}</td>` : ''}
            <td>${i + 1}</td>
            <td>${esc(r.nombre)}</td>
            <td>${esc(r.rfc)}</td>
            <td>${esc(r.area)}</td>
            ${universidad ? '' : `<td>${esc(r.puesto)}</td>`}
            <td>${r.hora ? esc(r.hora) : '—'}</td>
            <td><span class="asis-badge ${r.asistio ? 'is-ok' : 'is-no'}">${r.asistio ? 'Asistió' : 'No asistió'}</span></td>
            <td>${califHtml(r)}</td>
            <td>${progresoHtml(r.progreso)}${r.certificado && info.puede_calificar
                ? `<a href="${esc(r.certificado)}" class="asis-cert" title="Descargar reconocimiento"><i class="fa-solid fa-award"></i> Reconocimiento</a>` : ''}</td>
        </tr>`).join('');
        actualizarMasiva();
    }

    // Casillas para calificar varios a la vez
    $('asisModal').addEventListener('change', (e) => {
        if (e.target.id === 'asisSelTodos') {
            filas.filter((r) => r.asistio).forEach((r) => (e.target.checked ? marcados.add(r.rfc) : marcados.delete(r.rfc)));
            $('asisBody').querySelectorAll('.asis-sel-fila').forEach((c) => { c.checked = e.target.checked; });
            actualizarMasiva();
        } else if (e.target.classList.contains('asis-sel-fila')) {
            e.target.checked ? marcados.add(e.target.dataset.rfc) : marcados.delete(e.target.dataset.rfc);
            actualizarMasiva();
        }
    });

    // Pone la misma calificación a los seleccionados (o a todos los que asistieron) y la guarda
    $('asisAplicarMasiva').addEventListener('click', () => {
        const v = $('asisCalifMasiva').value;
        if (v === '' || Number(v) < 0 || Number(v) > 100) {
            $('asisMensaje').className = 'asis-msg is-error';
            $('asisMensaje').textContent = 'Escribe una calificación de 0 a 100.';
            $('asisMensaje').style.display = 'block';
            $('asisCalifMasiva').focus();
            return;
        }
        const objetivo = filas.filter((r) => r.asistio && (!marcados.size || marcados.has(r.rfc)));
        objetivo.forEach((r) => { r.calificacion = Number(v); });
        pintar($('asisBuscar').value.trim().toLowerCase());
        $('asisGuardarCalif').click();
    });

    // Al escribir una calificación: se guarda en la fila y se pinta verde/rojo según la mínima
    $('asisBody').addEventListener('input', (e) => {
        const inp = e.target.closest('.asis-calif');
        if (!inp) return;
        const fila = filas.find((r) => r.rfc === inp.dataset.rfc);
        if (fila) fila.calificacion = inp.value === '' ? null : Number(inp.value);
        inp.classList.remove('is-ok', 'is-bajo');
        const c = califClase(inp.value);
        if (c) inp.classList.add(c);
    });

    $('asisGuardarCalif').addEventListener('click', async function () {
        const grades = {};
        let invalida = null;
        filas.filter((r) => r.asistio).forEach((r) => {
            const v = r.calificacion;
            if (v !== null && v !== undefined && (Number.isNaN(Number(v)) || v < 0 || v > 100)) invalida = r.nombre;
            grades[r.rfc] = v === undefined ? null : v;
        });
        if (invalida) {
            $('asisMensaje').className = 'asis-msg is-error';
            $('asisMensaje').textContent = `La calificación de ${invalida} debe ser de 0 a 100.`;
            $('asisMensaje').style.display = 'block';
            return;
        }
        this.disabled = true;
        try {
            const res = await fetch(info.calificar_url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest',
                           'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || @json(csrf_token()) },
                credentials: 'same-origin',
                body: JSON.stringify({ grades }),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(data.errors ? Object.values(data.errors)[0][0] : (data.message || 'HTTP ' + res.status));
            // Se recarga la ventana para ver el progreso actualizado
            await abrirListaAsistencia(sesionActual, etiquetaActual, data.message || 'Calificaciones guardadas.');
        } catch (err) {
            $('asisMensaje').className = 'asis-msg is-error';
            $('asisMensaje').textContent = 'No se pudieron guardar las calificaciones: ' + err.message;
            $('asisMensaje').style.display = 'block';
        } finally {
            this.disabled = false;
        }
    });

    $('asisBuscar').addEventListener('input', function () { pintar(this.value.trim().toLowerCase()); });

    window.cerrarListaAsistencia = function () {
        overlay.classList.remove('is-open');
        overlay.setAttribute('aria-hidden', 'true');
    };
    overlay.addEventListener('mousedown', (e) => { if (e.target === overlay) cerrarListaAsistencia(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && overlay.classList.contains('is-open')) cerrarListaAsistencia(); });
})();
</script>

@endsection