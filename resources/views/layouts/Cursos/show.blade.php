@extends('layouts.app')

@section('title', $course->title)

@section('content')

@if($course->show_welcome)
<div id="welcomeModal" class="welcome-modal" style="display: none;">
    <div class="welcome-modal-content">

        <div class="turtles-container">

            <!-- Toby -->
    <div class="welcome-turtle-box">
        <div class="welcome-turtle-wrapper">
            <img src="{{ asset('videos/welcome/toby.png') }}" id="welcome-toby-static" class="welcome-turtle-static welcome-active">
            <video id="welcome-toby-video" class="welcome-turtle-video" muted playsinline loop>
                <source src="{{ asset('videos/tortuguita-hablando.webm') }}" type="video/webm">
            </video>
        </div>
        <p class="welcome-turtle-name">Toby</p>
    </div>
    <!-- Mely -->
    <div class="welcome-turtle-box">
        <div class="welcome-turtle-wrapper">
            <img src="{{ asset('videos/welcome/mely.png') }}" id="welcome-mely-static" class="welcome-turtle-static welcome-active">
            <video id="welcome-mely-video" class="welcome-turtle-video" muted playsinline loop>
                <source src="{{ asset('videos/tortuguita1-hablando.webm') }}" type="video/webm">
            </video>
        </div>
        <p class="welcome-turtle-name">Mely</p>
    </div>

        </div>

        <button class="welcome-skip-btn" onclick="closeWelcomeModal()">
            Saltar presentación
        </button>
    </div>
</div>
@endif

{{-- Modal para validación de preguntas --}}
<div id="questionModal" class="question-modal" style="display: none;">
    <div class="modal-overlay" onclick="closeQuestionModal()"></div>
    <div class="modal-content">
        <div class="modal-icon">⚠️</div>
        <h3>Responde la pregunta actual</h3>
        <p>Por favor selecciona una respuesta antes de continuar.</p>
        <p class="modal-hint">💡 Después podrás regresar a esta pregunta si no estás seguro.</p>
        <button onclick="closeQuestionModal()" class="modal-btn">Entendido</button>
    </div>
</div>

{{-- Modal para Autoplay en juegos --}}
<div id="gameModal" class="question-modal" style="display: none;">
    <div class="modal-overlay" onclick="closeGameModal()"></div>
    <div class="modal-content">
        <div class="modal-icon">🎮</div>
        <h3>Modo Automático Pausado</h3>
        <p>El modo automático se pausa para que disfrutes el juego.</p>
        <p class="modal-hint">🎯 Puedes continuar cuando finalices la actividad.</p>
        <button onclick="closeGameModal()" class="modal-btn">¡Entendido!</button>
    </div>
</div>
{{-- MODAL QR --}}
<div class="modal fade" id="qrModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content qr-modal-content">

            <div class="qr-header">
                <h5>Escanear código QR</h5>
            </div>
<div class="qr-body">
    <video id="camera-preview"
           autoplay
           playsinline
           muted
           style="width:100%; max-width:480px; height:360px; background:#000; object-fit:cover;">
    </video>
</div>

            <div class="qr-footer">
                <button type="button" class="btn-cancel-qr" data-bs-dismiss="modal">
                    Cancelar
                </button>
            </div>

        </div>
    </div>
</div>


{{-- Todas las modalidades (presencial, virtual e híbrido) usan el mismo diseño de dos paneles --}}
<style>
    .hybrid-courses-box { margin: 12px 0 16px; }
    .hybrid-courses-title { font-size: .8rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #64748b; margin: 6px 0 8px; }
    .hybrid-course-link { display: flex; align-items: center; gap: 10px; padding: 12px 14px; margin-bottom: 8px; border-radius: 10px; text-decoration: none; color: #1e293b; background: #f8fafc; border: 1px solid #e2e8f0; transition: all .2s; }
    .hybrid-course-link:hover { background: #32459a; color: #fff; border-color: #32459a; }
    .course-empty-note { padding: 14px; border: 1px dashed #cbd5e1; border-radius: 10px; color: #64748b; font-size: .92rem; text-align: center; }
    .course-empty-note a { display: block; margin-top: 6px; font-weight: 600; color: #1e40af; }
    .period-box { margin-top: 16px; }
    .period-item.is-selected { border-color: #2f4b7c !important; box-shadow: 0 0 0 2px rgba(47,75,124,.25); }
    .period-table-head { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin: 6px 0 14px; color:#1e293b; }
    .period-table-actions { display:flex; gap:10px; flex-wrap:wrap; }
    .period-table-actions .btn-presencial-action { text-decoration:none; }
</style>
@php
    // Salir: si se entró desde un curso híbrido que contiene este curso, regresa a ese híbrido
    $urlSalir = route('Cursos.index');
    $hibridoOrigen = request()->integer('hibrido');
    if ($hibridoOrigen && $course->parentHybridCourses()->where('courses.id', $hibridoOrigen)->exists()) {
        $urlSalir = route('course.show', array_filter(['course' => $hibridoOrigen, 'desde' => request('desde') === 'reconocimientos' ? 'reconocimientos' : null]));
    } elseif (request('desde') === 'reconocimientos') {
        // Si llegó desde "Mis Reconocimientos", Salir lo regresa ahí.
        $urlSalir = route('courses.certificates.index');
    }
@endphp
@php
    // ¿Quién está viendo? El encargado (gestiona) ve las listas; el anfitrión/alumno ve su propio avance.
    $usuarioVista = auth()->user();
    $puedeGestionar = $usuarioVista && (
        $usuarioVista->can('update', $course)
        || $usuarioVista->hasAnyActiveRole(['master', 'gerente_th'])
        || ($usuarioVista->hasActiveRole('gerente_capacitacion') && (int) $course->instructor_id === (int) $usuarioVista->id)
    );
    $miEstado = (! $puedeGestionar && $usuarioVista && in_array($course->modality, ['presencial', 'hibrida'], true))
        ? \App\Services\Certificados::estado($course, $usuarioVista)
        : null;
@endphp
<div class="course-layout {{ $course->modality === 'hibrida' || ($course->modality === 'presencial' && ! $puedeGestionar) ? 'is-hybrid' : '' }}">

    {{-- ===== MENU ===== --}}

<aside class="course-menu">
    <h3>📚 {{ $course->title }}</h3>


    @php
        // Obtener topics y actividades independientes
        $independentActivities = \App\Models\Cursos\Activities::where('course_id', $course->id)
            ->whereNull('topic_id')
            ->whereNull('subtopic_id')
            ->where('is_final_exam', false)
            ->get();

        // Mezclar todos los items por orden
        $allItems = collect();
        foreach ($course->topics as $topic) {
            $allItems->push(['type' => 'topic', 'order' => $topic->order, 'data' => $topic]);
        }
        foreach ($independentActivities as $activity) {
            $allItems->push(['type' => 'activity', 'order' => $activity->order, 'data' => $activity]);
        }
        $allItems = $allItems->sortBy('order')->values();

        // Contador para numerar SOLO los temas

        $topicNumber = 0;
    @endphp

    @foreach ($allItems as $item)
        @if($item['type'] === 'topic')
            @php
                $topic = $item['data'];
                $topicNumber++; // Incrementar contador solo para temas
            @endphp

            <div class="syllabus-link" data-target="#content-topic-{{ $topic->id }}">
                {{ $topicNumber }}. {{ $topic->title }}
            </div>

            @foreach ($topic->subtopics as $subtopic)
                <div class="syllabus-link sub" data-target="#content-subtopic-{{ $subtopic->id }}">
                    • {{ $subtopic->title }}
                </div>

                @foreach ($subtopic->activities as $activity)
                    <div class="syllabus-link act" data-target="#content-activity-{{ $activity->id }}" data-activity-id="{{ $activity->id }}">
                        ▶ {{ $activity->title }}
                    </div>
                @endforeach
            @endforeach

            @foreach ($topic->activities as $activity)
                <div class="syllabus-link act" data-target="#content-activity-{{ $activity->id }}" data-activity-id="{{ $activity->id }}">
                    ▶ {{ $activity->title }}
                </div>
            @endforeach

        @else
            {{-- ACTIVIDAD INDEPENDIENTE (sin número) --}}
            @php $activity = $item['data']; @endphp
            <div class="syllabus-link" data-target="#content-activity-{{ $activity->id }}" data-activity-id="{{ $activity->id }}">
                🎮 {{ $activity->title }}
            </div>
        @endif
    @endforeach


{{-- VIRTUAL sin temas: mismo aviso que los cursos sin horarios --}}
@if($course->modality === 'virtual' && $allItems->isEmpty())
    <div class="course-empty-note">
        Este curso aún no tiene temas registrados.
        @can('update', $course)
            <a href="{{ route('course.topic.create', $course) }}">Agregar temas</a>
        @endcan
    </div>
@endif


{{-- HÍBRIDO: resumen (los cursos se ven como tarjetas a la derecha) --}}
@if($course->modality === 'hibrida')
    <div class="hybrid-courses-box">
        <div class="hybrid-courses-title">Curso híbrido</div>
        <div class="hy-side-row"><i class="fa-solid fa-layer-group"></i> {{ ($hybridCourses ?? collect())->count() }} curso(s)</div>
        @if(!is_null($course->virtual_percentage) || !is_null($course->presencial_percentage))
            <div class="hy-side-row"><i class="fa-solid fa-computer"></i> Virtual {{ (int) $course->virtual_percentage }}%</div>
            <div class="hy-side-row"><i class="fa-solid fa-user"></i> Presencial {{ (int) $course->presencial_percentage }}%</div>
        @endif
    </div>
@endif

@if($course->modality === 'presencial')

    <div class="course-sessions-box">

        @php
            // Solo las sesiones/horarios que ya tienen fecha y hora (las sesiones nuevas se crean vacías)
            $sesionesVisibles = $course->sessions
                ->filter(fn ($s) => $s->tieneHorario())
                ->sortBy(fn ($s) => [is_null($s->session_number) ? 1 : 0, $s->session_number ?? 0, $s->date, $s->start_time])
                ->values();
        @endphp

        @if($sesionesVisibles->isEmpty())
            <div class="course-empty-note">
                Este curso aún no tiene horarios registrados.
                @can('update', $course)
                    <a href="{{ route('courses.sessions.index', $course) }}">Registrar horarios</a>
                @endcan
            </div>
        @endif

        @foreach($sesionesVisibles as $session)

            <div class="course-session-item" data-session-id="{{ $session->id }}"
                 @if(! $puedeGestionar) style="cursor:default;" @else
                 onclick="showSessionTable(
                    '{{ $session->id }}',
                    '{{ $session->date }}',
                    '{{ $session->start_time }}',
                    '{{ $session->end_time }}',
                    '{{ $session->attendance_enabled ? 1 : 0 }}'
                    )" @endif>

                <div class="course-session-info">

                    <div class="course-session-date">
                        @if($session->esSesion())
                            <strong>Sesión {{ $session->session_number }}</strong> ·
                        @endif
                        📅 {{ \Carbon\Carbon::parse($session->date)->format('d/m/Y') }}
                    </div>

                    <div class="course-session-time">
                        🕒 {{ \Carbon\Carbon::parse($session->start_time)->format('H:i') }}
                        -
                        {{ \Carbon\Carbon::parse($session->end_time)->format('H:i') }}
                    </div>

                </div>

                <span class="session-status {{ $session->attendance_enabled ? 'active' : 'inactive' }}">
                    {{ $session->attendance_enabled ? 'Activo' : 'Inactivo' }}
                </span>

            </div>

        @endforeach

    </div>

@endif

{{-- EXAMEN FINAL --}}
@if($finalExamActivity)
    <a href="#content-final-exam"
       class="syllabus-link {{ $progress >= 51 ? '' : 'locked' }}"
       data-target="#content-final-exam"
       @if($progress < 51) onclick="event.preventDefault(); alert('Debes completar el curso para acceder al examen final.');" @endif>

        @if($finalExamData)
            ✅ Examen Final ({{ $finalExamData->score }}%)
        @elseif($progress >= 100)
            🏆 Examen Final
        @else
            🔒 Examen Final ({{ round($progress) }}%)
        @endif

    </a>
@endif
</aside>


{{-- ===== VIEWER ===== --}}
<main class="course-viewer">
    {{-- HÍBRIDO: tarjetas de los cursos que lo conforman (acceso directo a cada curso) --}}
    @if($course->modality === 'hibrida')
    <div class="course-controls presencial-actions" style="width: 100%; box-sizing: border-box; display: flex; align-items: center; gap: 12px;">
        <h2 class="hy-heading" style="margin:0;">{{ $course->title }}</h2>
        <button type="button" class="btn-presencial-action btn-presencial-exit" style="margin-left: auto;"
                onclick="window.location.href='{{ $urlSalir }}'">
            <i class="fa-solid fa-right-from-bracket"></i>
            Salir
        </button>
    </div>

    <div class="hy-wrap">
        @if($miEstado)
            @if($miEstado['aprobado'])
                <div class="hy-cert">
                    <i class="fa-solid fa-award"></i>
                    <div><strong>¡Aprobaste el curso híbrido!</strong></div>
                </div>
            @elseif($miEstado['reprobado'] ?? false)
                <div class="mi-av-cert mi-av-reprobado">
                    <div class="mi-av-cert-ico"><i class="fa-solid fa-circle-xmark"></i></div>
                    <div class="mi-av-cert-txt">
                        <strong>Reprobaste el curso</strong>
                        <span>Si necesitas una prórroga, contacta a tu gerente de capacitación.</span>
                    </div>
                </div>
            @else
                <div class="hy-prog">
                    <span><strong>Tu avance:</strong> {{ $miEstado['detalle'] ? $miEstado['detalle'] . ' · ' : '' }}{{ $miEstado['progreso'] }}%</span>
                    <div class="hy-prog-bar"><div style="width:{{ $miEstado['progreso'] }}%"></div></div>
                    <small>Al aprobar todos los cursos obtienes tu reconocimiento.</small>
                </div>
            @endif
        @endif
        <p class="hy-sub">Cursos que lo conforman</p>
        <div class="hy-grid">
            @forelse(($hybridCourses ?? collect()) as $hc)
                <a href="{{ route('course.show', array_filter(['course' => $hc, 'hibrido' => $course->id, 'desde' => request('desde') === 'reconocimientos' ? 'reconocimientos' : null])) }}" class="hy-card">
                    <div class="hy-img">
                        <img src="{{ $hc->image ? asset('storage/' . $hc->image) : asset('images/curso-default.jpg') }}"
                             onerror="this.onerror=null; this.src='{{ asset('images/curso-default.jpg') }}';" alt="">
                        <span class="hy-badge">
                            <i class="{{ $hc->modality === 'presencial' ? 'fa-solid fa-user' : 'fa-solid fa-computer' }}"></i>
                            {{ ucfirst($hc->modality) }}
                        </span>
                    </div>
                    <div class="hy-info">
                        <h3 class="hy-title">{{ $hc->title }}</h3>
                        @if($hc->description)
                            <p class="hy-desc">{{ $hc->description }}</p>
                        @endif
                        <div class="hy-meta">
                            <span><i class="fa-regular fa-clock"></i> {{ (int) $hc->hours }} h
                                @if($miEstado && ($miEstado['cursos']->firstWhere('curso.id', $hc->id)['aprobado'] ?? false))
                                    <span class="hy-ok"><i class="fa-solid fa-circle-check"></i> Aprobado</span>
                                @elseif($miEstado && ($miEstado['cursos']->firstWhere('curso.id', $hc->id)['reprobado'] ?? false))
                                    <span class="hy-ok" style="color:#b91c1c;"><i class="fa-solid fa-circle-xmark"></i> Reprobado</span>
                                @endif
                            </span>
                            <span class="hy-go">Entrar <i class="fa-solid fa-arrow-right"></i></span>
                        </div>
                    </div>
                </a>
            @empty
                <div class="course-empty-note">No hay cursos afiliados.</div>
            @endforelse
        </div>
    </div>

    <style>
        .hy-side-row { display:flex; align-items:center; gap:8px; padding:6px 2px; color:#334155; font-size:.92rem; }
        .hy-side-row i { width:18px; color:#2f4b7c; }
        .hy-wrap { padding: 18px 4px; }
        .hy-sub { margin:0 0 16px; color:#64748b; font-weight:600; }
        .hy-cert { display:flex; align-items:center; gap:14px; flex-wrap:wrap; background:#dcfce7; border:1px solid #86efac; border-radius:12px; padding:14px 18px; margin-bottom:18px; color:#166534; }
        .hy-cert > i { font-size:1.6rem; color:#16a34a; }
        .hy-cert > div { display:flex; flex-direction:column; gap:2px; flex:1; min-width:220px; }
        .hy-cert a { color:#166534; font-weight:700; }
        .hy-cert-btn { display:inline-flex; align-items:center; gap:8px; padding:10px 18px; border-radius:10px; background:#2f4b7c; color:#fff !important; text-decoration:none; }
        .hy-prog { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:12px 16px; margin-bottom:18px; display:flex; flex-direction:column; gap:6px; color:#334155; }
        .hy-prog small { color:#64748b; }
        .hy-prog-bar { height:6px; background:#edf2f7; border-radius:99px; overflow:hidden; }
        .hy-prog-bar > div { height:100%; background:#2f4b7c; }
        .hy-ok { margin-left:8px; color:#16a34a; font-weight:700; }
        /* Híbrido: sin menú lateral, las tarjetas ocupan todo el ancho */
        .course-layout.is-hybrid .course-menu { display:none; }
        .course-layout.is-hybrid .course-viewer { flex:1; width:100%; max-width:none; }
        .hy-heading { font-size:1.25rem; font-weight:800; color:#1e293b; margin:0 0 16px; }
        .hy-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(250px, 1fr)); gap:22px; }
        .hy-card { background:#fff; border-radius:18px; box-shadow:0 8px 30px rgba(0,0,0,.08); overflow:hidden; display:flex; flex-direction:column; text-decoration:none; color:inherit; transition:.3s ease; }
        .hy-card:hover { transform:translateY(-6px); box-shadow:0 18px 45px rgba(0,0,0,.16); }
        .hy-img { position:relative; }
        .hy-img img { width:100%; height:170px; object-fit:cover; display:block; }
        .hy-badge { position:absolute; top:12px; left:12px; background:rgba(13,34,64,.85); color:#fff; font-size:.78rem; font-weight:700; padding:4px 10px; border-radius:99px; display:inline-flex; align-items:center; gap:6px; }
        .hy-info { padding:16px 18px; display:flex; flex-direction:column; gap:8px; flex:1; }
        .hy-title { font-size:1.08rem; font-weight:700; color:#111827; margin:0; }
        .hy-desc { font-size:.88rem; color:#64748b; margin:0; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
        .hy-meta { margin-top:auto; display:flex; justify-content:space-between; align-items:center; font-size:.85rem; color:#64748b; padding-top:6px; }
        .hy-go { color:#2f4b7c; font-weight:700; }
    </style>
    @endif

    @if($course->modality === 'presencial' && ! $puedeGestionar)
    {{-- ===== VISTA DEL ANFITRIÓN / ALUMNO: su propio avance y su certificado ===== --}}
    @php
        $reglasMias = \App\Services\PresencialProgreso::reglas($course);
        $rfcMio = strtoupper(trim((string) ($usuarioVista->RFC ?? $usuarioVista->rfc ?? '')));
        $misAsis = $rfcMio === '' ? collect() : \Illuminate\Support\Facades\DB::table('course_session_attendances')
            ->whereIn('course_session_id', $course->sessions->pluck('id'))
            ->whereRaw('UPPER(TRIM(rfc)) = ?', [$rfcMio])
            ->get()->keyBy('course_session_id');
        $sesMias = $course->sessions->filter(fn ($s) => $s->tieneHorario())
            ->sortBy(fn ($s) => [is_null($s->session_number) ? 1 : 0, $s->session_number ?? 0, $s->date, $s->start_time])->values();
    @endphp
    <div class="course-controls presencial-actions" style="width: 100%; box-sizing: border-box; display: flex; align-items: center; gap: 12px;">
        <h2 class="mi-av-titulo">Mi avance</h2>
        <button type="button" class="btn-presencial-action btn-presencial-exit" style="margin-left: auto;"
                onclick="window.location.href='{{ $urlSalir }}'">
            <i class="fa-solid fa-right-from-bracket"></i>
            Salir
        </button>
    </div>

    <style>
        /* Anfitrión: sin la columna de sesiones, su avance ocupa todo el ancho */
        .course-layout.is-hybrid .course-menu { display:none; }
        .course-layout.is-hybrid .course-viewer { flex:1; width:100%; max-width:none; }
    </style>
    <div class="mi-av">
        @if($miEstado['aprobado'])
            <div class="mi-av-cert">
                <div class="mi-av-cert-ico"><i class="fa-solid fa-award"></i></div>
                <div class="mi-av-cert-txt">
                    <strong>¡Aprobaste el curso!</strong>
                </div>
            </div>
        @elseif($miEstado['reprobado'] ?? false)
            <div class="mi-av-cert mi-av-reprobado">
                <div class="mi-av-cert-ico"><i class="fa-solid fa-circle-xmark"></i></div>
                <div class="mi-av-cert-txt">
                    <strong>Reprobaste el curso</strong>
                    <span>Si necesitas una prórroga, contacta a tu gerente de capacitación.</span>
                </div>
            </div>
        @endif

        <div class="mi-av-resumen">
            <div>
                <span class="mi-av-label">Progreso</span>
                <strong>{{ $miEstado['detalle'] ? $miEstado['detalle'] . ' · ' : '' }}{{ $miEstado['progreso'] }}%</strong>
                <div class="mi-av-bar"><div style="width:{{ $miEstado['progreso'] }}%"></div></div>
            </div>
            <div>
                <span class="mi-av-label">Estado</span>
                @if($miEstado['reprobado'] ?? false)
                    <span class="mi-av-estado is-mal">Reprobado</span>
                @else
                    <span class="mi-av-estado {{ $miEstado['aprobado'] ? 'is-ok' : ($miEstado['estado'] === 'En progreso' ? 'is-prog' : 'is-ini') }}">{{ $miEstado['estado'] }}</span>
                @endif
            </div>
            <div class="mi-av-reglas">
                <span class="mi-av-chip">Aprueba con {{ $reglasMias['min_sesiones'] }} de {{ $reglasMias['total'] }} sesiones</span>
                @if(! is_null($reglasMias['min_calif']))
                    <span class="mi-av-chip">Mínimo {{ $reglasMias['min_calif'] }} por sesión</span>
                @endif
            </div>
        </div>

        <table class="mi-av-tabla">
            <thead>
                <tr><th>Sesión</th><th>Fecha</th><th>Horario</th><th class="c">Asistencia</th><th class="c">Calificación</th></tr>
            </thead>
            <tbody>
                @forelse($sesMias as $ses)
                    @php $a = $misAsis[$ses->id] ?? null; @endphp
                    <tr>
                        <td class="mi-av-ses">{{ $ses->esSesion() ? 'Sesión ' . $ses->session_number : 'Sesión' }}</td>
                        <td data-label="Fecha">{{ \Carbon\Carbon::parse($ses->date)->format('d/m/Y') }}</td>
                        <td data-label="Horario">{{ \Carbon\Carbon::parse($ses->start_time)->format('H:i') }} - {{ \Carbon\Carbon::parse($ses->end_time)->format('H:i') }}</td>
                        <td class="c" data-label="Asistencia">
                            @if($a)
                                <span class="mi-av-estado is-ok">Asistió</span>
                            @else
                                <span class="mi-av-estado is-ini">Pendiente</span>
                            @endif
                        </td>
                        <td class="c" data-label="Calificación">{{ $a && ! is_null($a->grade) ? rtrim(rtrim(number_format((float) $a->grade, 1), '0'), '.') : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="c" style="color:#94a3b8; padding:24px;">Aún no hay sesiones con fecha.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <style>
        .mi-av-titulo { margin:0; font-size:1.25rem; font-weight:800; color:#1e293b; }
        .mi-av { padding:16px 4px; display:flex; flex-direction:column; gap:16px; }
        .mi-av-cert { display:flex; align-items:center; gap:14px; flex-wrap:wrap; background:#dcfce7; border:1px solid #86efac; border-radius:12px; padding:14px 18px; }
        .mi-av-cert-ico { width:44px; height:44px; border-radius:50%; background:#16a34a; color:#fff; display:grid; place-items:center; font-size:1.2rem; }
        .mi-av-cert-txt { display:flex; flex-direction:column; gap:2px; color:#166534; flex:1; min-width:220px; }
        .mi-av-cert-txt a { color:#166534; font-weight:700; }
        .mi-av-reprobado { background:#fee2e2; border-color:#fca5a5; }
        .mi-av-reprobado .mi-av-cert-ico { background:#dc2626; }
        .mi-av-reprobado .mi-av-cert-txt { color:#991b1b; }
        .mi-av-estado.is-mal { background:#fee2e2; color:#b91c1c; }
        .mi-av-btn { display:inline-flex; align-items:center; gap:8px; padding:10px 18px; border-radius:10px; background:#2f4b7c; color:#fff !important; font-weight:700; text-decoration:none; }
        .mi-av-btn:hover { background:#0d2240; }
        .mi-av-resumen { display:flex; flex-wrap:wrap; gap:18px 30px; align-items:center; background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:14px 18px; }
        .mi-av-resumen > div { display:flex; flex-direction:column; gap:4px; min-width:180px; }
        .mi-av-label { font-size:.8rem; color:#64748b; font-weight:600; }
        .mi-av-bar { height:6px; background:#edf2f7; border-radius:99px; overflow:hidden; }
        .mi-av-bar > div { height:100%; background:#2f4b7c; }
        .mi-av-reglas { flex-direction:row !important; flex-wrap:wrap; gap:8px !important; margin-left:auto; }
        .mi-av-chip { background:#eef2f8; color:#223f70; border-radius:99px; padding:4px 12px; font-size:.8rem; font-weight:600; }
        .mi-av-estado { display:inline-block; width:max-content; padding:2px 10px; border-radius:99px; font-size:.78rem; font-weight:700; }
        .mi-av-estado.is-ok { background:#dcfce7; color:#166534; }
        .mi-av-estado.is-prog { background:#fef3c7; color:#92400e; }
        .mi-av-estado.is-ini { background:#f1f5f9; color:#64748b; }
        .mi-av-tabla { width:100%; border-collapse:collapse; background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; font-size:.92rem; }
        .mi-av-tabla th { background:#2f4b7c; color:#fff; padding:10px 12px; text-align:left; font-weight:600; }
        .mi-av-tabla td { padding:10px 12px; border-top:1px solid #eef2f7; text-align:left; }
        .mi-av-tabla .c { text-align:center !important; }
        /* Celular: cada sesión como tarjeta y el resumen en columna */
        @media (max-width: 700px) {
            .mi-av { padding:12px 0; gap:12px; }
            .mi-av-cert { padding:12px 14px; }
            .mi-av-cert-txt { min-width:0; }
            .mi-av-resumen > div { min-width:0; flex:1 1 140px; }
            .mi-av-reglas { margin-left:0; }
            .mi-av-tabla thead { display:none; }
            .mi-av-tabla, .mi-av-tabla tbody, .mi-av-tabla tr, .mi-av-tabla td { display:block; width:100%; box-sizing:border-box; }
            .mi-av-tabla tbody tr { padding:10px 14px; border-top:1px solid #e2e8f0; }
            .mi-av-tabla tbody tr:first-child { border-top:0; }
            .mi-av-tabla td { border:0; padding:3px 0; }
            .mi-av-tabla td.mi-av-ses { font-weight:700; color:#1e293b; }
            .mi-av-tabla td[data-label] { display:flex; justify-content:space-between; align-items:center; gap:10px; text-align:right !important; }
            .mi-av-tabla td[data-label]::before { content:attr(data-label); color:#64748b; font-size:.8rem; font-weight:600; }
        }
    </style>

    @elseif($course->modality === 'presencial')
<div class="course-controls presencial-actions\" style="width: 100%; box-sizing: border-box; display: flex; align-items: center; gap: 12px;">

    <a id="btn-download-session-pdf"
       href="#"
       class="btn-presencial-action"
       style="display: none;">
        <i class="fa-solid fa-download"></i>
        Descargar PDF
    </a>

    <button type="button"
            id="btn-scan-qr"
            class="btn-presencial-action"
            style="display: none;"
            onclick="abrirModalQR()">
        <i class="fa-solid fa-qrcode"></i>
        Escanear QR
    </button>
    {{-- Salir: siempre en la esquina superior derecha --}}
    <button type="button"
            class="btn-presencial-action btn-presencial-exit"
            style="margin-left: auto;"
            onclick="window.location.href='{{ $urlSalir }}'">
        <i class="fa-solid fa-right-from-bracket"></i>
        Salir
    </button>

</div>
    <div id="session-table-container" class="presencial-table-viewer">

        <div class="empty-session-message">
            Selecciona un horario para ver la lista de participantes
        </div>

    </div>

    @foreach($course->sessions->filter(fn ($s) => $s->tieneHorario()) as $session)

        @php
            $group = $session->groups->first();
            $hosts = collect([]);

            if ($group) {
                if (method_exists($group, 'hosts')) {
                    $hosts = $group->hosts;
                } elseif ($group->hosts_json) {
                    $hostIds = json_decode($group->hosts_json, true) ?? [];

                    $hosts = \App\Models\Users\User::whereIn('id', $hostIds)
                        ->with(['department', 'workstation'])
                        ->get();
                }
            }
        @endphp
<div id="session-table-data-{{ $session->id }}"
     style="display:none;">

    @if($hosts->count())

        <table class="selected-users-table presencial-users-table">

            <thead>
                <tr>
                    <th>#</th>
                    <th>Nombre</th>
                    <th>Apellido Paterno</th>
                    <th>Apellido Materno</th>
                    <th>RFC</th>
                    <th>Departamento</th>
                    <th>Puesto</th>
                    <th>Asistencia</th>
                </tr>
            </thead>

            <tbody>

                @foreach($hosts as $index => $host)

                    @php
                        $hostRfc = strtoupper(trim($host->RFC ?? $host->rfc ?? ''));

                        $sessionAttendances = $attendanceMap[$session->id] ?? collect();

                        $attendance = $sessionAttendances->firstWhere('rfc', $hostRfc);

                        $hasAttendance = $attendance ? true : false;

                        // Fecha y hora en que se escaneó su QR (asistencia)
                        $attendedAt = ($attendance && !empty($attendance->attended_at))
                            ? \Carbon\Carbon::parse($attendance->attended_at)->format('d/m/Y H:i')
                            : null;
                    @endphp

                    <tr data-rfc="{{ $hostRfc }}"
                        class="{{ $hasAttendance ? 'attendance-row-present' : '' }}">

                        {{-- NÚMERO DE LISTA --}}
                        <td>
                            {{ $index + 1 }}
                        </td>

                        {{-- NOMBRE --}}
                        <td>
                            {{ $host->nombre }}
                        </td>

                        {{-- APELLIDO PATERNO --}}
                        <td>
                            {{ $host->apellido_paterno }}
                        </td>

                        {{-- APELLIDO MATERNO --}}
                        <td>
                            {{ $host->apellido_materno }}
                        </td>

                        {{-- RFC --}}
                        <td>
                            {{ $host->RFC ?? 'Sin RFC' }}
                        </td>

                        {{-- DEPARTAMENTO --}}
                        <td>
                            {{ optional($host->department)->name ?? 'Sin departamento' }}
                        </td>

                        {{-- PUESTO --}}
                        <td>
                            {{ optional($host->workstation)->name ?? 'Sin puesto' }}
                        </td>

                        {{-- ASISTENCIA --}}
                        <td class="attendance-status">
                            <span class="attendance-badge {{ $hasAttendance ? 'present' : 'pending' }}">
                                {{ $hasAttendance ? 'Asistió' : 'Pendiente' }}
                            </span>
                            <small class="attendance-time"
                                   style="display:{{ $attendedAt ? 'block' : 'none' }}; margin-top:4px; color:#555; font-size:.8rem; white-space:nowrap;">
                                {{ $attendedAt }}
                            </small>
                        </td>

                    </tr>

                @endforeach

            </tbody>

        </table>

    @else

        <p class="empty">
            No hay usuarios asignados a este horario.
        </p>

    @endif

</div>

    @endforeach


@endif

{{-- ===== CONTROLES SOLO VIRTUAL ===== --}}
    @if($course->modality === 'virtual')
    <div class="course-controls">

        <button id="btnPrev">⏮<br>Anterior</button>
        <button id="btnAutoplay">▶️<br>Autoplay</button>
        <button id="btnNext">⏭<br>Siguiente</button>

        {{-- La selección de instructor y voz ahora se configura por tema/subtema. --}}

        <div class="right-controls">

            @if(isset($periods) && $periods->count() > 0 && auth()->user()?->hasAnyActiveRole(['master', 'docente', 'gerente_capacitacion']))
                <button class="btn-guide"
                    onclick="window.location.href='{{ route('courses.periods.attendance', [$course, $periods->first()]) }}'">
                    📊 Asistencia
                </button>
            @endif

            @if($course->guide_material_path)
                <button class="btn-guide" onclick="openGuide('{{ asset('storage/' . $course->guide_material_path) }}')">
                    📘 Guía del curso
                </button>
            @else
                <button class="btn-guide" onclick="showNoGuideMessage()">
                    📘 Guía del curso
                </button>
            @endif

            {{-- Salir: mismo botón que en presencial e híbrido --}}
            <button type="button" class="btn-presencial-action btn-presencial-exit"
                    onclick="window.location.href='{{ $urlSalir }}'">
                <i class="fa-solid fa-right-from-bracket"></i>
                Salir
            </button>

        </div>
    </div>
    @endif


    {{-- VIRTUAL: lista de participantes del período elegido (igual que la de presencial) --}}
    @if($course->modality === 'virtual' && ($canManageAttendance ?? false))
        <div id="period-table-container" class="presencial-table-viewer" style="display:none;">
            <div class="period-table-head">
                <strong id="period-table-title"></strong>
                <div class="period-table-actions">
                    <a id="period-pdf" href="#" class="btn-presencial-action"><i class="fa-solid fa-download"></i> Descargar PDF</a>
                    <button type="button" class="btn-presencial-action period-back" onclick="ocultarPeriodo(true)"><i class="fa-solid fa-book-open"></i> Volver al contenido</button>
                </div>
            </div>
            <div id="period-table-body"></div>
        </div>

        @foreach($periodLists as $pid => $pl)
            <div id="period-table-data-{{ $pid }}" style="display:none;"
                 data-title="Participantes del período {{ $pl['period']->start_date->format('d/m/Y') }} - {{ $pl['period']->end_date->format('d/m/Y') }} · {{ $pl['completados'] }} completado(s) de {{ $pl['total'] }}"
                 data-pdf="{{ $pl['pdf_url'] }}" data-total="{{ $pl['total'] }}">
                @if($pl['total'])
                    <table class="selected-users-table presencial-users-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nombre completo</th>
                                <th>RFC</th>
                                <th>{{ $pl['universidad'] ? 'Carrera' : 'Departamento' }}</th>
                                @unless($pl['universidad'])<th>Puesto</th>@endunless
                                <th>Progreso</th>
                                <th>Calificación</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pl['rows'] as $i => $r)
                                <tr class="{{ $r['estado'] === 'Completado' ? 'attendance-row-present' : '' }}">
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ $r['nombre'] }}</td>
                                    <td>{{ $r['rfc'] }}</td>
                                    <td>{{ $r['area'] }}</td>
                                    @unless($pl['universidad'])<td>{{ $r['puesto'] }}</td>@endunless
                                    <td>{{ $r['progreso'] }}%</td>
                                    <td>{{ $r['calificacion'] ?? '—' }}</td>
                                    <td>
                                        <span class="attendance-badge {{ $r['estado'] === 'Completado' ? 'present' : 'pending' }}">{{ $r['estado'] }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="empty">No hay usuarios asignados a este período.</p>
                @endif
            </div>
        @endforeach
    @endif

        <div class="course-progress">
            <div class="course-progress-bar"></div>
        </div>

        @foreach ($course->topics as $topic)
            <section class="content-panel" id="content-topic-{{ $topic->id }}"
                     data-instructor="{{ $topic->instructor ?? '' }}"
                     data-voice="{{ $topic->voice ?? '' }}"
                     data-instructors='@json(\App\Support\NarrationSelection::fromModel($topic)['instructors'])'
                     data-voices='@json(\App\Support\NarrationSelection::fromModel($topic)['voices'])'
                     data-show-turtle="{{ $topic->show_turtle ? '1' : '0' }}"
                     data-turtle-voice="{{ $topic->turtle_voice ?? '2' }}"
                     @if($topic->video_segments) data-video-segments='@json($topic->video_segments)' @endif>
                <div class="content-panel-heading-row">
                    <div class="content-panel-heading-copy">
                        @if($topic->show_title)
                            <h2>{{ $topic->title }}</h2>
                        @endif
                        <p>{{ $topic->description }}</p>
                    </div>
                    @if ($topic->file_path && Str::endsWith($topic->file_path, '.pdf'))
                        <div class="exam-navigation pdf-heading-navigation">
                            <button type="button" class="exam-nav-btn pdf-nav-btn" data-pdf-id="topic-{{ $topic->id }}" data-action="prev" disabled>
                                ⬅ Anterior
                            </button>
                            <span class="question-counter">
                                Página <span class="pdf-current-page" data-pdf-id="topic-{{ $topic->id }}">1</span> de <span class="pdf-total-pages" data-pdf-id="topic-{{ $topic->id }}">...</span>
                            </span>
                            <button type="button" class="exam-nav-btn pdf-nav-btn" data-pdf-id="topic-{{ $topic->id }}" data-action="next">
                                Siguiente ➡
                            </button>
                        </div>
                    @endif
                </div>

                @if ($topic->file_path)
                    @if (Str::endsWith($topic->file_path, '.pdf'))
                        {{-- VISOR PDF CON NAVEGACIÓN --}}
                        <div class="file-viewer">
                            <div style="overflow: auto; max-height: 800px; border: 1px solid #ddd; background: #f5f5f5;">
                                <canvas id="pdf-canvas-topic-{{ $topic->id }}"

                                        data-pdf-id="topic-{{ $topic->id }}"
                                        data-pdf-url="{{ asset('storage/'.$topic->file_path) }}"
                                        style="display: block; margin: 0 auto;"></canvas>
                            </div>
                        </div>
                    @else
                        {{-- OTROS ARCHIVOS --}}
                        <div class="file-viewer">
                            <iframe src="{{ asset('storage/'.$topic->file_path) }}" class="pdf-frame"></iframe>
                        </div>
                    @endif
                @endif
            </section>

            @foreach ($topic->subtopics as $subtopic)
                <section class="content-panel" id="content-subtopic-{{ $subtopic->id }}"
                         data-instructor="{{ $subtopic->instructor ?? '' }}"
                         data-voice="{{ $subtopic->voice ?? '' }}"
                         data-instructors='@json(\App\Support\NarrationSelection::fromModel($subtopic)['instructors'])'
                         data-voices='@json(\App\Support\NarrationSelection::fromModel($subtopic)['voices'])'
                         data-show-turtle="{{ $subtopic->show_turtle ? '1' : '0' }}"
                         data-turtle-voice="{{ $subtopic->turtle_voice ?? '2' }}"
                         @if($subtopic->video_segments) data-video-segments='@json($subtopic->video_segments)' @endif>
                    <div class="content-panel-heading-row">
                        <div class="content-panel-heading-copy">
                            @if($subtopic->show_title)
                                <h2>{{ $subtopic->title }}</h2>
                            @endif
                            <p>{{ $subtopic->description }}</p>
                        </div>
                        @if ($subtopic->file_path && Str::endsWith($subtopic->file_path, '.pdf'))
                            <div class="exam-navigation pdf-heading-navigation">
                                <button type="button" class="exam-nav-btn pdf-nav-btn" data-pdf-id="subtopic-{{ $subtopic->id }}" data-action="prev" disabled>
                                    ⬅ Anterior
                                </button>
                                <span class="question-counter">
                                    Página <span class="pdf-current-page" data-pdf-id="subtopic-{{ $subtopic->id }}">1</span> de <span class="pdf-total-pages" data-pdf-id="subtopic-{{ $subtopic->id }}">...</span>
                                </span>
                                <button type="button" class="exam-nav-btn pdf-nav-btn" data-pdf-id="subtopic-{{ $subtopic->id }}" data-action="next">
                                    Siguiente ➡
                                </button>
                            </div>
                        @endif
                    </div>

                    @if ($subtopic->file_path)
                        @if (Str::endsWith($subtopic->file_path, '.pdf'))
                            {{-- VISOR PDF CON NAVEGACIÓN --}}
                            <div class="file-viewer">
                                <div style="overflow: auto; max-height: 800px; border: 1px solid #ddd; background: #f5f5f5;">
                                    <canvas id="pdf-canvas-subtopic-{{ $subtopic->id }}"
                                            data-pdf-id="subtopic-{{ $subtopic->id }}"
                                            data-pdf-url="{{ asset('storage/'.$subtopic->file_path) }}"
                                            style="display: block; margin: 0 auto;"></canvas>
                                </div>
                            </div>
                        @else
                            {{-- OTROS ARCHIVOS --}}
                            <div class="file-viewer">
                                <iframe src="{{ asset('storage/'.$subtopic->file_path) }}" class="pdf-frame"></iframe>
                            </div>
                        @endif
                    @endif
                </section>

                @foreach ($subtopic->activities as $activity)
                    <section class="content-panel" id="content-activity-{{ $activity->id }}" data-activity-type="{{ $activity->type }}">
                        @if($activity->show_title)
                            <h2>{{ $activity->title }}</h2>
                        @endif
                        <p>{{ $activity->description }}</p>

                        {{-- CUESTIONARIO --}}
                        @if ($activity->type === 'Cuestionario')
                            <div class="game-container cuestionario-container">
                                @php
                                    // Soportar tanto formato antiguo (una pregunta) como nuevo (múltiples preguntas)
                                    $questions = [];
                                    if (isset($activity->content['question'])) {
                                        // Formato antiguo: una sola pregunta
                                        $questions = [[
                                            'question' => $activity->content['question'],
                                            'options' => $activity->content['options'] ?? []
                                        ]];
                                    } elseif (isset($activity->content['questions'])) {
                                        // Formato nuevo: múltiples preguntas
                                        $questions = $activity->content['questions'];
                                    }
                                    $totalQuestions = count($questions);
                                @endphp

                                @if ($totalQuestions > 1)
                                    {{-- NAVEGACIÓN PARA MÚLTIPLES PREGUNTAS --}}
                                    <div class="exam-navigation">
                                        <button type="button" class="exam-nav-btn" id="prevQuizQuestion-{{ $activity->id }}" disabled>
                                            ⬅ Anterior
                                        </button>
                                        <span class="question-counter" id="quiz-counter-{{ $activity->id }}">
                                            Pregunta <span class="current">1</span> de <span class="total">{{ $totalQuestions }}</span>
                                        </span>
                                        <button type="button" class="exam-nav-btn" id="nextQuizQuestion-{{ $activity->id }}">
                                            Siguiente ➡
                                        </button>
                                    </div>
                                @endif

                                <form class="cuestionario-form" data-activity-id="{{ $activity->id }}" data-total="{{ $totalQuestions }}">
                                    @csrf
                                    @foreach ($questions as $qIndex => $question)
                                        <div class="question-item" data-question="{{ $qIndex }}" style="{{ $qIndex === 0 ? '' : 'display: none;' }}">
                                            <h3>{{ $qIndex + 1 }}. {{ $question['question'] }}</h3>
                                            <div class="options-container">
                                                @foreach ($question['options'] ?? [] as $optIndex => $option)
                                                    <label class="option-label">
                                                        <input type="radio" name="question_{{ $qIndex }}" value="{{ $optIndex }}" required>
                                                        <span>{{ $option }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach

                                    @if ($totalQuestions > 1)
                                        <button type="submit" class="btn-submit" id="submitQuiz-{{ $activity->id }}" style="display: none;">
                                            Enviar Cuestionario
                                        </button>
                                    @else
                                        <button type="submit" class="btn-submit">Enviar Respuesta</button>
                                    @endif
                                </form>
                                <div class="result-message"></div>
                            </div>
                        @endif

                        {{-- EXAMEN --}}
                        @if ($activity->type === 'Examen')
                            <div class="game-container examen-container">
                                <div class="exam-navigation">
                                    <button type="button" class="exam-nav-btn" id="prevQuestion-{{ $activity->id }}" disabled>
                                        ⬅ Anterior
                                    </button>
                                    <span class="question-counter" id="counter-{{ $activity->id }}">
                                        Pregunta <span class="current">1</span> de <span class="total">{{ count($activity->content['questions'] ?? []) }}</span>
                                    </span>
                                    <button type="button" class="exam-nav-btn" id="nextQuestion-{{ $activity->id }}">
                                        Siguiente ➡
                                    </button>
                                </div>

                                <form class="examen-form" data-activity-id="{{ $activity->id }}" data-total="{{ count($activity->content['questions'] ?? []) }}">
                                    @csrf
                                    @foreach ($activity->content['questions'] ?? [] as $qIndex => $question)
                                        <div class="question-item" data-question="{{ $qIndex }}" style="{{ $qIndex === 0 ? '' : 'display: none;' }}">
                                            <h4>{{ $qIndex + 1 }}. {{ $question['question'] }}</h4>
                                            <div class="options-container">
                                                @foreach ($question['options'] ?? [] as $optIndex => $option)
                                                    <label class="option-label">
                                                        <input type="radio" name="question_{{ $qIndex }}" value="{{ $optIndex }}" required>
                                                        <span>{{ $option }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                    <button type="submit" class="btn-submit" id="submitExam-{{ $activity->id }}" style="display: none;">
                                        Finalizar Examen
                                    </button>
                                </form>
                                <div class="result-message"></div>
                            </div>
                        @endif

                        {{-- SOPA DE LETRAS --}}
                        @if ($activity->type === 'SopaDeLetras')
                            <div class="game-container sopa-container">
                                <div class="sopa-instructions">
                                    <h4>📝 Instrucciones:</h4>
                                    <ol>
                                        <li><strong>Primer clic:</strong> Selecciona la primera letra de la palabra</li>
                                        <li><strong>Segundo clic:</strong> Selecciona la última letra de la palabra</li>
                                        <li>Las palabras pueden estar en <strong>cualquier dirección</strong> (horizontal, vertical o diagonal)</li>
                                        <li>Si la palabra es correcta, se marcará en <strong style="color: #4CAF50;">verde</strong></li>
                                    </ol>
                                </div>

                                <div class="sopa-game-area">
                                    <div class="words-to-find">
                                        <h4>🎯 Palabras a encontrar:</h4>
                                        <ul id="word-list-{{ $activity->id }}">
                                            @foreach ($activity->content['words'] ?? [] as $word)
                                                <li data-word="{{ strtoupper(trim($word)) }}">
                                                    <span class="word-text">{{ strtoupper($word) }}</span>
                                                    <span class="word-checkmark">✓</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>

                                    <div class="grid-wrapper">
                                        <div class="grid-container" id="grid-{{ $activity->id }}"
                                             data-activity-id="{{ $activity->id }}"
                                             data-words='@json(array_map(fn($w) => strtoupper(trim($w)), $activity->content['words'] ?? []))'
                                             data-size="{{ $activity->content['grid_size'] ?? 10 }}">
                                            <!-- La grilla se generará aquí con JavaScript -->
                                        </div>
                                    </div>
                                </div>

                                <div class="result-message"></div>
                            </div>
                        @endif

                        {{-- AHORCADO --}}
                        @if ($activity->type === 'Ahorcado')
                            <div class="game-container ahorcado-container">
                                <div class="ahorcado-game" id="ahorcado-{{ $activity->id }}"
                                     data-activity-id="{{ $activity->id }}"
                                     data-word="{{ strtoupper($activity->content['word'] ?? '') }}"
                                     data-hint="{{ $activity->content['hint'] ?? '' }}"
                                     data-max-attempts="{{ $activity->content['max_attempts'] ?? 6 }}">

                                    <div class="hangman-drawing" id="hangman-drawing-{{ $activity->id }}">
                                        <svg width="200" height="250" class="hangman-svg">
                                            <line x1="10" y1="230" x2="150" y2="230" stroke="#333" stroke-width="4"/> <!-- Base -->
                                            <line x1="50" y1="230" x2="50" y2="20" stroke="#333" stroke-width="4"/> <!-- Poste -->
                                            <line x1="50" y1="20" x2="130" y2="20" stroke="#333" stroke-width="4"/> <!-- Viga -->
                                            <line x1="130" y1="20" x2="130" y2="50" stroke="#333" stroke-width="4"/> <!-- Cuerda -->

                                            <!-- Partes del cuerpo (ocultas inicialmente) -->
                                            <circle cx="130" cy="70" r="20" class="hangman-part" data-part="0" style="display:none"/> <!-- Cabeza -->
                                            <line x1="130" y1="90" x2="130" y2="150" class="hangman-part" data-part="1" style="display:none"/> <!-- Cuerpo -->
                                            <line x1="130" y1="110" x2="100" y2="130" class="hangman-part" data-part="2" style="display:none"/> <!-- Brazo izq -->
                                            <line x1="130" y1="110" x2="160" y2="130" class="hangman-part" data-part="3" style="display:none"/> <!-- Brazo der -->
                                            <line x1="130" y1="150" x2="110" y2="190" class="hangman-part" data-part="4" style="display:none"/> <!-- Pierna izq -->
                                            <line x1="130" y1="150" x2="150" y2="190" class="hangman-part" data-part="5" style="display:none"/> <!-- Pierna der -->
                                        </svg>
                                    </div>

                                    <div class="ahorcado-info">
                                        <p class="hint-text"><strong>Pista:</strong> <span id="hint-{{ $activity->id }}"></span></p>
                                        <p class="attempts-text">Intentos restantes: <span id="attempts-{{ $activity->id }}"></span></p>
                                    </div>

                                    <div class="word-display" id="word-display-{{ $activity->id }}"></div>

                                    <div class="keyboard" id="keyboard-{{ $activity->id }}"></div>

                                    <div class="result-message"></div>
                                </div>
                            </div>
                        @endif

                        {{-- CRUCIGRAMA --}}
                        @if ($activity->type === 'Crucigrama')
                            <div class="game-container crucigrama-container">
                                <div class="crucigrama-game" id="crucigrama-{{ $activity->id }}"
                                     data-activity-id="{{ $activity->id }}"
                                     data-words='@json($activity->content['words'] ?? [])'
                                     data-size="{{ $activity->content['grid_size'] ?? 10 }}">

                                    <div class="crucigrama-layout">
                                        <div class="crucigrama-clues">
                                            <div class="clues-section">
                                                <h4>Horizontales</h4>
                                                <ul id="clues-horizontal-{{ $activity->id }}"></ul>
                                            </div>
                                            <div class="clues-section">
                                                <h4>Verticales</h4>
                                                <ul id="clues-vertical-{{ $activity->id }}"></ul>
                                            </div>
                                        </div>

                                        <div class="crucigrama-grid-wrapper">
                                            <div class="crucigrama-grid" id="crucigrama-grid-{{ $activity->id }}">
                                                <!-- La grilla se generará con JavaScript -->
                                            </div>
                                        </div>
                                    </div>

                                    <button class="btn-submit" onclick="checkCrucigramaCompletion({{ $activity->id }})">Verificar Crucigrama</button>
                                    <div class="result-message"></div>
                                </div>
                            </div>
                        @endif

                        {{-- ARCHIVOS MULTIMEDIA --}}
                        @if ($activity->file_path)
                            @if (Str::endsWith($activity->file_path, '.pdf'))
                                {{-- VISOR PDF CON NAVEGACIÓN --}}
                                <div class="file-viewer">
                                    <div class="exam-navigation" style="margin-bottom: 15px;">
                                        <button type="button" class="exam-nav-btn pdf-nav-btn" data-pdf-id="activity-{{ $activity->id }}" data-action="prev" disabled>
                                            ⬅ Anterior
                                        </button>
                                        <span class="question-counter">
                                            Página <span class="pdf-current-page" data-pdf-id="activity-{{ $activity->id }}">1</span> de <span class="pdf-total-pages" data-pdf-id="activity-{{ $activity->id }}">...</span>
                                        </span>
                                        <button type="button" class="exam-nav-btn pdf-nav-btn" data-pdf-id="activity-{{ $activity->id }}" data-action="next">
                                            Siguiente ➡
                                        </button>
                                    </div>
                                    <div style="overflow: auto; max-height: 800px; border: 1px solid #ddd; background: #f5f5f5;">
                                        <canvas id="pdf-canvas-activity-{{ $activity->id }}"
                                                data-pdf-id="activity-{{ $activity->id }}"
                                                data-pdf-url="{{ asset('storage/'.$activity->file_path) }}"
                                                style="display: block; margin: 0 auto;"></canvas>
                                    </div>
                                </div>
                            @else
                                {{-- OTROS ARCHIVOS (videos, imágenes, etc) --}}
                                <div class="file-viewer">
                                    <iframe src="{{ asset('storage/'.$activity->file_path) }}" class="pdf-frame"></iframe>
                                </div>
                            @endif
                        @endif

                        {{-- JUEGOS EXTERNOS --}}
                        @if ($activity->game_url)
                            <div class="file-viewer">
                                <iframe
                                    src="{{ $activity->game_url }}"
                                    frameborder="0"
                                    allowfullscreen
                                    style="width:100%;height:500px;">
                                </iframe>
                            </div>
                        @endif

                    </section>
                @endforeach
            @endforeach

            @foreach ($topic->activities as $activity)
                <section class="content-panel" id="content-activity-{{ $activity->id }}" data-activity-type="{{ $activity->type }}">
                    @if($activity->show_title)
                        <h2>{{ $activity->title }}</h2>
                    @endif
                    <p>{{ $activity->description }}</p>

                    {{-- CUESTIONARIO --}}
                    @if ($activity->type === 'Cuestionario')
                        <div class="game-container cuestionario-container">
                            @php
                                // Soportar tanto formato antiguo (una pregunta) como nuevo (múltiples preguntas)
                                $questions = [];
                                if (isset($activity->content['question'])) {
                                    // Formato antiguo: una sola pregunta
                                    $questions = [[
                                        'question' => $activity->content['question'],
                                        'options' => $activity->content['options'] ?? []
                                    ]];
                                } elseif (isset($activity->content['questions'])) {
                                    // Formato nuevo: múltiples preguntas
                                    $questions = $activity->content['questions'];
                                }
                                $totalQuestions = count($questions);
                            @endphp

                            @if ($totalQuestions > 1)
                                {{-- NAVEGACIÓN PARA MÚLTIPLES PREGUNTAS --}}
                                <div class="exam-navigation">
                                    <button type="button" class="exam-nav-btn" id="prevQuizQuestion2-{{ $activity->id }}" disabled>
                                        ⬅ Anterior
                                    </button>
                                    <span class="question-counter" id="quiz-counter2-{{ $activity->id }}">
                                        Pregunta <span class="current">1</span> de <span class="total">{{ $totalQuestions }}</span>
                                    </span>
                                    <button type="button" class="exam-nav-btn" id="nextQuizQuestion2-{{ $activity->id }}">
                                        Siguiente ➡
                                    </button>
                                </div>
                            @endif

                            <form class="cuestionario-form" data-activity-id="{{ $activity->id }}" data-total="{{ $totalQuestions }}">
                                @csrf
                                @foreach ($questions as $qIndex => $question)
                                    <div class="question-item" data-question="{{ $qIndex }}" style="{{ $qIndex === 0 ? '' : 'display: none;' }}">
                                        <h3>{{ $qIndex + 1 }}. {{ $question['question'] }}</h3>
                                        <div class="options-container">
                                            @foreach ($question['options'] ?? [] as $optIndex => $option)
                                                <label class="option-label">
                                                    <input type="radio" name="question_{{ $qIndex }}" value="{{ $optIndex }}" required>
                                                    <span>{{ $option }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach

                                @if ($totalQuestions > 1)
                                    <button type="submit" class="btn-submit" id="submitQuiz2-{{ $activity->id }}" style="display: none;">
                                        Enviar Cuestionario
                                    </button>
                                @else
                                    <button type="submit" class="btn-submit">Enviar Respuesta</button>
                                @endif
                            </form>
                            <div class="result-message"></div>
                        </div>
                    @endif

                    {{-- EXAMEN --}}
                    @if ($activity->type === 'Examen')
                        <div class="game-container examen-container">
                            <div class="exam-navigation">
                                <button type="button" class="exam-nav-btn" id="prevQuestion-{{ $activity->id }}" disabled>
                                    ⬅ Anterior
                                </button>
                                <span class="question-counter" id="counter-{{ $activity->id }}">
                                    Pregunta <span class="current">1</span> de <span class="total">{{ count($activity->content['questions'] ?? []) }}</span>
                                </span>
                                <button type="button" class="exam-nav-btn" id="nextQuestion-{{ $activity->id }}">
                                    Siguiente ➡
                                </button>
                            </div>

                            <form class="examen-form" data-activity-id="{{ $activity->id }}" data-total="{{ count($activity->content['questions'] ?? []) }}">
                                @csrf
                                @foreach ($activity->content['questions'] ?? [] as $qIndex => $question)
                                    <div class="question-item" data-question="{{ $qIndex }}" style="{{ $qIndex === 0 ? '' : 'display: none;' }}">
                                        <h4>{{ $qIndex + 1 }}. {{ $question['question'] }}</h4>
                                        <div class="options-container">
                                            @foreach ($question['options'] ?? [] as $optIndex => $option)
                                                <label class="option-label">
                                                    <input type="radio" name="question_{{ $qIndex }}" value="{{ $optIndex }}" required>
                                                    <span>{{ $option }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                                <button type="submit" class="btn-submit" id="submitExam-{{ $activity->id }}" style="display: none;">
                                    Finalizar Examen
                                </button>
                            </form>
                            <div class="result-message"></div>
                        </div>
                    @endif

                    {{-- SOPA DE LETRAS --}}
                    @if ($activity->type === 'SopaDeLetras')
                        <div class="game-container sopa-container">
                            <div class="sopa-instructions">
                                <h4>📝 Instrucciones:</h4>
                                <ol>
                                    <li><strong>Primer clic:</strong> Selecciona la primera letra de la palabra</li>
                                    <li><strong>Segundo clic:</strong> Selecciona la última letra de la palabra</li>
                                    <li>Las palabras pueden estar en <strong>cualquier dirección</strong> (horizontal, vertical o diagonal)</li>
                                    <li>Si la palabra es correcta, se marcará en <strong style="color: #4CAF50;">verde</strong></li>
                                </ol>
                            </div>

                            <div class="sopa-game-area">
                                <div class="words-to-find">
                                    <h4>🎯 Palabras a encontrar:</h4>
                                    <ul id="word-list-{{ $activity->id }}">
                                        @foreach ($activity->content['words'] ?? [] as $word)
                                            <li data-word="{{ strtoupper(trim($word)) }}">
                                                <span class="word-text">{{ strtoupper($word) }}</span>
                                                <span class="word-checkmark">✓</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>

                                <div class="grid-wrapper">
                                    <div class="grid-container" id="grid-{{ $activity->id }}"
                                         data-activity-id="{{ $activity->id }}"
                                         data-words='@json(array_map(fn($w) => strtoupper(trim($w)), $activity->content['words'] ?? []))'
                                         data-size="{{ $activity->content['grid_size'] ?? 10 }}">
                                        <!-- La grilla se generará aquí con JavaScript -->
                                    </div>
                                </div>
                            </div>

                            <div class="result-message"></div>
                        </div>
                    @endif

                    {{-- AHORCADO --}}
                    @if ($activity->type === 'Ahorcado')
                        <div class="game-container ahorcado-container">
                            <div class="ahorcado-game" id="ahorcado-{{ $activity->id }}"
                                 data-activity-id="{{ $activity->id }}"
                                 data-word="{{ strtoupper($activity->content['word'] ?? '') }}"
                                 data-hint="{{ $activity->content['hint'] ?? '' }}"
                                 data-max-attempts="{{ $activity->content['max_attempts'] ?? 6 }}">

                                <div class="hangman-drawing" id="hangman-drawing-{{ $activity->id }}">
                                    <svg width="200" height="250" class="hangman-svg">
                                        <line x1="10" y1="230" x2="150" y2="230" stroke="#333" stroke-width="4"/>
                                        <line x1="50" y1="230" x2="50" y2="20" stroke="#333" stroke-width="4"/>
                                        <line x1="50" y1="20" x2="130" y2="20" stroke="#333" stroke-width="4"/>
                                        <line x1="130" y1="20" x2="130" y2="50" stroke="#333" stroke-width="4"/>

                                        <circle cx="130" cy="70" r="20" class="hangman-part" data-part="0" style="display:none"/>
                                        <line x1="130" y1="90" x2="130" y2="150" class="hangman-part" data-part="1" style="display:none"/>
                                        <line x1="130" y1="110" x2="100" y2="130" class="hangman-part" data-part="2" style="display:none"/>
                                        <line x1="130" y1="110" x2="160" y2="130" class="hangman-part" data-part="3" style="display:none"/>
                                        <line x1="130" y1="150" x2="110" y2="190" class="hangman-part" data-part="4" style="display:none"/>
                                        <line x1="130" y1="150" x2="150" y2="190" class="hangman-part" data-part="5" style="display:none"/>
                                    </svg>
                                </div>

                                <div class="ahorcado-info">
                                    <p class="hint-text"><strong>Pista:</strong> <span id="hint-{{ $activity->id }}"></span></p>
                                    <p class="attempts-text">Intentos restantes: <span id="attempts-{{ $activity->id }}"></span></p>
                                </div>

                                <div class="word-display" id="word-display-{{ $activity->id }}"></div>

                                <div class="keyboard" id="keyboard-{{ $activity->id }}"></div>

                                <div class="result-message"></div>
                            </div>
                        </div>
                    @endif

                    {{-- CRUCIGRAMA --}}
                    @if ($activity->type === 'Crucigrama')
                        <div class="game-container crucigrama-container">
                            <div class="crucigrama-game" id="crucigrama-grid-{{ $activity->id }}"
                                 data-activity-id="{{ $activity->id }}"
                                 data-words='@json($activity->content['words'] ?? [])'
                                 data-size="{{ $activity->content['grid_size'] ?? 10 }}">

                                <div class="crucigrama-layout">
                                    <div class="crucigrama-clues">
                                        <div class="clues-section">
                                            <h4>Horizontales</h4>
                                            <ul id="clues-horizontal-{{ $activity->id }}"></ul>
                                        </div>
                                        <div class="clues-section">
                                            <h4>Verticales</h4>
                                            <ul id="clues-vertical-{{ $activity->id }}"></ul>
                                        </div>
                                    </div>

                                    <div class="crucigrama-grid-wrapper">
                                        <div class="crucigrama-grid" id="crucigrama-grid-{{ $activity->id }}">
                                            <!-- La grilla se generará con JavaScript -->
                                        </div>
                                    </div>
                                </div>

                                <button class="btn-submit" onclick="checkCrucigramaCompletion({{ $activity->id }})">Verificar Crucigrama</button>
                                <div class="result-message"></div>
                            </div>
                        </div>
                    @endif

                    {{-- ARCHIVOS MULTIMEDIA --}}
                    @if ($activity->file_path)
                        @if (Str::endsWith($activity->file_path, '.pdf'))
                            {{-- VISOR PDF CON NAVEGACIÓN --}}
                            <div class="file-viewer">
                                <div class="exam-navigation" style="margin-bottom: 15px;">
                                    <button type="button" class="exam-nav-btn pdf-nav-btn" data-pdf-id="activity2-{{ $activity->id }}" data-action="prev" disabled>
                                        ⬅ Anterior
                                    </button>
                                    <span class="question-counter">
                                        Página <span class="pdf-current-page" data-pdf-id="activity2-{{ $activity->id }}">1</span> de <span class="pdf-total-pages" data-pdf-id="activity2-{{ $activity->id }}">...</span>
                                    </span>
                                    <button type="button" class="exam-nav-btn pdf-nav-btn" data-pdf-id="activity2-{{ $activity->id }}" data-action="next">
                                        Siguiente ➡
                                    </button>
                                </div>
                                <div style="overflow: auto; max-height: 800px; border: 1px solid #ddd; background: #f5f5f5;">
                                    <canvas id="pdf-canvas-activity2-{{ $activity->id }}"
                                            data-pdf-id="activity2-{{ $activity->id }}"
                                            data-pdf-url="{{ asset('storage/'.$activity->file_path) }}"
                                            style="display: block; margin: 0 auto;"></canvas>
                                </div>
                            </div>
                        @else
                            {{-- OTROS ARCHIVOS (videos, imágenes, etc) --}}
                            <div class="file-viewer">
                                <iframe src="{{ asset('storage/'.$activity->file_path) }}" class="pdf-frame"></iframe>
                            </div>
                        @endif
                    @endif

                    {{-- JUEGOS EXTERNOS --}}
                    @if ($activity->game_url)
                        <div class="file-viewer">
                            <iframe
                                src="{{ $activity->game_url }}"
                                frameborder="0"
                                allowfullscreen
                                style="width:100%;height:500px;">
                            </iframe>
                        </div>
                    @endif

                </section>
            @endforeach
        @endforeach

    {{-- ===== ACTIVIDADES INDEPENDIENTES ===== --}}
    @foreach ($independentActivities as $activity)
        <section class="content-panel" id="content-activity-{{ $activity->id }}" data-activity-type="{{ $activity->type }}">
            @if($activity->show_title ?? true)
                <h2>{{ $activity->title }}</h2>
            @endif

            {{-- CUESTIONARIO --}}
                        @if ($activity->type === 'Cuestionario')
                            <div class="game-container cuestionario-container">
                                @php
                                    // Soportar tanto formato antiguo (una pregunta) como nuevo (múltiples preguntas)
                                    $questions = [];
                                    if (isset($activity->content['question'])) {
                                        // Formato antiguo: una sola pregunta
                                        $questions = [[
                                            'question' => $activity->content['question'],
                                            'options' => $activity->content['options'] ?? []
                                        ]];
                                    } elseif (isset($activity->content['questions'])) {
                                        // Formato nuevo: múltiples preguntas
                                        $questions = $activity->content['questions'];
                                    }
                                    $totalQuestions = count($questions);
                                @endphp

                                @if ($totalQuestions > 1)
                                    {{-- NAVEGACIÓN PARA MÚLTIPLES PREGUNTAS --}}
                                    <div class="exam-navigation">
                                        <button type="button" class="exam-nav-btn" id="prevQuizQuestion-{{ $activity->id }}" disabled>
                                            ⬅ Anterior
                                        </button>
                                        <span class="question-counter" id="quiz-counter-{{ $activity->id }}">
                                            Pregunta <span class="current">1</span> de <span class="total">{{ $totalQuestions }}</span>
                                        </span>
                                        <button type="button" class="exam-nav-btn" id="nextQuizQuestion-{{ $activity->id }}">
                                            Siguiente ➡
                                        </button>
                                    </div>
                                @endif

                                <form class="cuestionario-form" data-activity-id="{{ $activity->id }}" data-total="{{ $totalQuestions }}">
                                    @csrf
                                    @foreach ($questions as $qIndex => $question)
                                        <div class="question-item" data-question="{{ $qIndex }}" style="{{ $qIndex === 0 ? '' : 'display: none;' }}">
                                            <h3>{{ $qIndex + 1 }}. {{ $question['question'] }}</h3>
                                            <div class="options-container">
                                                @foreach ($question['options'] ?? [] as $optIndex => $option)
                                                    <label class="option-label">
                                                        <input type="radio" name="question_{{ $qIndex }}" value="{{ $optIndex }}" required>
                                                        <span>{{ $option }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach

                                    @if ($totalQuestions > 1)
                                        <button type="submit" class="btn-submit" id="submitQuiz-{{ $activity->id }}" style="display: none;">
                                            Enviar Cuestionario
                                        </button>
                                    @else
                                        <button type="submit" class="btn-submit">Enviar Respuesta</button>
                                    @endif
                                </form>
                                <div class="result-message"></div>
                            </div>
                        @endif

            @if($activity->type === 'SopaDeLetras')
                <div class="game-container sopa-container">
                    <div class="sopa-instructions">
                        <h4>📝 Instrucciones:</h4>
                        <ol>
                            <li><strong>Primer clic:</strong> Selecciona la primera letra de la palabra</li>
                            <li><strong>Segundo clic:</strong> Selecciona la última letra de la palabra</li>
                            <li>Las palabras pueden estar en <strong>cualquier dirección</strong></li>
                            <li>Si la palabra es correcta, se marcará en <strong style="color: #4CAF50;">verde</strong></li>
                        </ol>
                    </div>

                    <div class="sopa-game-area">
                        <div class="words-to-find">
                            <h4>🎯 Palabras a encontrar:</h4>
                            <ul id="word-list-{{ $activity->id }}">
                                @foreach ($activity->content['words'] ?? [] as $word)
                                    <li data-word="{{ strtoupper(trim($word)) }}">
                                        <span class="word-text">{{ strtoupper($word) }}</span>
                                        <span class="word-checkmark">✓</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="grid-wrapper">
                            <div class="grid-container" id="grid-{{ $activity->id }}"
                                 data-activity-id="{{ $activity->id }}"
                                 data-words='@json(array_map(fn($w) => strtoupper(trim($w)), $activity->content['words'] ?? []))'
                                 data-size="{{ $activity->content['grid_size'] ?? 10 }}">
                            </div>
                        </div>
                    </div>

                    <div class="result-message"></div>
                </div>
            @endif

            @if($activity->type === 'Ahorcado')
                <div class="game-container ahorcado-container">
                    <div class="ahorcado-game" id="ahorcado-{{ $activity->id }}"
                         data-activity-id="{{ $activity->id }}"
                         data-word="{{ strtoupper($activity->content['word'] ?? '') }}"
                         data-hint="{{ $activity->content['hint'] ?? '' }}"
                         data-max-attempts="{{ $activity->content['max_attempts'] ?? 6 }}">

                        <div class="hangman-drawing" id="hangman-drawing-{{ $activity->id }}">
                            <svg width="200" height="250" class="hangman-svg">
                                <line x1="10" y1="230" x2="150" y2="230" stroke="#333" stroke-width="4"/>
                                <line x1="50" y1="230" x2="50" y2="20" stroke="#333" stroke-width="4"/>
                                <line x1="50" y1="20" x2="130" y2="20" stroke="#333" stroke-width="4"/>
                                <line x1="130" y1="20" x2="130" y2="50" stroke="#333" stroke-width="4"/>
                                <circle cx="130" cy="70" r="20" class="hangman-part" data-part="0" style="display:none"/>
                                <line x1="130" y1="90" x2="130" y2="150" class="hangman-part" data-part="1" style="display:none"/>
                                <line x1="130" y1="110" x2="100" y2="130" class="hangman-part" data-part="2" style="display:none"/>
                                <line x1="130" y1="110" x2="160" y2="130" class="hangman-part" data-part="3" style="display:none"/>
                                <line x1="130" y1="150" x2="110" y2="190" class="hangman-part" data-part="4" style="display:none"/>
                                <line x1="130" y1="150" x2="150" y2="190" class="hangman-part" data-part="5" style="display:none"/>
                            </svg>
                        </div>

                        <div class="ahorcado-info">
                            <p class="hint-text"><strong>Pista:</strong> <span id="hint-{{ $activity->id }}"></span></p>
                            <p class="attempts-text">Intentos restantes: <span id="attempts-{{ $activity->id }}"></span></p>
                        </div>

                        <div class="word-display" id="word-display-{{ $activity->id }}"></div>
                        <div class="keyboard" id="keyboard-{{ $activity->id }}"></div>
                        <div class="result-message"></div>
                    </div>
                </div>
            @endif

            {{-- CRUCIGRAMA --}}
                        @if ($activity->type === 'Crucigrama')
                            <div class="game-container crucigrama-container">
                                <div class="crucigrama-game" id="crucigrama-{{ $activity->id }}"
                                     data-activity-id="{{ $activity->id }}"
                                     data-words='@json($activity->content['words'] ?? [])'
                                     data-size="{{ $activity->content['grid_size'] ?? 10 }}">

                                    <div class="crucigrama-layout">
                                        <div class="crucigrama-clues">
                                            <div class="clues-section">
                                                <h4>Horizontales</h4>
                                                <ul id="clues-horizontal-{{ $activity->id }}"></ul>
                                            </div>
                                            <div class="clues-section">
                                                <h4>Verticales</h4>
                                                <ul id="clues-vertical-{{ $activity->id }}"></ul>
                                            </div>
                                        </div>

                                        <div class="crucigrama-grid-wrapper">
                                            <div class="crucigrama-grid" id="crucigrama-grid-{{ $activity->id }}">
                                                <!-- La grilla se generará con JavaScript -->
                                            </div>
                                        </div>
                                    </div>

                                    <button class="btn-submit" onclick="checkCrucigramaCompletion({{ $activity->id }})">Verificar Crucigrama</button>
                                    <div class="result-message"></div>
                                </div>
                            </div>
                        @endif

            {{-- EXAMEN --}}
                        @if ($activity->type === 'Examen')
                            <div class="game-container examen-container">
                                <div class="exam-navigation">
                                    <button type="button" class="exam-nav-btn" id="prevQuestion-{{ $activity->id }}" disabled>
                                        ⬅ Anterior
                                    </button>
                                    <span class="question-counter" id="counter-{{ $activity->id }}">
                                        Pregunta <span class="current">1</span> de <span class="total">{{ count($activity->content['questions'] ?? []) }}</span>
                                    </span>
                                    <button type="button" class="exam-nav-btn" id="nextQuestion-{{ $activity->id }}">
                                        Siguiente ➡
                                    </button>
                                </div>

                                <form class="examen-form" data-activity-id="{{ $activity->id }}" data-total="{{ count($activity->content['questions'] ?? []) }}">
                                    @csrf
                                    @foreach ($activity->content['questions'] ?? [] as $qIndex => $question)
                                        <div class="question-item" data-question="{{ $qIndex }}" style="{{ $qIndex === 0 ? '' : 'display: none;' }}">
                                            <h4>{{ $qIndex + 1 }}. {{ $question['question'] }}</h4>
                                            <div class="options-container">
                                                @foreach ($question['options'] ?? [] as $optIndex => $option)
                                                    <label class="option-label">
                                                        <input type="radio" name="question_{{ $qIndex }}" value="{{ $optIndex }}" required>
                                                        <span>{{ $option }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                    <button type="submit" class="btn-submit" id="submitExam-{{ $activity->id }}" style="display: none;">
                                        Finalizar Examen
                                    </button>
                                </form>
                                <div class="result-message"></div>
                            </div>
                        @endif

        </section>
    @endforeach

    {{-- ========== EXAMEN FINAL ========== --}}
@if($finalExamActivity)
<section class="content-panel" id="content-final-exam" style="display: none;">
    @if($progress >= 0)
        <h2>{{ $finalExamActivity->title }}</h2>
        <p>{{ $finalExamActivity->description }}</p>
        @if($finalExamData)
            {{-- Ya completó el examen --}}
            <div style="background: #d4edda; border: 2px solid #28a745; border-radius: 10px; padding: 20px; text-align: center;">
                <h3 style="color: #155724; margin: 0 0 10px 0;">✅ ¡Examen Completado!</h3>
                <p style="margin: 0; font-size: 1.1em;">Calificación: <strong>{{ $finalExamData->score }}%</strong></p>
                <p style="margin: 5px 0 0 0; color: #666;">Completado el {{ $finalExamData->created_at->format('d/m/Y H:i') }}</p>
                @include('layouts.Cursos.partials.examen_respuestas', ['examen' => $finalExamActivity, 'resultado' => $finalExamData])
            </div>
        @else
            {{-- Aún no lo completa --}}
            <div class="game-container">
                {{-- EXAMEN --}}
                    @if($finalExamActivity && strtolower($finalExamActivity->type) === 'examen')
                        <div class="game-container examen-container">
                            <div class="exam-navigation">
                                <button type="button" class="exam-nav-btn" id="prevQuestion-{{ $finalExamActivity->id }}" disabled>
                                    ⬅ Anterior
                                </button>
                                <span class="question-counter" id="counter-{{ $finalExamActivity->id }}">
                                    Pregunta <span class="current">1</span> de <span class="total">{{ count($finalExamActivity->content['questions'] ?? []) }}</span>
                                </span>
                                <button type="button" class="exam-nav-btn" id="nextQuestion-{{ $finalExamActivity->id }}">
                                    Siguiente ➡
                                </button>
                            </div>

                            <form class="examen-form" data-activity-id="{{ $finalExamActivity->id }}" data-total="{{ count($finalExamActivity->content['questions'] ?? []) }}">
                                @csrf
                                @foreach ($finalExamActivity->content['questions'] ?? [] as $qIndex => $question)
                                    <div class="question-item" data-question="{{ $qIndex }}" style="{{ $qIndex === 0 ? '' : 'display: none;' }}">
                                        <h4>{{ $qIndex + 1 }}. {{ $question['question'] }}</h4>
                                        <div class="options-container">
                                            @foreach ($question['options'] ?? [] as $optIndex => $option)
                                                <label class="option-label">
                                                    <input type="radio" name="question_{{ $qIndex }}" value="{{ $optIndex }}" required>
                                                    <span>{{ $option }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                                <button type="submit" class="btn-submit" id="submitExam-{{ $finalExamActivity->id }}" style="display: none;">
                                    Finalizar Examen
                                </button>
                            </form>
                            <div class="result-message"></div>
                        </div>
                    @endif
            </div>
        @endif
    @else
        {{-- Curso no completado --}}
        <div style="background: #f8d7da; border: 2px solid #dc3545; border-radius: 10px; padding: 40px; text-align: center;">
            <h2 style="color: #721c24; margin: 0 0 15px 0;">🔒 Examen Final Bloqueado</h2>
            <p style="font-size: 1.2em; margin: 0 0 20px 0;">Debes completar el curso para desbloquear el examen final.</p>
            <div style="background: white; border-radius: 10px; padding: 15px; max-width: 400px; margin: 0 auto;">
                <div style="background: #e9ecef; border-radius: 10px; height: 30px; overflow: hidden;">
                    <div style="background: linear-gradient(90deg, #667eea 0%, #764ba2 100%); height: 100%; width: {{ $progress }}%; transition: width 0.3s;"></div>
                </div>
                <p style="margin: 10px 0 0 0; color: #666; font-weight: bold;">{{ round($progress) }}% completado</p>
            </div>
        </div>
    @endif
</section>
@endif



    </main>

</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<script src="https://unpkg.com/html5-qrcode"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>

<script>
let selectedSessionData = {
    id: null,
    date: null,
    start: null,
    end: null,
    active: false
};

let cameraStream = null;
let scanning = false;

// Si se llega desde el botón gris "Asistencia" de Horarios (?session=ID), abre ese horario automáticamente
document.addEventListener('DOMContentLoaded', function () {
    const sessionId = new URLSearchParams(window.location.search).get('session');
    if (!sessionId) return;
    const item = document.querySelector('.course-session-item[data-session-id="' + sessionId + '"]');
    if (item) {
        item.click();
        item.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
});

function showSessionTable(sessionId, sessionDate, startTime, endTime, isActive) {
    const source = document.getElementById('session-table-data-' + sessionId);
    const container = document.getElementById('session-table-container');

    const btnPdf = document.getElementById('btn-download-session-pdf');
    const btnQr = document.getElementById('btn-scan-qr');

    if (!source || !container) return;

    container.innerHTML = source.innerHTML;

    selectedSessionData = {
        id: sessionId,
        date: sessionDate,
        start: startTime,
        end: endTime,
        active: Number(isActive) === 1
    };

    if (btnPdf) {
        btnPdf.href = `/groups/${sessionId}/export-pdf`;
        btnPdf.style.display = 'inline-flex';
    }

    if (btnQr) {
        btnQr.style.display = 'inline-flex';
    }
}

// Aviso dentro de la página (sin alert del navegador), para el escáner QR
function avisoQR(mensaje) {
    let box = document.getElementById('aviso-qr');
    if (!box) {
        box = document.createElement('div');
        box.id = 'aviso-qr';
        box.setAttribute('role', 'status');
        box.style.cssText = 'position:fixed; top:24px; left:50%; transform:translateX(-50%); z-index:3000; max-width:min(520px, calc(100vw - 32px)); padding:14px 20px; border-radius:10px; color:#fff; font-weight:600; box-shadow:0 10px 30px rgba(13,34,64,.3); white-space:pre-line; text-align:center; transition:opacity .25s;';
        document.body.appendChild(box);
    }
    const ok = /^Asistencia registrada/.test(mensaje);
    box.style.background = ok ? '#1e8449' : '#dc3545';
    box.textContent = (ok ? '✔ ' : '⚠ ') + mensaje;
    box.style.opacity = '1';
    box.style.display = 'block';
    clearTimeout(box._t);
    box._t = setTimeout(() => { box.style.opacity = '0'; setTimeout(() => { box.style.display = 'none'; }, 260); }, 3500);
}

function abrirModalQR() {
    const qrModal = document.getElementById('qrModal');

    if (!selectedSessionData.id) {
        avisoQR('Selecciona primero un horario.');
        return;
    }

    if (!qrModal) {
        avisoQR('No se encontró el modal QR.');
        return;
    }

    const modal = new bootstrap.Modal(qrModal);
    modal.show();
}

function extraerRFC(valorQR) {
    return String(valorQR || '')
        .trim()
        .toUpperCase()
        .replace('RFC:', '')
        .replace(/[^A-Z0-9Ñ&]/g, '');
}

async function validarAsistenciaPorRFC(valorQR) {
    const rfc = extraerRFC(valorQR);

    if (!rfc) {
        avisoQR('QR inválido. No contiene RFC.');
        return false;
    }

    if (!selectedSessionData.id) {
        avisoQR('Selecciona primero un horario.');
        return false;
    }

    if (!selectedSessionData.active) {
        avisoQR('No cumple: este horario no está activo.');
        return false;
    }

    const ahora = new Date();
    const fechaHoy = ahora.toLocaleDateString('en-CA');

    if (fechaHoy !== selectedSessionData.date) {
        avisoQR('No cumple: este horario no corresponde a la fecha de hoy.');
        return false;
    }

    // Se puede registrar desde 30 min antes hasta 30 min después de la hora de inicio
    const inicio = new Date(`${selectedSessionData.date}T${selectedSessionData.start}`);
    const TOLERANCIA_MIN = 30;
    const abre = new Date(inicio.getTime() - TOLERANCIA_MIN * 60000);
    const cierra = new Date(inicio.getTime() + TOLERANCIA_MIN * 60000);
    const hhmm = (d) => String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');

    if (ahora < abre) {
        avisoQR(`No cumple: la asistencia se abre a las ${hhmm(abre)} (30 minutos antes del inicio).`);
        return false;
    }

    if (ahora > cierra) {
        avisoQR(`No cumple: el registro de asistencia cerró a las ${hhmm(cierra)} (30 minutos después del inicio).`);
        return false;
    }

    const fila = document.querySelector(
        `#session-table-container tr[data-rfc="${rfc}"]`
    );

    if (!fila) {
        avisoQR('No cumple: el RFC no está en la lista de este horario.');
        return false;
    }

    const badge = fila.querySelector('.attendance-badge');

    if (badge && badge.classList.contains('present')) {
        avisoQR('Este RFC ya tiene asistencia registrada.');
        return false;
    }

    try {
        const response = await fetch(`/sessions/${selectedSessionData.id}/attendance/qr`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                rfc: rfc
            })
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            avisoQR(data.message || 'No se pudo guardar la asistencia.');
            return false;
        }

        if (badge) {
            badge.textContent = 'Asistió';
            badge.classList.remove('pending');
            badge.classList.add('present');
        }

        // Mostrar fecha y hora del escaneo en la lista
        const timeCell = fila.querySelector('.attendance-time');
        if (timeCell) {
            timeCell.textContent = data.attended_full || ((data.attended_date || '') + ' ' + (data.attended_at || '')).trim();
            timeCell.style.display = 'block';
        }

        fila.classList.add('attendance-row-present');

        avisoQR('Asistencia registrada correctamente.');
        return true;

    } catch (error) {
        console.error('Error al guardar asistencia:', error);
        avisoQR('Error al guardar la asistencia.');
        return false;
    }
}

function cerrarCamara() {
    scanning = false;

    if (cameraStream) {
        cameraStream.getTracks().forEach(track => track.stop());
        cameraStream = null;
    }

    const video = document.getElementById('camera-preview');

    if (video) {
        video.srcObject = null;
    }
}

function cerrarCamaraYModal() {
    cerrarCamara();

    const qrModal = document.getElementById('qrModal');

    if (qrModal) {
        const modal = bootstrap.Modal.getInstance(qrModal);

        if (modal) {
            modal.hide();
        }
    }
}

document.addEventListener("DOMContentLoaded", function () {
    const qrModal = document.getElementById('qrModal');

    if (!qrModal) return;

    qrModal.addEventListener('shown.bs.modal', async function () {
        const video = document.getElementById('camera-preview');

        if (!video) {
            avisoQR('No se encontró el video de cámara.');
            return;
        }

        if (typeof jsQR === 'undefined') {
            avisoQR('No se cargó la librería jsQR.');
            return;
        }

        try {
            cameraStream = await navigator.mediaDevices.getUserMedia({
                video: true,
                audio: false
            });

            video.srcObject = cameraStream;
            await video.play();

            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d', {
                willReadFrequently: true
            });

            scanning = true;

            async function scanLoop() {
                if (!scanning) return;

                if (video.readyState === video.HAVE_ENOUGH_DATA) {
                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;

                    context.drawImage(video, 0, 0, canvas.width, canvas.height);

                    const imageData = context.getImageData(
                        0,
                        0,
                        canvas.width,
                        canvas.height
                    );

                    const code = jsQR(
                        imageData.data,
                        imageData.width,
                        imageData.height
                    );

                    if (code && code.data) {
                        scanning = false;

                        const registrado = await validarAsistenciaPorRFC(code.data);

                        if (registrado) {
                            cerrarCamaraYModal();
                            return;
                        }

                        // Pausa para que se lea el aviso antes de volver a escanear
                        setTimeout(() => {
                            scanning = true;
                            requestAnimationFrame(scanLoop);
                        }, 2500);

                        return;
                    }
                }

                requestAnimationFrame(scanLoop);
            }

            scanLoop();

        } catch (error) {
            console.error("ERROR CÁMARA:", error);

            avisoQR(
                "Error cámara:\n" +
                error.name + "\n" +
                error.message
            );
        }
    });

    qrModal.addEventListener('hidden.bs.modal', function () {
        cerrarCamara();
    });
});
</script>
{{-- ========== FUNCIONES DE LA TORTUGUITA ========== --}}
<script>
function showTurtle() {
    let turtle = document.getElementById('turtle-mascot');

    const turtleVideo = window.currentTurtleIndex === 0
        ? "{{ asset('videos/tortuguita-hablando.webm') }}"      
        : "{{ asset('videos/tortuguita1-hablando.webm') }}";    

    if (!turtle) {
        turtle = document.createElement('div');
        turtle.id = 'turtle-mascot';
        turtle.className = 'turtle-container';
        turtle.innerHTML = `
            <div class="turtle-wrapper">
                <video autoplay loop muted playsinline class="turtle-video" style="width: 160px;">
                    <source src="${turtleVideo}" type="video/webm">
                </video>
            </div>
        `;
        document.body.appendChild(turtle);
    } else {
        const video = turtle.querySelector('.turtle-video source');
        if (video) {
            video.src = turtleVideo;
            turtle.querySelector('.turtle-video').load();
        }
    }
    turtle.classList.add('active');
    turtle.querySelector('.turtle-video')?.play();
}


// NUEVA FUNCIÓN: Mostrar tortuguita SILENCIOSA específica durante videos
function showTurtleWithVoice(voiceIndex) {
    let turtle = document.getElementById('turtle-mascot');

    const turtleVideo = voiceIndex === 0
        ? "{{ asset('videos/tortuguita-hablando.webm') }}"      // MASCULINA
        : "{{ asset('videos/tortuguita1-hablando.webm') }}";    // FEMENINA

    if (!turtle) {
        turtle = document.createElement('div');
        turtle.id = 'turtle-mascot';
        turtle.className = 'turtle-container';
        
        turtle.innerHTML = `
            <div class="turtle-wrapper">
                <video autoplay loop muted playsinline class="turtle-video" style="width: 160px;">
                    <source src="${turtleVideo}" type="video/webm">
                </video>
            </div>
        `;
        document.body.appendChild(turtle);
    } else {
        const videoSource = turtle.querySelector('.turtle-video source');
        if (videoSource) {
            videoSource.src = turtleVideo;
            turtle.querySelector('.turtle-video').load();
        }
    }

    turtle.classList.add('active');
    turtle.querySelector('.turtle-video')?.play();
}

function hideTurtle() {
    const turtle = document.getElementById('turtle-mascot');
    if (turtle) {
        turtle.classList.remove('active');

        const video = turtle.querySelector('.turtle-video');
        if (video) {
            video.pause();
        }
    }
}

async function readPdf(url) {
    const speakBtn = document.getElementById('btnSpeak');

    try {
        window.isReading = true;
        if (speakBtn) {
            speakBtn.textContent = '⏸ Detener';
            speakBtn.style.background = '#ff5252';
        }

        const loadingTask = pdfjsLib.getDocument(url);
        const pdf = await loadingTask.promise;

        let fullText = '';

        for (let i = 1; i <= pdf.numPages; i++) {
            const page = await pdf.getPage(i);
            const content = await page.getTextContent();
            const strings = content.items.map(item => item.str).join(' ');
            fullText += strings + ' ';
        }

        fullText = fullText.replace(/\s+/g, ' ').trim();

        // AQUÍ SE HABÍA BORRADO EL NOMBRE DE LA FUNCIÓN, YA ESTÁ ARREGLADO
        speakWithElevenLabs(
            fullText.substring(0, 5000),
            () => showTurtle(),
            () => {
                hideTurtle();
                window.isReading = false;
                if (speakBtn) {
                    speakBtn.textContent = '🔊 Leer';
                    speakBtn.style.background = '';
                }
            }
        );

    } catch (error) { // AQUÍ HABÍA UN TEXTO RARO, YA ESTÁ CORREGIDO
        console.error(error);
        hideTurtle();
        window.isReading = false;
        if (speakBtn) {
            speakBtn.textContent = '🔊 Leer';
            speakBtn.style.background = '';
        }
        speak('No se pudo leer el PDF.');
    }
}

</script>

<script>
// ¿El panel abierto es una actividad o el examen final? (esos no se narran)
window.esPanelActividad = (panel) => !!panel && (panel.id.startsWith('content-activity-') || panel.id === 'content-final-exam');

document.addEventListener('DOMContentLoaded', () => {

    const btn = document.getElementById('btnSpeak');
    if(!btn) return;

    btn.addEventListener('click', async () => {
        if (window.isReading) {
            window.speechSynthesis.cancel();
            if (window.currentAudio) {
                window.currentAudio.pause();
                window.currentAudio = null;
            }
            hideTurtle();
            window.isReading = false;
            btn.textContent = '🔊 Leer';
            btn.style.background = '';
            return;
        }

        const panel = document.querySelector('.content-panel:not([style*="display: none"])');
        if (!panel) {
            alert('No hay contenido visible');
            return;
        }
        // Las actividades y el examen final no se narran
        if (window.esPanelActividad(panel)) {
            alert('Las actividades no se narran.');
            return;
        }

        const iframes = panel.querySelectorAll('iframe');
        console.log('🔍 Iframes encontrados:', iframes.length);

        for (let iframe of iframes) {
            console.log('📄 Revisando iframe:', iframe.src);
            if (iframe.src && iframe.src.toLowerCase().includes('.pdf')) {
                console.log('✅ PDF encontrado, leyendo...');
                readPdf(iframe.src);
                return;
            }
        }

        let text = panel.innerText.replace(/\s+/g, ' ').trim();

        if (!text || text.length < 10) {
            alert('No hay suficiente texto para leer');
            return;
        }

        speak(text);
    });

});

function speak(text) {
    const speakBtn = document.getElementById('btnSpeak');

    window.isReading = true;
    if (speakBtn) {
        speakBtn.textContent = '⏸ Detener';
        speakBtn.style.background = '#ff5252';
    }

    speakWithElevenLabs(
        text,
        () => showTurtle(),
        () => {
            hideTurtle();
            window.isReading = false;
            if (speakBtn) {
                speakBtn.textContent = '🔊 Leer';
                speakBtn.style.background = '';
            }
        }
    );
}
</script>

<script>
// ====== CONFIGURACIÓN ELEVENLABS (VOCES CLONADAS TOBI Y MELY) ======
window.isReading = false;
window.currentTurtleIndex = 0; // Compatibilidad con segmentos antiguos Toby/Meli
window.currentAudio = null;
window.currentNarratorIndex = 0;
window.currentNarrationPanelId = null;

function fallbackBrowserSpeech(text, onStart, onEnd) {
    window.speechSynthesis.cancel();
    const utterance = new SpeechSynthesisUtterance(text.substring(0, 5000));
    utterance.lang = 'es-MX';
    utterance.rate = 0.95;
    utterance.onstart = () => { if (onStart) onStart(); };
    utterance.onend = () => { if (onEnd) onEnd(); };
    utterance.onerror = () => { if (onEnd) onEnd(); };
    window.speechSynthesis.speak(utterance);
}

function getNarrationSettings(panel = null, isSlideAdvance = false) {
    const activePanel = panel || document.querySelector('.content-panel:not([style*="display: none"])');
    if (!activePanel) return { panel: null, instructor: 'none', voice: 'none', instructorIndex: 0 };

    const safeList = (raw, fallback) => {
        try {
            const parsed = JSON.parse(raw || '[]');
            return Array.isArray(parsed) && parsed.length ? parsed.map(value => String(value).trim().toLowerCase()) : fallback;
        } catch (_) {
            return fallback;
        }
    };

    // Compatibilidad con registros antiguos que no tengan listas JSON.
    const legacyShowTurtle = activePanel.dataset.showTurtle === '1';
    const legacyModeRaw = activePanel.dataset.turtleVoice;
    const legacyMode = legacyModeRaw === undefined || legacyModeRaw === '' ? 2 : parseInt(legacyModeRaw, 10);
    const legacyIndex = legacyMode === 1 ? 1 : 0;
    const legacyInstructor = legacyShowTurtle ? (legacyIndex === 1 ? 'meli' : 'toby') : 'none';
    let fallbackInstructors = activePanel.dataset.instructor
        ? [String(activePanel.dataset.instructor).trim().toLowerCase()]
        : (legacyShowTurtle && legacyMode === 2 ? ['toby', 'meli'] : [legacyInstructor]);
    let fallbackVoices = activePanel.dataset.voice
        ? [String(activePanel.dataset.voice).trim().toLowerCase()]
        : (legacyMode === 2 ? ['toby', 'meli'] : [legacyIndex === 1 ? 'meli' : 'toby']);

    const instructors = safeList(activePanel.dataset.instructors, fallbackInstructors);
    const voices = safeList(activePanel.dataset.voices, fallbackVoices);
    const panelKey = activePanel.id || 'active-panel';
    const rotationCount = Math.max(instructors.length, voices.length, 1);

    // Al entrar a otro tema/subtema se comienza desde la primera selección.
    if (window.currentNarrationPanelId !== panelKey) {
        window.currentNarrationPanelId = panelKey;
        window.currentNarratorIndex = 0;
    } else if (isSlideAdvance && rotationCount > 1) {
        window.currentNarratorIndex = (Number(window.currentNarratorIndex || 0) + 1) % rotationCount;
    }

    const index = rotationCount > 1
        ? Number(window.currentNarratorIndex || 0) % rotationCount
        : 0;
    // Cada lista recorre su propio ciclo; pueden tener cantidades diferentes.
    const instructorIndex = index % instructors.length;
    const voiceIndex = index % voices.length;
    let instructor = instructors[instructorIndex] || 'none';
    let voice = voices[voiceIndex] || 'none';

    const allowedInstructors = ['toby', 'meli', 'instructor_male', 'instructor_female', 'none'];
    const allowedVoices = ['toby', 'meli', 'male', 'female', 'none'];
    if (!allowedInstructors.includes(instructor)) instructor = 'none';
    if (!allowedVoices.includes(voice)) voice = 'none';

    // “Sin voz” debe ser silencio real y nunca mostrar personaje.
    if (voice === 'none') instructor = 'none';

    return {
        panel: activePanel,
        instructor,
        voice,
        instructorIndex,
        instructors,
        voices
    };
}
function resolveTurtleVoice(panel, isSlideAdvance = false) {
    // Se conserva el nombre de esta función porque el flujo PDF la utiliza al cambiar diapositiva.
    return getNarrationSettings(panel, isSlideAdvance).voice;
}

const INSTRUCTOR_VIDEO_ASSETS = {
    toby: {
        waiting: @json(asset('videos/tortuguita-hablando.webm')),
        speaking: @json(asset('videos/tortuguita-hablando.webm'))
    },
    meli: {
        waiting: @json(asset('videos/tortuguita1-hablando.webm')),
        speaking: @json(asset('videos/tortuguita1-hablando.webm'))
    },
    instructor_male: {
        waiting: @json(asset('videos/instructors/instructor_masculino_espera.webm')),
        speaking: @json(asset('videos/instructors/instructor_masculino_explicacion.webm')),
        poster: @json(asset('images/instructors/instructor_masculino.png'))
    },
    instructor_female: {
        waiting: @json(asset('videos/instructors/instructor_femenino_espera.webm')),
        speaking: @json(asset('videos/instructors/instructor_femenino_explicacion.webm')),
        poster: @json(asset('images/instructors/instructor_femenino.png'))
    }
};

// Precarga los videos de los personajes para que el cambio entre ellos sea inmediato
if (!window.umiPersonajesPrecargados) {
    window.umiPersonajesPrecargados = true;
    const precargar = () => Object.values(INSTRUCTOR_VIDEO_ASSETS).forEach((a) => {
        [...new Set([a.waiting, a.speaking])].forEach((url) => fetch(url).catch(() => {}));
    });
    if (document.readyState === 'complete') precargar();
    else window.addEventListener('load', precargar, { once: true });
}

function renderInstructorCharacter(state = 'speaking') {
    const settings = getNarrationSettings();
    const instructor = settings.instructor;

    if (instructor === 'none' || !INSTRUCTOR_VIDEO_ASSETS[instructor]) {
        hideTurtle();
        return;
    }

    const sourceUrl = INSTRUCTOR_VIDEO_ASSETS[instructor][state] || INSTRUCTOR_VIDEO_ASSETS[instructor].speaking;
    const isHumanInstructor = instructor === 'instructor_male' || instructor === 'instructor_female';
    // Los personajes humanos usan un tamaño intermedio, visible sin dominar el contenido.
    // El ancho queda automático para conservar las proporciones originales.
    const humanDisplayHeight = 220;
    const humanDisplayMaxWidth = 160;
    const turtleDisplayWidth = 160;
    let character = document.getElementById('turtle-mascot');

    if (!character) {
        character = document.createElement('div');
        character.id = 'turtle-mascot';
        character.className = 'turtle-container';
        // Posición inicial dentro del área visible de UMI; el usuario podrá moverlo después.
        character.style.setProperty('position', 'fixed', 'important');
        character.style.setProperty('right', '24px', 'important');
        character.style.setProperty('bottom', '24px', 'important');
        character.style.setProperty('left', 'auto', 'important');
        character.style.setProperty('top', 'auto', 'important');
        const posterUrl = INSTRUCTOR_VIDEO_ASSETS[instructor].poster || '';
        character.innerHTML = `
            <div class="turtle-wrapper">
                <video autoplay loop muted playsinline class="turtle-video" poster="${posterUrl}" aria-label="Instructor animado UMI" style="${isHumanInstructor ? `height: ${humanDisplayHeight}px; width: auto; max-width: ${humanDisplayMaxWidth}px; max-height: ${humanDisplayHeight}px;` : `width: ${turtleDisplayWidth}px; max-height: 42vh;` } object-fit: contain; background: transparent;">
                    <source src="${sourceUrl}" type="video/webm">
                </video>
            </div>
        `;
        document.body.appendChild(character);
    } else {
        const video = character.querySelector('.turtle-video');
        const source = video?.querySelector('source');
        if (video && source && source.src !== new URL(sourceUrl, window.location.href).href) {
            source.src = sourceUrl;
            video.load();
        }
        if (video) {
            if (isHumanInstructor) {
                video.style.width = 'auto';
                video.style.height = `${humanDisplayHeight}px`;
                video.style.maxWidth = `${humanDisplayMaxWidth}px`;
                video.style.maxHeight = `${humanDisplayHeight}px`;
            } else {
                video.style.width = `${turtleDisplayWidth}px`;
                video.style.height = 'auto';
                video.style.maxWidth = 'none';
                video.style.maxHeight = '42vh';
            }
            video.style.objectFit = 'contain';
            const posterUrl = INSTRUCTOR_VIDEO_ASSETS[instructor].poster || '';
            if (posterUrl) video.poster = posterUrl;
        }
    }

    character.dataset.instructor = instructor;
    character.classList.add('active');
    character.classList.toggle('speaking', state === 'speaking');

    const video = character.querySelector('.turtle-video');

    // Alinea el personaje completo dentro de la esquina inferior derecha al aparecer.
    // Después de que el usuario lo arrastra, su posición se conserva durante la sesión.
    if (character.dataset.umiPositionInitialized !== '1') {
        character.dataset.umiPositionInitialized = '1';
        const placeInstructorInsideViewport = () => {
            if (!character.isConnected || character.dataset.umiUserMoved === '1') return;
            const rect = character.getBoundingClientRect();
            const elementWidth = rect.width || width;
            const elementHeight = rect.height || (isHumanInstructor ? humanDisplayHeight : Math.min(window.innerHeight * 0.42, 160));
            const margin = 20;
            const maxLeft = Math.max(margin, window.innerWidth - elementWidth - margin);
            const maxTop = Math.max(margin, window.innerHeight - elementHeight - margin);
            character.style.setProperty('left', `${maxLeft}px`, 'important');
            character.style.setProperty('top', `${maxTop}px`, 'important');
            character.style.setProperty('right', 'auto', 'important');
            character.style.setProperty('bottom', 'auto', 'important');
        };
        requestAnimationFrame(placeInstructorInsideViewport);
        if (video && video.readyState < 1) {
            video.addEventListener('loadedmetadata', placeInstructorInsideViewport, { once: true });
        }
    }

    if (video) {
        video.loop = true;
        video.muted = true;
        video.playsInline = true;
        // El reposo usa un clip casi estático con un balanceo CSS discreto;
        // el clip de explicación contiene gestos y cambios de boca.
        video.playbackRate = isHumanInstructor ? (state === 'speaking' ? 0.92 : 1.0) : 0.93;
        video.style.animation = (isHumanInstructor && state === 'waiting') ? 'umi-instructor-idle 3.2s ease-in-out infinite' : 'none';
        video.play().catch(error => console.warn('No se pudo iniciar la animación del instructor:', error));
    }
}

function showTurtleWaiting() {
    renderInstructorCharacter('waiting');
}

function showTurtle() {
    renderInstructorCharacter('speaking');
}

function showTurtleWithVoice(voiceIndex) {
    const activePanel = document.querySelector('.content-panel:not([style*="display: none"])');
    const settings = getNarrationSettings(activePanel, false);
    // Para configuraciones nuevas manda el personaje guardado, no el selector antiguo de segmentos.
    if (activePanel && (activePanel.dataset.instructors || activePanel.dataset.instructor || activePanel.dataset.voices || activePanel.dataset.voice)) {
        if (settings.voice === 'none' || settings.instructor === 'none') {
            hideTurtle();
            return;
        }
        renderInstructorCharacter('speaking');
        return;
    }
    // Compatibilidad para contenido antiguo basado en segmentos Toby/Meli.
    if (activePanel && activePanel.dataset.showTurtle === '1') {
        window.currentTurtleIndex = Number(voiceIndex) === 1 ? 1 : 0;
    }
    renderInstructorCharacter('speaking');
}

function hideTurtle() {
    stopInstructorAudioReactiveMotion();
    const character = document.getElementById('turtle-mascot');
    if (character) {
        character.classList.remove('active', 'speaking');
        const video = character.querySelector('.turtle-video');
        if (video) video.pause();
    }
}

function stopInstructorAudioReactiveMotion() {
    if (typeof window.currentLipSyncCleanup === 'function') {
        try { window.currentLipSyncCleanup(); } catch (_) {}
    }
    window.currentLipSyncCleanup = null;
}

function startInstructorAudioReactiveMotion(audio) {
    const character = document.getElementById('turtle-mascot');
    const video = character?.querySelector('.turtle-video');
    const instructor = character?.dataset.instructor || 'none';
    const isHuman = instructor === 'instructor_male' || instructor === 'instructor_female';
    if (!audio || !video || !isHuman) return;

    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
    if (!AudioContextClass) return; // El WebM sigue animándose normalmente si el navegador no ofrece Web Audio.

    stopInstructorAudioReactiveMotion();
    let context, source, analyser, rafId = null;
    try {
        context = new AudioContextClass();
        source = context.createMediaElementSource(audio);
        analyser = context.createAnalyser();
        analyser.fftSize = 256;
        analyser.smoothingTimeConstant = 0.72;
        source.connect(analyser);
        analyser.connect(context.destination);
        const samples = new Uint8Array(analyser.fftSize);
        let lastActive = false;

        const cleanup = () => {
            if (rafId !== null) cancelAnimationFrame(rafId);
            try { source.disconnect(); } catch (_) {}
            try { analyser.disconnect(); } catch (_) {}
            if (context && context.state !== 'closed') context.close().catch(() => {});
        };
        window.currentLipSyncCleanup = cleanup;

        const tick = () => {
            if (window.currentAudio !== audio || audio.paused || audio.ended) {
                cleanup();
                if (window.currentLipSyncCleanup === cleanup) window.currentLipSyncCleanup = null;
                return;
            }

            analyser.getByteTimeDomainData(samples);
            let energy = 0;
            for (let i = 0; i < samples.length; i++) {
                const value = (samples[i] - 128) / 128;
                energy += value * value;
            }
            const rms = Math.sqrt(energy / samples.length);
            const speechActive = rms > 0.014;

            // El clip contiene distintos estados de boca y gestos; el nivel real
            // del audio activa/pausa el ciclo y modula su velocidad de forma aproximada.
            if (speechActive) {
                if (video.paused) video.play().catch(() => {});
                video.playbackRate = Math.max(0.72, Math.min(1.38, 0.72 + rms * 10.5));
            } else if (lastActive || !video.paused) {
                video.pause();
                video.currentTime = 0; // vuelve a una pose neutral con la boca cerrada
            }
            lastActive = speechActive;
            rafId = requestAnimationFrame(tick);
        };

        context.resume().then(() => { rafId = requestAnimationFrame(tick); }).catch(() => {
            cleanup();
            if (window.currentLipSyncCleanup === cleanup) window.currentLipSyncCleanup = null;
        });
    } catch (error) {
        console.warn('No se pudo activar el movimiento reactivo de boca; se usará el WebM normal:', error);
        try { if (context && context.state !== 'closed') context.close(); } catch (_) {}
    }
}

async function speakWithElevenLabs(text, onStart, onEnd) {
    const cleanText = (text || '').replace(/\s+/g, ' ').trim();
    if (!cleanText) {
        if (onEnd) onEnd();
        return;
    }

    window.speechSynthesis.cancel();
    stopInstructorAudioReactiveMotion();
    if (window.currentAudio) {
        window.currentAudio.pause();
        window.currentAudio = null;
    }

    const settings = getNarrationSettings();
    const selectedVoice = settings.voice;
    console.log(`🎤 Solicitando voz ${selectedVoice} para instructor ${settings.instructor}`);

    // Silencio real: no llamar a ElevenLabs ni al respaldo genérico del navegador.
    if (selectedVoice === 'none') {
        hideTurtle();
        if (onEnd) onEnd();
        return;
    }

    // Mostrar personaje solo si se eligió uno; voz e instructor son independientes.
    showTurtleWaiting();

    try {
        const res = await fetch("{{ route('tts.elevenlabs') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                text: cleanText,
                voice: selectedVoice,
                // Se conserva character por compatibilidad con versiones anteriores del endpoint.
                character: selectedVoice === 'meli' ? 1 : 0
            })
        });

        const data = await res.json();
        if (!res.ok) {
            throw new Error(data.message || data.reason || `Error TTS HTTP ${res.status}`);
        }

        if (data.url) {
            const audio = new Audio(data.url);
            window.currentAudio = audio;

            audio.onplay = () => {
                if (onStart) onStart();
                startInstructorAudioReactiveMotion(audio);
            };
            audio.onended = () => {
                stopInstructorAudioReactiveMotion();
                window.currentAudio = null;
                if (onEnd) onEnd();
            };
            audio.onerror = () => {
                stopInstructorAudioReactiveMotion();
                window.currentAudio = null;
                console.warn('No se pudo reproducir el audio generado; se utilizará la voz de respaldo del navegador.');
                fallbackBrowserSpeech(cleanText, onStart, onEnd);
            };

            await audio.play();
        } else {
            console.warn('⚠️ ElevenLabs devolvió respaldo:', data.reason || 'sin detalle');
            fallbackBrowserSpeech(cleanText, onStart, onEnd);
        }
    } catch (err) {
        console.error('❌ Error conectando con TTS:', err);
        fallbackBrowserSpeech(cleanText, onStart, onEnd);
    }
}

document.addEventListener('DOMContentLoaded', function () {

    const links = [...document.querySelectorAll('.syllabus-link')];
    const panels = document.querySelectorAll('.content-panel');
    const bar = document.querySelector('.course-progress-bar');

    let index = 0;
    let autoplayActive = false;

    panels.forEach(p => p.style.display = 'none');

    // ✅ PRIMERO: Cargar progreso desde BD
    window.maxProgress = parseFloat({{ $progress }}) || 0;
    bar.style.width = window.maxProgress + '%';
    console.log(`🎬 Progreso cargado desde BD: ${Math.round(window.maxProgress)}%`);

    // ✅ Si es primera vez (0%), contar automáticamente el primer tema
    if (window.maxProgress === 0) {
        const firstProgress = (1 / links.length) * 100;
        window.maxProgress = firstProgress;
        bar.style.width = firstProgress + '%';
        saveProgress(firstProgress);
        console.log(`🎬 Primera visita - contando tema 1: ${Math.round(firstProgress)}%`);
    }

    // ✅ DESPUÉS: Mostrar el primer panel
    showIndex(0);

    // Pausar videos
    function pauseAllVideos() {
        document.querySelectorAll('video:not(.turtle-video)').forEach(video => {
            video.pause();
            video.currentTime = 0;
            video.removeAttribute('autoplay');
        });

        document.querySelectorAll('iframe[data-autoplay-blocked]').forEach(iframe => {
            try {
                const iframeDoc = iframe.contentDocument || iframe.contentWindow?.document;
                if (iframeDoc) {
                    iframeDoc.querySelectorAll('video').forEach(video => {
                        video.pause();
                        video.currentTime = 0;
                        video.removeAttribute('autoplay');
                    });
                }
            } catch (e) {}
        });
    }

    pauseAllVideos();
    setTimeout(() => pauseAllVideos(), 100);
    setTimeout(() => pauseAllVideos(), 500);
    setTimeout(() => pauseAllVideos(), 1000);
    setTimeout(() => pauseAllVideos(), 2000);

    const observer = new MutationObserver(() => pauseAllVideos());
    observer.observe(document.body, { childList: true, subtree: true });

    setTimeout(() => {
        console.log('🎬 Videos pausados');
        document.querySelectorAll('iframe').forEach(iframe => {
            try {
                const iframeDoc = iframe.contentDocument || iframe.contentWindow.document;
                if (iframeDoc) {
                    iframeDoc.querySelectorAll('video').forEach(video => {
                        video.pause();
                        video.currentTime = 0;
                    });
                }
            } catch (e) {}
        });
        console.log('✅ Videos pausados');
    }, 100);

    // Inicializar juegos
    setTimeout(() => {
        console.log('🔍 Buscando juegos para inicializar...');

        const sopaGrids = document.querySelectorAll('.grid-container');
        console.log(`Encontrados ${sopaGrids.length} juegos de Sopa de Letras`);
        sopaGrids.forEach((grid) => {
            if(!grid.innerHTML.trim() || grid.innerHTML.trim().length < 100) {
                console.log('✅ Inicializando Sopa de Letras...');
                initSopaDeLetras(grid);
            }
        });

        const ahorcadoGames = document.querySelectorAll('.ahorcado-game');
        console.log(`Encontrados ${ahorcadoGames.length} juegos de Ahorcado`);
        ahorcadoGames.forEach(game => {
            if(!game.querySelector('.letter-btn')) {
                console.log('✅ Inicializando Ahorcado...');
                initAhorcado(game);
            }
        });

        const crucigramas = document.querySelectorAll('.crucigrama-game');
        crucigramas.forEach(game => {
            console.log('✅ Inicializando Crucigrama...');
            initCrucigrama(game);
        });

    }, 200);

    // ========== FUNCIÓN showIndex ==========
    function showIndex(i){
        if(i < 0 || i >= links.length) return;

        panels.forEach(p => p.style.display = 'none');
        links.forEach(l => l.classList.remove('active'));

        const target = links[i].dataset.target;
        const panel = document.querySelector(target);

        if(panel){
            panel.style.display = 'block';
            links[i].classList.add('active');
            index = i;
            resolveTurtleVoice(panel, false);

            // ✅ Calcular progreso basado en posición
            const newProgress = ((i + 1) / links.length) * 100;

            // ✅ Calcular último tema visitado
            const lastVisitedIndex = Math.floor((window.maxProgress / 100) * links.length) - 1;

            if (i <= lastVisitedIndex + 2) {
                // ✅ Avanzó secuencialmente
                window.maxProgress = newProgress;
                bar.style.width = newProgress + '%';
                saveProgress(newProgress);
                desbloquearExamen();
                console.log(`➡️ Avanzando: ${Math.round(newProgress)}%`);
            } else if (i > lastVisitedIndex + 1) {
                // ⏭️ Saltó temas
                bar.style.width = window.maxProgress + '%';
                console.log(`⏭️ Saltó temas - manteniendo: ${Math.round(window.maxProgress)}%`);
            } else {
                // ⬅️ Retrocedió
                bar.style.width = window.maxProgress + '%';
                console.log(`⬅️ Retrocediendo - manteniendo: ${Math.round(window.maxProgress)}%`);
            }

            pauseAllVideos();
        }
    }

    // ========== NAVEGACIÓN ==========
    links.forEach((l, i) => {
        l.addEventListener('click', () => {
            showIndex(i);
        });
    });

    document.getElementById('btnNext').onclick = () => showIndex(index + 1);
    document.getElementById('btnPrev').onclick = () => showIndex(index - 1);

    // ========== DESBLOQUEAR EXAMEN FINAL SIN RECARGAR ==========
    // Al pasar la mitad del curso se quita el candado en ese momento (antes había que recargar).
    function desbloquearExamen() {
        const link = document.querySelector('.syllabus-link[data-target="#content-final-exam"].locked');
        if (!link || window.maxProgress < 51) return;
        link.classList.remove('locked');
        link.removeAttribute('onclick');
        link.textContent = '🔓 Examen Final';
    }
    desbloquearExamen();

    // ========== GUARDAR PROGRESO ==========
    function saveProgress(progressPercentage) {
        const courseId = {{ $course->id }};

        console.log(`💾 Guardando progreso: ${Math.round(progressPercentage)}%`);

        fetch(`/cursos/${courseId}/save-progress`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                progress: progressPercentage
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                console.log(`✅ Progreso guardado: ${Math.round(data.progress)}%`);
            }
        })
        .catch(err => console.error('❌ Error guardando progreso:', err));
    }

    // ====== AUTOPLAY ======
    const btnAutoplay = document.getElementById('btnAutoplay');

    btnAutoplay.onclick = ()=>{
        autoplayActive = !autoplayActive;

        if (autoplayActive) {
            btnAutoplay.textContent = '⏸ Detener';
            btnAutoplay.style.background = '#ff5252';
            console.log('🎬 Autoplay ACTIVADO');
            startAutoplay();
        } else {
            btnAutoplay.textContent = '▶️ Autoplay';
            btnAutoplay.style.background = '';
            console.log('⏸ Autoplay DESACTIVADO');

            window.speechSynthesis.cancel();
            if (window.currentAudio) {
                window.currentAudio.pause();
                window.currentAudio = null;
            }

            hideTurtle();
        }
    };

    function startAutoplay() {
        if (!autoplayActive) return;

        const panel = document.querySelector('.content-panel:not([style*="display: none"])');
        if (!panel) return;

        if (panel.querySelector('.game-container')) {
            console.log('🎮 Juego detectado - PAUSANDO autoplay');
            showGameModal();
            autoplayActive = false;
            btnAutoplay.textContent = '▶️ Autoplay';
            btnAutoplay.style.background = '';
            return;
        }

        readCurrentPanel();
    }

    // ✅ FUNCIÓN MEJORADA: Manejar video con segmentos
    function handleVideoWithSegments(video, panel) {
        console.log('🎥 Manejando video con posibles segmentos...');

        // Obtener segmentos del panel
        let segments = [];
        const segmentsData = panel.dataset.videoSegments;

        if (segmentsData) {
            try {
                const parsedSegments = JSON.parse(segmentsData);
                // ✅ Convertir objeto con índices numéricos a array
                segments = Object.values(parsedSegments);
                console.log('📊 Segmentos encontrados:', segments);
            } catch (e) {
                console.log('⚠️ No hay segmentos definidos, usando tortuguita por defecto');
            }
        }

        // Función para convertir MM:SS a segundos
        function timeToSeconds(timeStr) {
            const [minutes, seconds] = timeStr.split(':').map(Number);
            return minutes * 60 + seconds;
        }

        let currentSegmentIndex = -1;
        let turtleUpdateInterval = null;

        // Función para actualizar tortuguita según el tiempo actual
        function updateTurtleByTime() {
            const currentTime = video.currentTime;

            if (segments.length === 0) {
                // Sin segmentos, usar tortuguita por defecto del panel
                const showTurtle = panel.dataset.showTurtle === '1';
                const turtleVoice = parseInt(panel.dataset.turtleVoice) || 0;

                if (showTurtle && !document.getElementById('turtle-mascot')?.classList.contains('active')) {
                    showTurtleWithVoice(turtleVoice);
                }
                return;
            }

            // Buscar segmento activo
            let activeSegmentIndex = -1;

            for (let i = 0; i < segments.length; i++) {
                const segment = segments[i];
                const startTime = timeToSeconds(segment.start);
                const endTime = segment.end ? timeToSeconds(segment.end) : video.duration;

                if (currentTime >= startTime && currentTime < endTime) {
                    activeSegmentIndex = i;
                    break;
                }
            }

            // Si cambió el segmento activo
            if (activeSegmentIndex !== currentSegmentIndex) {
                currentSegmentIndex = activeSegmentIndex;

                if (activeSegmentIndex >= 0) {
                    const segment = segments[activeSegmentIndex];
                    const turtleVoice = parseInt(segment.turtle);

                    console.log(`🐢 Cambiando a tortuguita ${turtleVoice} (${turtleVoice === 0 ? 'Toby' : 'Mely'})`);

                    showTurtleWithVoice(turtleVoice);
                } else {
                    // Fuera de todos los segmentos, ocultar tortuguita
                    console.log('👋 Ocultando tortuguita (fuera de segmentos)');
                    hideTurtle();
                }
            }
        }

        // Iniciar monitoreo de tiempo
        updateTurtleByTime(); // Actualizar inmediatamente

        turtleUpdateInterval = setInterval(updateTurtleByTime, 500); // Revisar cada 0.5 segundos

        // Limpiar interval cuando termina el video
video.addEventListener('ended', function videoEnded() {
    console.log('✅ Video completado');

    if (turtleUpdateInterval) {
        clearInterval(turtleUpdateInterval);
    }

    hideTurtle();

    if (autoplayActive) {
        // ✅ VERIFICAR SI EL SIGUIENTE ES UN JUEGO ANTES DE AVANZAR
        setTimeout(() => {
            // Simular avance para verificar
            const links = [...document.querySelectorAll('.syllabus-link')];
            const currentIndex = links.findIndex(l => l.classList.contains('active'));
            const nextIndex = currentIndex + 1;

            if (nextIndex < links.length) {
                const nextTarget = links[nextIndex].dataset.target;
                const nextPanel = document.querySelector(nextTarget);

                if (nextPanel && nextPanel.querySelector('.game-container')) {
    console.log('🎮 Siguiente es un juego - avanzando y mostrando modal');

    // ✅ PRIMERO avanzar al juego
    window.currentTurtleIndex = (window.currentTurtleIndex + 1) % 2;
    const links = [...document.querySelectorAll('.syllabus-link')];
    const currentIndex = links.findIndex(l => l.classList.contains('active'));
    showIndex(currentIndex + 1);

    // ✅ LUEGO pausar autoplay y mostrar modal
    setTimeout(() => {
        autoplayActive = false;
        const btnAutoplay = document.getElementById('btnAutoplay');
        if (btnAutoplay) {
            btnAutoplay.textContent = '▶️ Autoplay';
            btnAutoplay.style.background = '';
        }
        showGameModal();
    }, 300);
} else {
    advanceToNext();
}
            }
        }, 1000);
    }

    video.removeEventListener('ended', videoEnded);
});

        // Limpiar interval si se pausa (y no está en autoplay)
        video.addEventListener('pause', function videoPaused() {
            if (turtleUpdateInterval && !autoplayActive) {
                clearInterval(turtleUpdateInterval);
                hideTurtle();
            }
        });
    }

    function readCurrentPanel() {
        const panel = document.querySelector('.content-panel:not([style*="display: none"])');
        if (!panel) return;

        // Las actividades y el examen final no se narran: el autoplay se detiene ahí para contestarlas
        if (window.esPanelActividad(panel)) {
            autoplayActive = false;
            const botonAuto = document.getElementById('btnAutoplay');
            if (botonAuto) { botonAuto.textContent = '▶️ Autoplay'; botonAuto.style.background = ''; }
            hideTurtle();
            return;
        }
        resolveTurtleVoice(panel, false);

        // 1. BUSCAR VIDEOS (tag video directo)
        let video = panel.querySelector('video:not(.turtle-video)');
        if (video) {
            console.log('🎥 Video detectado');

            // ✅ USAR LA FUNCIÓN QUE MANEJA SEGMENTOS
            handleVideoWithSegments(video, panel);

            if (autoplayActive) {
                const title = panel.querySelector('h2');
                const description = panel.querySelector('p');

                let textToRead = '';
                if (title) textToRead += title.textContent + '. ';
                if (description) textToRead += description.textContent;
                textToRead = textToRead.trim();

                if (textToRead.length > 10) {
    speakWithElevenLabs(
        textToRead,
        () => showTurtle(), // ✅ MOSTRAR tortuguita al leer
        () => {
            hideTurtle(); // ✅ OCULTAR al terminar de leer
            if (autoplayActive) {
                setTimeout(() => {
                    video.currentTime = 0;
                    video.play().catch(() => {
                        if (autoplayActive) advanceToNext();
                    });
                }, 1000);
            }
        }
    );
}else {
                    video.currentTime = 0;
                    video.play();
                }
            }
            return;
        }

        // 2. BUSCAR VIDEOS en iframes
const allIframes = panel.querySelectorAll('iframe');
for (let iframe of allIframes) {
    if (iframe.src &&
        (iframe.src.toLowerCase().includes('.mp4') ||
         iframe.src.toLowerCase().includes('.webm') ||
         iframe.src.toLowerCase().includes('.ogg') ||
         iframe.src.toLowerCase().includes('video'))) {

        console.log('🎥 Video en iframe detectado:', iframe.src);

        // ✅ Intentar acceder al video dentro del iframe
        try {
            const iframeDoc = iframe.contentDocument || iframe.contentWindow?.document;
            if (iframeDoc) {
                const video = iframeDoc.querySelector('video');

                if (video) {
                    console.log('✅ Video tag encontrado dentro del iframe');

                    // ✅ USAR handleVideoWithSegments para el video del iframe
                    handleVideoWithSegments(video, panel);

                    if (autoplayActive) {
                        const title = panel.querySelector('h2');
                        const description = panel.querySelector('p');

                        let textToRead = '';
                        if (title) textToRead += title.textContent + '. ';
                        if (description) textToRead += description.textContent;
                        textToRead = textToRead.trim();

                        if (textToRead.length > 10) {
    speakWithElevenLabs(
        textToRead,
        () => showTurtle(), // ✅ MOSTRAR tortuguita al leer
        () => {
            hideTurtle(); // ✅ OCULTAR al terminar de leer
            if (autoplayActive) {
                setTimeout(() => {
                    video.currentTime = 0;
                    video.play().catch(() => {
                        if (autoplayActive) advanceToNext();
                    });
                }, 1000);
            }
        }
    );
} else {
                            video.currentTime = 0;
                            video.play();
                        }
                    }
                    return;
                }
            }
        } catch (err) {
            console.log('⚠️ No se pudo acceder al video dentro del iframe, usando método legacy');
        }

        // FALLBACK: Si no se pudo acceder al iframe, usar método antiguo
        const showTurtle = panel.dataset.showTurtle === '1';
        const turtleVoice = parseInt(panel.dataset.turtleVoice) || 0;

        if (showTurtle) {
            showTurtleWithVoice(turtleVoice);
        }

        if (autoplayActive) {
            tryDetectIframeVideoDuration(iframe, showTurtle, turtleVoice);
        }
        return;
    }
}

        // 3. BUSCAR PDFs CON CANVAS
        const pdfCanvas = panel.querySelector('canvas[data-pdf-id]');
        if (pdfCanvas) {
            const pdfId = pdfCanvas.dataset.pdfId;
            console.log('📄 PDF con canvas detectado:', pdfId);
            readPdfCanvasAutoplay(pdfId, panel);
            return;
        }

        // 4. BUSCAR PDFs en iframes (legacy)
        for (let iframe of allIframes) {
            if (iframe.src && iframe.src.toLowerCase().includes('.pdf')) {
                console.log('📄 PDF en iframe detectado');
                readPdfAutoplay(iframe.src);
                return;
            }
        }

        // 5. Leer texto (excluyendo navegación)
        const panelClone = panel.cloneNode(true);
        panelClone.querySelectorAll('.exam-navigation').forEach(nav => nav.remove());
        panelClone.querySelectorAll('.pdf-nav-btn').forEach(btn => btn.remove());
        panelClone.querySelectorAll('.course-controls').forEach(ctrl => ctrl.remove());

        const text = panelClone.innerText.replace(/\s+/g,' ').trim();
        if (text && text.length > 10) {
            console.log('📝 Leyendo texto...');
            speakText(text);
        } else {
            advanceToNext();
        }
    }

    function speakText(text) {
        speakWithElevenLabs(
            text,
            () => showTurtle(),
            () => {
                // Si el autoplay sigue, el personaje se queda esperando (sin hueco) hasta el siguiente tema
                if (autoplayActive) showTurtleWaiting(); else hideTurtle();
                console.log('✅ Lectura completada');
                if (autoplayActive) {
                    setTimeout(() => advanceToNext(), 300);
                }
            }
        );
    }

    async function readPdfAutoplay(url) {
        try {
            const loadingTask = pdfjsLib.getDocument(url);
            const pdf = await loadingTask.promise;

            let fullText = '';
            for (let i = 1; i <= pdf.numPages; i++) {
                const page = await pdf.getPage(i);
                const content = await page.getTextContent();
                const strings = content.items.map(item => item.str).join(' ');
                fullText += strings + ' ';
            }

            fullText = fullText.replace(/\s+/g, ' ').trim();

            speakWithElevenLabs(
                fullText.substring(0, 5000),
                () => showTurtle(),
                () => {
                    if (autoplayActive) showTurtleWaiting(); else hideTurtle();
                    if (autoplayActive) {
                        setTimeout(() => advanceToNext(), 300);
                    }
                }
            );
        } catch (error) {
            console.error('Error leyendo PDF:', error);
            advanceToNext();
        }
    }

    async function readPdfCanvasAutoplay(pdfId, panel) {
        console.log('📖 Iniciando lectura de PDF canvas:', pdfId);

        const title = panel.querySelector('h2');
        const description = panel.querySelector('p');

        let introText = '';
        if (title) introText += title.textContent + '. ';
        if (description) introText += description.textContent;
        introText = introText.trim();

        const pdfInfo = window.getPdfInfo(pdfId);
        if (!pdfInfo) {
            console.error('❌ No se pudo obtener info del PDF');
            advanceToNext();
            return;
        }

        // Asegurar que empiece desde la diapositiva 1
        while (window.navigatePdfPage(pdfId, 'prev')) {}

        let currentPdfPage = 1;

        async function readNextPage() {
            if (!autoplayActive) return;

            if (currentPdfPage > pdfInfo.totalPages) {
                console.log('✅ PDF completado');
                showTurtleWaiting();
                setTimeout(() => advanceToNext(), 300);
                return;
            }

            if (currentPdfPage > 1) {
                resolveTurtleVoice(panel, true);
                window.navigatePdfPage(pdfId, 'next');
            } else {
                resolveTurtleVoice(panel, false);
            }

            await new Promise(resolve => setTimeout(resolve, 500));

            const canvas = document.querySelector(`canvas[data-pdf-id="${pdfId}"]`);
            const pdfUrl = canvas.dataset.pdfUrl;

            try {
                const loadingTask = pdfjsLib.getDocument(pdfUrl);
                const pdf = await loadingTask.promise;
                const page = await pdf.getPage(currentPdfPage);
                const content = await page.getTextContent();
                const pageText = content.items.map(item => item.str).join(' ');

                let textToRead = currentPdfPage === 1 && introText.length > 10
                    ? introText + '. ' + pageText
                    : pageText;

                textToRead = textToRead.replace(/\s+/g, ' ').trim().substring(0, 5000);

                if (textToRead.length > 10) {
                    speakWithElevenLabs(
                        textToRead,
                        () => showTurtle(),
                        () => {
                            hideTurtle();
                            currentPdfPage++;
                            if (autoplayActive) {
                                setTimeout(() => readNextPage(), 900);
                            }
                        }
                    );
                } else {
                    currentPdfPage++;
                    readNextPage();
                }
            } catch (error) {
                console.error('Error leyendo página del PDF:', error);
                currentPdfPage++;
                readNextPage();
            }
        }

        readNextPage();
    }

    function advanceToNext() {
    if (!autoplayActive) return;

    if (index + 1 >= links.length) {
        console.log('🏁 Fin del curso alcanzado - deteniendo Autoplay');
        autoplayActive = false;
        btnAutoplay.textContent = '▶️ Autoplay';
        btnAutoplay.style.background = '';
        hideTurtle();
        return;
    }

    const nextTarget = links[index + 1]?.dataset.target;
    const nextPanel = nextTarget ? document.querySelector(nextTarget) : null;
    resolveTurtleVoice(nextPanel, true);

    showIndex(index + 1);

    setTimeout(() => {
        if (autoplayActive) startAutoplay();
    }, 200);
}
// El selector antiguo de tortuga narradora fue retirado; voz e instructor vienen del panel activo.
    function tryDetectIframeVideoDuration(iframe, showTurtle, turtleVoice) {
        console.log('🔍 Intentando detectar duración del video en iframe...');

        try {
            const iframeDoc = iframe.contentDocument || iframe.contentWindow?.document;
            if (iframeDoc) {
                const video = iframeDoc.querySelector('video');

                if (video) {
    video.currentTime = 0;
    video.play().then(() => {
        video.addEventListener('ended', () => {
            if (showTurtle) hideTurtle();

            if (autoplayActive) {
                setTimeout(() => {
                    // ✅ VERIFICAR SI EL SIGUIENTE ES UN JUEGO
                    const links = [...document.querySelectorAll('.syllabus-link')];
                    const currentIndex = links.findIndex(l => l.classList.contains('active'));
                    const nextIndex = currentIndex + 1;

                    if (nextIndex < links.length) {
                        const nextTarget = links[nextIndex].dataset.target;
                        const nextPanel = document.querySelector(nextTarget);

                        if (nextPanel && nextPanel.querySelector('.game-container')) {
    console.log('🎮 Siguiente es un juego - avanzando y mostrando modal');

    // ✅ PRIMERO avanzar al juego
    window.currentTurtleIndex = (window.currentTurtleIndex + 1) % 2;
    const links = [...document.querySelectorAll('.syllabus-link')];
    const currentIndex = links.findIndex(l => l.classList.contains('active'));
    showIndex(currentIndex + 1);

    // ✅ LUEGO pausar autoplay y mostrar modal
    setTimeout(() => {
        autoplayActive = false;
        const btnAutoplay = document.getElementById('btnAutoplay');
        if (btnAutoplay) {
            btnAutoplay.textContent = '▶️ Autoplay';
            btnAutoplay.style.background = '';
        }
        showGameModal();
    }, 300);
} else {
    advanceToNext();
}
                    }
                }, 1000);
            }
        });
    }).catch(() => {
        useEstimatedTime(showTurtle);
    });
                } else {
                    useEstimatedTime(showTurtle);
                }
            } else {
                useEstimatedTime(showTurtle);
            }
        } catch (err) {
            console.log('⚠️ Error accediendo al iframe:', err);
            useEstimatedTime(showTurtle);
        }
    }

    function useEstimatedTime(showTurtle) {
        console.log('⏱️ Usando tiempo estimado de 30 segundos...');
        setTimeout(() => {
            if (showTurtle) hideTurtle();
            if (autoplayActive) advanceToNext();
        }, 30000);
    }

    function showGameModal() {
        const modal = document.getElementById('gameModal');
        if (modal) modal.style.display = 'flex';
    }

});
</script>


{{-- ========== CUESTIONARIO HANDLER ========== --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.cuestionario-form').forEach(form => {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();

            const activityId = this.dataset.activityId;
            const totalQuestions = parseInt(this.dataset.total);
            const resultDiv = this.parentElement.querySelector('.result-message');
            const submitBtn = this.querySelector('button[type="submit"]');

            let requestData;

            if (totalQuestions > 1) {
                // Múltiples preguntas - validar que todas estén respondidas
                const answers = [];
                let allAnswered = true;

                for (let i = 0; i < totalQuestions; i++) {
                    const radio = this.querySelector(`input[name="question_${i}"]:checked`);
                    if (!radio) {
                        showQuestionModal();
                        allAnswered = false;
                        break;
                    }
                    answers.push({ q: i, a: radio.value });
                }

                if (!allAnswered) return;

                requestData = {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ answers })
                };
            } else {
                // Una sola pregunta - enviar con nombre "answer"
                const radio = this.querySelector(`input[name="question_0"]:checked`);

                if (!radio) {
                    showQuestionModal();
                    return;
                }

                // Crear FormData manualmente con el nombre correcto
                const formData = new FormData();
                formData.append('answer', radio.value);
                formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

                requestData = {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: formData
                };
            }

            submitBtn.disabled = true;
            submitBtn.textContent = 'Enviando...';

            try {
                const response = await fetch(`/activities/${activityId}/submit`, requestData);
                const data = await response.json();

                if (data.success) {
                    let message = `✅ ${data.message}`;
                    if (data.score !== undefined) {
                        message = `
                            <div class="alert alert-success" style="font-size: 18px; padding: 20px; margin: 20px 0;">
                                <h3>✅ ${data.message}</h3>
                                <p style="font-size: 24px; font-weight: bold; margin: 10px 0;">
                                    Calificación: ${data.score}%
                                </p>
                                <small style="display: block; margin-top: 10px; opacity: 0.8;">
                                    El cuestionario ha sido guardado.
                                </small>
                            </div>
                        `;
                    } else {
                        message = `
                            <div class="alert alert-success" style="font-size: 18px; padding: 20px; margin: 20px 0;">
                                <h3>✅ ${data.message}</h3>
                                <small style="display: block; margin-top: 10px; opacity: 0.8;">
                                    La respuesta ha sido guardada correctamente.
                                </small>
                            </div>
                        `;
                    }

                    resultDiv.innerHTML = message;
                    this.querySelectorAll('input').forEach(input => input.disabled = true);
                    submitBtn.textContent = 'Respuesta Enviada';

                    // Ocultar navegación si existe
                    const nav = this.previousElementSibling;
                    if (nav && nav.classList.contains('exam-navigation')) {
                        nav.style.display = 'none';
                    }

                    // Mostrar todas las preguntas si es multi-pregunta
                    if (totalQuestions > 1) {
                        this.querySelectorAll('.question-item').forEach(q => {
                            q.style.display = 'block';
                        });
                    }

                    if (data.created) {
                        updateProgressBar();
                    }
                } else {
                    resultDiv.innerHTML = `<div class="alert alert-danger">❌ ${data.message}</div>`;
                    submitBtn.disabled = false;
                    submitBtn.textContent = totalQuestions > 1 ? 'Enviar Cuestionario' : 'Enviar Respuesta';
                }
            } catch (error) {
                resultDiv.innerHTML = `<div class="alert alert-danger">❌ Error al enviar la respuesta</div>`;
                submitBtn.disabled = false;
                submitBtn.textContent = totalQuestions > 1 ? 'Enviar Cuestionario' : 'Enviar Respuesta';
                console.error(error);
            }
        });
    });

    // ===== NAVEGACIÓN PARA CUESTIONARIOS CON MÚLTIPLES PREGUNTAS =====
    document.querySelectorAll('.cuestionario-form').forEach(form => {
        const activityId = form.dataset.activityId;
        const totalQuestions = parseInt(form.dataset.total);

        // Solo agregar navegación si hay más de una pregunta
        if (totalQuestions > 1) {
            let currentQuestion = 0;

            const prevBtn = document.getElementById(`prevQuizQuestion-${activityId}`) ||
                           document.getElementById(`prevQuizQuestion2-${activityId}`);
            const nextBtn = document.getElementById(`nextQuizQuestion-${activityId}`) ||
                           document.getElementById(`nextQuizQuestion2-${activityId}`);
            const submitBtn = document.getElementById(`submitQuiz-${activityId}`) ||
                             document.getElementById(`submitQuiz2-${activityId}`);
            const counter = document.getElementById(`quiz-counter-${activityId}`) ||
                           document.getElementById(`quiz-counter2-${activityId}`);
            const questions = form.querySelectorAll('.question-item');

            if (!prevBtn || !nextBtn || !submitBtn || !counter) return;

            function updateQuizNavigation() {
                counter.querySelector('.current').textContent = currentQuestion + 1;

                questions.forEach((q, idx) => {
                    q.style.display = idx === currentQuestion ? 'block' : 'none';
                });

                prevBtn.disabled = currentQuestion === 0;

                if (currentQuestion === totalQuestions - 1) {
                    nextBtn.style.display = 'none';
                    submitBtn.style.display = 'inline-block';
                } else {
                    nextBtn.style.display = 'inline-block';
                    submitBtn.style.display = 'none';
                }
            }

            prevBtn.onclick = () => {
                if (currentQuestion > 0) {
                    currentQuestion--;
                    updateQuizNavigation();
                }
            };

            nextBtn.onclick = () => {
                const currentQ = questions[currentQuestion];
                const answered = currentQ.querySelector('input[type="radio"]:checked');

                if (!answered) {
                    showQuestionModal();
                    return;
                }

                if (currentQuestion < totalQuestions - 1) {
                    currentQuestion++;
                    updateQuizNavigation();
                }
            };

            updateQuizNavigation();
        }
    });
});
</script>

{{-- ========== PDF VIEWER CON NAVEGACIÓN (CANVAS) ========== --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('🔍 Inicializando visores PDF con canvas...');

    // Objeto para almacenar PDFs cargados
    const pdfViewers = {};

    // Inicializar todos los canvas PDF
    document.querySelectorAll('canvas[data-pdf-id]').forEach(canvas => {
        const pdfId = canvas.dataset.pdfId;
        const pdfUrl = canvas.dataset.pdfUrl;

        console.log(`📄 Cargando PDF: ${pdfId}`);

        // Cargar PDF
        const loadingTask = pdfjsLib.getDocument(pdfUrl);
        loadingTask.promise.then(pdf => {
            console.log(`✅ PDF ${pdfId} cargado: ${pdf.numPages} páginas`);

            // Guardar referencia
            pdfViewers[pdfId] = {
                pdf: pdf,
                currentPage: 1,
                totalPages: pdf.numPages,
                canvas: canvas,
                rendering: false
            };

            // Actualizar total de páginas
            const totalPagesSpan = document.querySelector(`.pdf-total-pages[data-pdf-id="${pdfId}"]`);
            if (totalPagesSpan) {
                totalPagesSpan.textContent = pdf.numPages;
            }

            // Renderizar primera página con múltiples intentos
            console.log(`🎨 Iniciando render del PDF ${pdfId}`);

            // Intento 1: Inmediato
            setTimeout(() => {
                console.log(`📄 Intento 1 de render para ${pdfId}`);
                renderPage(pdfId, 1);
            }, 100);

            // Intento 2: Si el canvas sigue vacío
            setTimeout(() => {
                const viewer = pdfViewers[pdfId];
                if (viewer && viewer.canvas.width === 0) {
                    console.log(`📄 Intento 2 de render para ${pdfId} (canvas estaba vacío)`);
                    viewer.rendering = false;
                    renderPage(pdfId, 1);
                }
            }, 500);

            // Intento 3: Forzado agresivo
            setTimeout(() => {
                const viewer = pdfViewers[pdfId];
                if (viewer && viewer.canvas.width === 0) {
                    console.log(`📄 Intento 3 FORZADO para ${pdfId}`);
                    viewer.rendering = false;

                    // Forzar render con detección de orientación
                    viewer.pdf.getPage(1).then(page => {
                        const viewport = page.getViewport({ scale: 1 });
                        const width = viewport.width;
                        const height = viewport.height;

                        // Detectar orientación: horizontal = 0.75, vertical = 1.3
                        const scale = width > height ? 1.5 : 1.3;

                        const scaledViewport = page.getViewport({ scale: scale });
                        viewer.canvas.height = scaledViewport.height;
                        viewer.canvas.width = scaledViewport.width;

                        const renderContext = {
                            canvasContext: viewer.canvas.getContext('2d'),
                            viewport: scaledViewport
                        };

                        page.render(renderContext).promise.then(() => {
                            viewer.rendering = false;
                            viewer.currentPage = 1;
                            console.log(`✅ PDF ${pdfId} renderizado en intento 3`);
                            updateButtons(pdfId);
                        });
                    });
                }
            }, 1000);

        }).catch(error => {
            console.error(`❌ Error cargando PDF ${pdfId}:`, error);
        });
    });

    // Función para renderizar una página
    function renderPage(pdfId, pageNum) {
        const viewer = pdfViewers[pdfId];
        if (!viewer || viewer.rendering) return;

        viewer.rendering = true;

        viewer.pdf.getPage(pageNum).then(page => {
            // Obtener dimensiones de la página
            const viewport = page.getViewport({ scale: 1 });
            const width = viewport.width;
            const height = viewport.height;

            // Detectar orientación y aplicar escala apropiada
            let scale;
            if (width > height) {
                // PDF HORIZONTAL (landscape) - perfecto como está
                scale = 1.5;
                console.log(`📄 PDF ${pdfId} página ${pageNum} - HORIZONTAL - Escala: 0.75`);
            } else {
                // PDF VERTICAL (portrait) - escala mayor para mejor legibilidad
                scale = 1.3;
                console.log(`📄 PDF ${pdfId} página ${pageNum} - VERTICAL - Escala: 1.3`);
            }

            const scaledViewport = page.getViewport({ scale: scale });

            viewer.canvas.height = scaledViewport.height;
            viewer.canvas.width = scaledViewport.width;

            const renderContext = {
                canvasContext: viewer.canvas.getContext('2d'),
                viewport: scaledViewport
            };

            page.render(renderContext).promise.then(() => {
                viewer.rendering = false;
                viewer.currentPage = pageNum;

                console.log(`📄 PDF ${pdfId}: Renderizada página ${pageNum}`);

                // Actualizar contador
                const currentPageSpan = document.querySelector(`.pdf-current-page[data-pdf-id="${pdfId}"]`);
                if (currentPageSpan) {
                    currentPageSpan.textContent = pageNum;
                }

                // Actualizar botones
                updateButtons(pdfId);
            });
        });
    }

    // Función para actualizar estado de botones
    function updateButtons(pdfId) {
        const viewer = pdfViewers[pdfId];
        if (!viewer) return;

        const prevBtn = document.querySelector(`.pdf-nav-btn[data-pdf-id="${pdfId}"][data-action="prev"]`);
        const nextBtn = document.querySelector(`.pdf-nav-btn[data-pdf-id="${pdfId}"][data-action="next"]`);

        if (prevBtn) prevBtn.disabled = viewer.currentPage <= 1;
        if (nextBtn) nextBtn.disabled = viewer.currentPage >= viewer.totalPages;
    }

    // Manejar clics en botones
    document.querySelectorAll('.pdf-nav-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const pdfId = this.dataset.pdfId;
            const action = this.dataset.action;
            const viewer = pdfViewers[pdfId];

            if (!viewer) return;

            let newPage = viewer.currentPage;

            if (action === 'next' && viewer.currentPage < viewer.totalPages) {
                newPage = viewer.currentPage + 1;
            } else if (action === 'prev' && viewer.currentPage > 1) {
                newPage = viewer.currentPage - 1;
            }

            if (newPage !== viewer.currentPage) {
                renderPage(pdfId, newPage);
            }
        });
    });

    // Exponer función global para autoplay
    window.navigatePdfPage = function(pdfId, direction) {
        const viewer = pdfViewers[pdfId];
        if (!viewer) return false;

        let newPage = viewer.currentPage;

        if (direction === 'next' && viewer.currentPage < viewer.totalPages) {
            newPage = viewer.currentPage + 1;
        } else if (direction === 'prev' && viewer.currentPage > 1) {
            newPage = viewer.currentPage - 1;
        } else {
            return false; // No se puede avanzar más
        }

        renderPage(pdfId, newPage);
        return true;
    };

    // Función para obtener info del PDF
    window.getPdfInfo = function(pdfId) {
        const viewer = pdfViewers[pdfId];
        if (!viewer) return null;

        return {
            currentPage: viewer.currentPage,
            totalPages: viewer.totalPages,
            hasNextPage: viewer.currentPage < viewer.totalPages,
            hasPrevPage: viewer.currentPage > 1
        };
    };

    console.log('✅ Visores PDF inicializados');
});
</script>

{{-- ========== EXAMEN HANDLER ========== --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    // ===== NAVEGACIÓN DE PREGUNTAS =====
    document.querySelectorAll('.examen-form').forEach(form => {
        const activityId = form.dataset.activityId;
        const totalQuestions = parseInt(form.dataset.total);
        let currentQuestion = 0;

        const prevBtn = document.getElementById(`prevQuestion-${activityId}`);
        const nextBtn = document.getElementById(`nextQuestion-${activityId}`);
        const submitBtn = document.getElementById(`submitExam-${activityId}`);
        const counter = document.getElementById(`counter-${activityId}`);
        const questions = form.querySelectorAll('.question-item');

        function updateNavigation() {
            counter.querySelector('.current').textContent = currentQuestion + 1;

            questions.forEach((q, idx) => {
                q.style.display = idx === currentQuestion ? 'block' : 'none';
            });

            prevBtn.disabled = currentQuestion === 0;

            if (currentQuestion === totalQuestions - 1) {
                nextBtn.style.display = 'none';
                submitBtn.style.display = 'inline-block';
            } else {
                nextBtn.style.display = 'inline-block';
                submitBtn.style.display = 'none';
            }
        }

        prevBtn.onclick = () => {
            if (currentQuestion > 0) {
                currentQuestion--;
                updateNavigation();
            }
        };

        nextBtn.onclick = () => {
            const currentQ = questions[currentQuestion];
            const answered = currentQ.querySelector('input[type="radio"]:checked');

            if (!answered) {
                showQuestionModal();
                return;
            }

            if (currentQuestion < totalQuestions - 1) {
                currentQuestion++;
                updateNavigation();
            }
        };

        updateNavigation();
    });

    // ===== ENVÍO DEL EXAMEN =====
    document.querySelectorAll('.examen-form').forEach(form => {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();

            const activityId = this.dataset.activityId;
            const totalQuestions = parseInt(this.dataset.total);
            const resultDiv = this.parentElement.querySelector('.result-message');
            const submitBtn = this.querySelector('#submitExam-' + activityId);

            const answers = [];
            let allAnswered = true;

            for (let i = 0; i < totalQuestions; i++) {
                const radio = this.querySelector(`input[name="question_${i}"]:checked`);
                if (!radio) {
                    showQuestionModal();
                    allAnswered = false;
                    break;
                }
                answers.push({ q: i, a: radio.value });
            }

            if (!allAnswered) return;

            submitBtn.disabled = true;
            submitBtn.textContent = 'Enviando...';

            try {
                const response = await fetch(`/activities/${activityId}/submit`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ answers })
                });

                const data = await response.json();

                if (data.success) {
                    // El resultado va arriba, justo debajo del título del examen
                    this.parentElement.prepend(resultDiv);
                    resultDiv.innerHTML = `
                        <div class="alert alert-success" style="font-size: 18px; padding: 20px; margin: 0 0 20px; background: #d4edda; color: #155724; border-radius: 8px;">
                            <h3 style="margin-bottom: 10px;">✅ ${data.message}</h3>
                            <p style="font-size: 24px; font-weight: bold; margin: 10px 0;">
                                Calificación: ${data.score}%
                            </p>
                            <small style="display: block; margin-top: 10px; opacity: 0.8;">
                                El examen ha sido guardado. Puedes continuar navegando el curso.
                            </small>
                        </div>
                    `;

                    this.querySelectorAll('input').forEach(input => input.disabled = true);
                    submitBtn.textContent = 'Examen Enviado';

                    const nav = this.previousElementSibling;
                    if (nav && nav.classList.contains('exam-navigation')) {
                        nav.style.display = 'none';
                    }

                    this.querySelectorAll('.question-item').forEach(q => {
                        q.style.display = 'block';
                    });

                    if (data.created) {
                        updateProgressBar();
                    }
                    resultDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                } else {
                    resultDiv.innerHTML = `<div class="alert alert-danger" style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px;">❌ ${data.message}</div>`;
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Finalizar Examen';
                }
            } catch (error) {
                resultDiv.innerHTML = `<div class="alert alert-danger" style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px;">❌ Error al enviar el examen</div>`;
                submitBtn.disabled = false;
                submitBtn.textContent = 'Finalizar Examen';
                console.error(error);
            }
        });
    });
});

function updateProgressBar() {
    console.log('✅ Progreso actualizado');
}

function showQuestionModal() {
    document.getElementById('questionModal').style.display = 'flex';
}

function closeQuestionModal() {
    document.getElementById('questionModal').style.display = 'none';
}

function closeGameModal() {
    document.getElementById('gameModal').style.display = 'none';
}
</script>

<script>
// ========== FUNCIONES DE SOPA DE LETRAS ==========
function initSopaDeLetras(gridContainer) {
    console.log('🎮 Inicializando Sopa de Letras...');
    console.log('Grid Container:', gridContainer);

    const activityId = gridContainer.dataset.activityId;
    const wordsData = gridContainer.dataset.words;
    const size = parseInt(gridContainer.dataset.size);

    console.log('Activity ID:', activityId);
    console.log('Words Data (raw):', wordsData);
    console.log('Size:', size);

    if (!wordsData) {
        console.error('❌ No hay palabras definidas');
        return;
    }

    let words;
    try {
        words = JSON.parse(wordsData);
        console.log('✅ Palabras parseadas:', words);
    } catch(e) {
        console.error('❌ Error al parsear palabras:', e);
        return;
    }

    const grid = createEmptyGrid(size);
    placeWords(grid, words, size);
    fillEmptySpaces(grid, size);

    renderGrid(gridContainer, grid, size, activityId);
    console.log('✅ Sopa de Letras renderizada exitosamente');
}

function createEmptyGrid(size) {
    return Array(size).fill(null).map(() => Array(size).fill(''));
}

function placeWords(grid, words, size) {
    const directions = [
        [0, 1],
        [1, 0],
        [1, 1],
        [1, -1]
    ];

    words.forEach(word => {
        let placed = false;
        let attempts = 0;

        while (!placed && attempts < 100) {
            const dir = directions[Math.floor(Math.random() * directions.length)];
            const row = Math.floor(Math.random() * size);
            const col = Math.floor(Math.random() * size);

            if (canPlaceWord(grid, word, row, col, dir, size)) {
                placeWord(grid, word, row, col, dir);
                placed = true;
            }
            attempts++;
        }
    });
}

function canPlaceWord(grid, word, row, col, dir, size) {
    const len = word.length;
    for (let i = 0; i < len; i++) {
        const newRow = row + (dir[0] * i);
        const newCol = col + (dir[1] * i);

        if (newRow < 0 || newRow >= size || newCol < 0 || newCol >= size) {
            return false;
        }

        if (grid[newRow][newCol] !== '' && grid[newRow][newCol] !== word[i].toUpperCase()) {
            return false;
        }
    }
    return true;
}

function placeWord(grid, word, row, col, dir) {
    for (let i = 0; i < word.length; i++) {
        const newRow = row + (dir[0] * i);
        const newCol = col + (dir[1] * i);
        grid[newRow][newCol] = word[i].toUpperCase();
    }
}

function fillEmptySpaces(grid, size) {
    const letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    for (let i = 0; i < size; i++) {
        for (let j = 0; j < size; j++) {
            if (grid[i][j] === '') {
                grid[i][j] = letters[Math.floor(Math.random() * letters.length)];
            }
        }
    }
}

function renderGrid(container, grid, size, activityId) {
    let html = '<table class="sopa-grid">';
    for (let i = 0; i < size; i++) {
        html += '<tr>';
        for (let j = 0; j < size; j++) {
            html += `<td class="sopa-cell" data-row="${i}" data-col="${j}">${grid[i][j]}</td>`;
        }
        html += '</tr>';
    }
    html += '</table>';
    container.innerHTML = html;

    let firstClick = null;
    let selectedCells = [];

    container.querySelectorAll('.sopa-cell').forEach(cell => {
        cell.addEventListener('click', () => {
            // Permitir seleccionar cualquier celda, incluso las encontradas

            if (!firstClick) {
                container.querySelectorAll('.sopa-cell').forEach(c => c.classList.remove('selected', 'selecting'));

                firstClick = cell;
                cell.classList.add('selecting');
                selectedCells = [cell];
                console.log('🎯 Primera letra seleccionada:', cell.textContent);
            }
            else {
                const row1 = parseInt(firstClick.dataset.row);
                const col1 = parseInt(firstClick.dataset.col);
                const row2 = parseInt(cell.dataset.row);
                const col2 = parseInt(cell.dataset.col);

                const path = getCellsBetween(container, row1, col1, row2, col2);

                if (path.length > 0) {
                    selectedCells = path;
                    selectedCells.forEach(c => c.classList.add('selected'));

                    setTimeout(() => {
                        checkWord(selectedCells, activityId);
                        firstClick = null;
                        selectedCells = [];
                    }, 300);
                } else {
                    firstClick.classList.remove('selecting');
                    firstClick = null;
                    selectedCells = [];
                }
            }
        });

        cell.addEventListener('mouseenter', () => {
            if (firstClick) {
                container.querySelectorAll('.preview').forEach(c => c.classList.remove('preview'));

                const row1 = parseInt(firstClick.dataset.row);
                const col1 = parseInt(firstClick.dataset.col);
                const row2 = parseInt(cell.dataset.row);
                const col2 = parseInt(cell.dataset.col);

                const path = getCellsBetween(container, row1, col1, row2, col2);
                if (path.length > 1) {
                    path.forEach(c => c.classList.add('preview'));
                }
            }
        });
    });
}

function getCellsBetween(container, row1, col1, row2, col2) {
    const cells = [];

    const rowDiff = row2 - row1;
    const colDiff = col2 - col1;

    const isHorizontal = rowDiff === 0;
    const isVertical = colDiff === 0;
    const isDiagonal = Math.abs(rowDiff) === Math.abs(colDiff);

    if (!isHorizontal && !isVertical && !isDiagonal) {
        return [];
    }

    const steps = Math.max(Math.abs(rowDiff), Math.abs(colDiff));
    const rowStep = steps === 0 ? 0 : rowDiff / steps;
    const colStep = steps === 0 ? 0 : colDiff / steps;

    for (let i = 0; i <= steps; i++) {
        const row = row1 + Math.round(rowStep * i);
        const col = col1 + Math.round(colStep * i);
        const cell = container.querySelector(`.sopa-cell[data-row="${row}"][data-col="${col}"]`);
        if (cell) {
            cells.push(cell);
        }
    }

    return cells;
}

function checkWord(cells, activityId) {
    const word = cells.map(c => c.textContent).join('');
    const wordReverse = word.split('').reverse().join('');
    const wordList = document.querySelector(`#word-list-${activityId}`);

    let found = false;

    wordList.querySelectorAll('li').forEach(li => {
        const targetWord = li.dataset.word;
        if (word === targetWord || wordReverse === targetWord) {
            cells.forEach(c => {
                c.classList.add('found');
                c.classList.remove('selected', 'selecting', 'preview');
            });
            li.classList.add('found');
            found = true;
            console.log('✅ Palabra encontrada:', targetWord);

            cells.forEach((c, i) => {
                setTimeout(() => {
                    c.style.transform = 'scale(1.2)';
                    setTimeout(() => {
                        c.style.transform = '';
                    }, 200);
                }, i * 50);
            });
        }
    });

    if (!found) {
        console.log('❌ Palabra incorrecta:', word);
        cells.forEach(c => {
            c.classList.add('wrong');
            setTimeout(() => {
                c.classList.remove('wrong');
            }, 500);
        });
    }

    cells.forEach(c => c.classList.remove('selected', 'selecting', 'preview'));
}

function checkSopaCompletion(activityId) {
    const wordList = document.querySelector(`#word-list-${activityId}`);
    const totalWords = wordList.querySelectorAll('li').length;
    const foundWords = wordList.querySelectorAll('li.found').length;

    const resultDiv = document.querySelector(`#grid-${activityId}`).parentElement.querySelector('.result-message');
    const submitBtn = document.querySelector(`#grid-${activityId}`).parentElement.querySelector('.btn-submit');

    if (foundWords === totalWords) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Enviando...';

        fetch(`/activities/${activityId}/submit`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ completed: true })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                resultDiv.innerHTML = `
                    <div class="alert alert-success" style="font-size: 18px; padding: 20px; margin: 20px 0;">
                        <h3>✅ ¡Felicidades! Completaste la sopa de letras</h3>
                        <p style="font-size: 16px; margin-top: 10px;">
                            Encontraste todas las ${totalWords} palabras correctamente.
                        </p>
                        <small style="display: block; margin-top: 10px; opacity: 0.8;">
                            Tu progreso ha sido guardado.
                        </small>
                    </div>
                `;
                submitBtn.textContent = 'Completado ✓';

                if (data.created) {
                    updateProgressBar();
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            resultDiv.innerHTML = `<div class="alert alert-danger">❌ Error al guardar el progreso</div>`;
            submitBtn.disabled = false;
            submitBtn.textContent = 'Verificar Completado';
        });
    } else {
        resultDiv.innerHTML = `
            <div class="alert alert-warning" style="padding: 15px;">
                ⚠️ Has encontrado <strong>${foundWords}</strong> de <strong>${totalWords}</strong> palabras.
                <br>¡Sigue buscando!
            </div>
        `;
    }
}

// ========== FUNCIONES DE AHORCADO ==========
function initAhorcado(gameContainer) {
    console.log('🎮 Inicializando Ahorcado...');

    const activityId = gameContainer.dataset.activityId;
    const word = gameContainer.dataset.word;
    const hint = gameContainer.dataset.hint;
    const maxAttempts = parseInt(gameContainer.dataset.maxAttempts);

    if (!word) {
        console.error('❌ No hay palabra definida');
        return;
    }

    let attempts = 0;
    let guessedLetters = [];
    let wordArray = word.split('');

    document.getElementById(`hint-${activityId}`).textContent = hint || 'Sin pista';
    document.getElementById(`attempts-${activityId}`).textContent = maxAttempts;

    updateWordDisplay();

    const keyboard = document.getElementById(`keyboard-${activityId}`);
    const letters = 'ABCDEFGHIJKLMNÑOPQRSTUVWXYZ';

    letters.split('').forEach(letter => {
        const btn = document.createElement('button');
        btn.textContent = letter;
        btn.className = 'letter-btn';
        btn.onclick = () => guessLetter(letter, btn);
        keyboard.appendChild(btn);
    });

    function guessLetter(letter, btn) {
        if (guessedLetters.includes(letter)) return;

        guessedLetters.push(letter);
        btn.disabled = true;
        btn.classList.add('used');

        if (wordArray.includes(letter)) {
            btn.classList.add('correct');
            updateWordDisplay();
            checkWin();
        } else {
            btn.classList.add('incorrect');
            attempts++;
            updateAttemptsDisplay();
            showHangmanPart(attempts - 1);
            checkLoss();
        }
    }

    function updateWordDisplay() {
        const display = document.getElementById(`word-display-${activityId}`);
        display.innerHTML = wordArray.map(letter => {
            return guessedLetters.includes(letter)
                ? `<span class="letter revealed">${letter}</span>`
                : `<span class="letter hidden">_</span>`;
        }).join('');
    }

    function updateAttemptsDisplay() {
        document.getElementById(`attempts-${activityId}`).textContent = maxAttempts - attempts;
    }

    function showHangmanPart(partIndex) {
        const part = gameContainer.querySelector(`.hangman-part[data-part="${partIndex}"]`);
        if (part) part.style.display = 'block';
    }

    function checkWin() {
        if (wordArray.every(letter => guessedLetters.includes(letter))) {
            const resultDiv = gameContainer.querySelector('.result-message');
            resultDiv.innerHTML = `
                <div class="alert alert-success" style="font-size: 18px; padding: 20px; margin: 20px 0;">
                    <h3>🎉 ¡Felicidades! Adivinaste la palabra</h3>
                    <p style="font-size: 20px; font-weight: bold;">${word}</p>
                </div>
            `;

            keyboard.querySelectorAll('.letter-btn').forEach(btn => btn.disabled = true);

            submitAhorcado(activityId, true);
        }
    }

    function checkLoss() {
        if (attempts >= maxAttempts) {
            const resultDiv = gameContainer.querySelector('.result-message');
            resultDiv.innerHTML = `
                <div class="alert alert-danger" style="font-size: 18px; padding: 20px; margin: 20px 0;">
                    <h3>😞 Game Over</h3>
                    <p>La palabra era: <strong>${word}</strong></p>
                </div>
            `;

            keyboard.querySelectorAll('.letter-btn').forEach(btn => btn.disabled = true);

            const display = document.getElementById(`word-display-${activityId}`);
            display.innerHTML = wordArray.map(letter =>
                `<span class="letter revealed">${letter}</span>`
            ).join('');
        }
    }
}

function submitAhorcado(activityId, success) {
    fetch(`/activities/${activityId}/submit`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        },
        body: JSON.stringify({ success })
    })
    .then(res => res.json())
    .then(data => {
        console.log('✅ Ahorcado guardado:', data);
        if (data.created) {
            updateProgressBar();
        }
    })
    .catch(error => console.error('Error:', error));
}
// ========== FUNCIONES DE CRUCIGRAMA ==========
function initCrucigrama(gameContainer) {
    console.log('🎮 Inicializando Crucigrama...');
    console.log('Game container:', gameContainer);

    if (!gameContainer) {
        console.error('❌ Game container es null');
        return;
    }

    const activityId = gameContainer.dataset.activityId;
    const wordsData = gameContainer.dataset.words;
    const size = parseInt(gameContainer.dataset.size);

    console.log('Activity ID:', activityId);
    console.log('Size:', size);
    console.log('Words data (raw):', wordsData);
    console.log('Type of words data:', typeof wordsData);

    if (!wordsData) {
        console.error('❌ No hay palabras definidas en data-words');
        console.log('Atributos del gameContainer:', gameContainer.attributes);
        return;
    }

    let words;
    try {
        words = JSON.parse(wordsData);
        console.log('✅ Palabras parseadas exitosamente:', words);
        console.log('Número de palabras:', words.length);
    } catch(e) {
        console.error('❌ Error al parsear palabras:', e);
        console.error('Contenido que intentó parsear:', wordsData);
        return;
    }

    if (!words || words.length === 0) {
        console.error('❌ Array de palabras vacío o undefined');
        return;
    }

    console.log('🔨 Creando grilla del crucigrama...');

    const { grid, placements } = createCrucigramaGrid(size, words);

    console.log('📊 Grilla creada. Placements:', placements.length);

    console.log('🎨 Renderizando grilla...');
    renderCrucigramaGrid(activityId, grid, size, placements);

    console.log('📝 Renderizando pistas...');
    renderCrucigramaClues(activityId, words, placements);

    console.log('✅ Crucigrama inicializado completamente');
}

function createCrucigramaGrid(size, words) {
    const grid = Array(size).fill(null).map(() =>
        Array(size).fill(null).map(() => ({ letter: '', editable: false, wordIndex: -1 }))
    );

    const placements = [];

    words.forEach((wordData, index) => {
        const word = wordData.word.toUpperCase();
        const direction = wordData.direction;
        const wordLength = word.length;

        let placed = false;
        let attempts = 0;
        const maxAttempts = 100;

        while (!placed && attempts < maxAttempts) {
            let row, col;

            if (direction === 'horizontal') {
                row = Math.floor(Math.random() * size);
                col = Math.floor(Math.random() * (size - wordLength + 1));

                let canPlace = true;
                for (let i = 0; i < wordLength; i++) {
                    if (grid[row][col + i].editable && grid[row][col + i].letter !== word[i]) {
                        canPlace = false;
                        break;
                    }
                }

                if (canPlace) {
                    for (let i = 0; i < wordLength; i++) {
                        grid[row][col + i] = {
                            letter: word[i],
                            editable: true,
                            wordIndex: index,
                            direction: 'horizontal'
                        };
                    }
                    placements.push({ index, row, col, direction, word, clue: wordData.clue });
                    placed = true;
                    console.log(`✅ Palabra "${word}" colocada en (${row}, ${col}) horizontal`);
                }
            } else {
                row = Math.floor(Math.random() * (size - wordLength + 1));
                col = Math.floor(Math.random() * size);

                let canPlace = true;
                for (let i = 0; i < wordLength; i++) {
                    if (grid[row + i][col].editable && grid[row + i][col].letter !== word[i]) {
                        canPlace = false;
                        break;
                    }
                }

                if (canPlace) {
                    for (let i = 0; i < wordLength; i++) {
                        grid[row + i][col] = {
                            letter: word[i],
                            editable: true,
                            wordIndex: index,
                            direction: 'vertical'
                        };
                    }
                    placements.push({ index, row, col, direction, word, clue: wordData.clue });
                    placed = true;
                    console.log(`✅ Palabra "${word}" colocada en (${row}, ${col}) vertical`);
                }
            }

            attempts++;
        }

        if (!placed) {
            console.warn(`⚠️ No se pudo colocar la palabra "${word}" después de ${maxAttempts} intentos`);
        }
    });

    return { grid, placements };
}

function renderCrucigramaGrid(activityId, grid, size, placements) {
    const gridContainer = document.getElementById(`crucigrama-grid-${activityId}`);

    if (!gridContainer) {
        console.error('❌ No se encontró el contenedor de la grilla');
        return;
    }

    let html = '<table class="crossword-table">';

    for (let i = 0; i < size; i++) {
        html += '<tr>';
        for (let j = 0; j < size; j++) {
            const cell = grid[i][j];
            if (cell.editable) {
                let wordNumber = '';
                const placement = placements.find(p => p.row === i && p.col === j);
                if (placement) {
                    wordNumber = `<span class="cell-number">${placement.index + 1}</span>`;
                }

                html += `
                    <td class="crossword-cell editable" data-row="${i}" data-col="${j}" data-answer="${cell.letter}">
                        ${wordNumber}
                        <input type="text" maxlength="1" class="cell-input" data-row="${i}" data-col="${j}">
                    </td>
                `;
            } else {
                html += '<td class="crossword-cell blocked"></td>';
            }
        }
        html += '</tr>';
    }
    html += '</table>';

    gridContainer.innerHTML = html;
    console.log('✅ Grilla renderizada');

    gridContainer.querySelectorAll('.cell-input').forEach(input => {
        input.addEventListener('input', function() {
            this.value = this.value.toUpperCase();

            if (this.value.length === 1) {
                const row = parseInt(this.dataset.row);
                const col = parseInt(this.dataset.col);

                const nextInput = gridContainer.querySelector(
                    `.cell-input[data-row="${row}"][data-col="${col + 1}"]`
                ) || gridContainer.querySelector(
                    `.cell-input[data-row="${row + 1}"][data-col="${col}"]`
                );

                if (nextInput) nextInput.focus();
            }
        });

        input.addEventListener('keydown', function(e) {
            if (e.key === 'Backspace' && this.value === '') {
                const row = parseInt(this.dataset.row);
                const col = parseInt(this.dataset.col);

                const prevInput = gridContainer.querySelector(
                    `.cell-input[data-row="${row}"][data-col="${col - 1}"]`
                ) || gridContainer.querySelector(
                    `.cell-input[data-row="${row - 1}"][data-col="${col}"]`
                );

                if (prevInput) {
                    prevInput.focus();
                    prevInput.value = '';
                }
            }
        });
    });
}

function renderCrucigramaClues(activityId, words, placements) {
    const horizontalList = document.getElementById(`clues-horizontal-${activityId}`);
    const verticalList = document.getElementById(`clues-vertical-${activityId}`);

    if (!horizontalList || !verticalList) {
        console.error('❌ No se encontraron las listas de pistas');
        return;
    }

    horizontalList.innerHTML = '';
    verticalList.innerHTML = '';

    placements.forEach((placement) => {
        const li = document.createElement('li');
        li.textContent = `${placement.index + 1}. ${placement.clue} (${placement.word.length} letras)`;

        if (placement.direction === 'horizontal') {
            horizontalList.appendChild(li);
        } else {
            verticalList.appendChild(li);
        }
    });

    console.log('✅ Pistas renderizadas');
}

function checkCrucigramaCompletion(activityId) {
    const grid = document.getElementById(`crucigrama-grid-${activityId}`);
    const cells = grid.querySelectorAll('.crossword-cell.editable');
    const resultDiv = grid.closest('.crucigrama-game').querySelector('.result-message');
    const submitBtn = grid.closest('.crucigrama-game').querySelector('.btn-submit');

    let correct = 0;
    let total = cells.length;

    cells.forEach(cell => {
        cell.classList.remove('correct', 'incorrect');
    });

    cells.forEach(cell => {
        const input = cell.querySelector('.cell-input');
        const answer = cell.dataset.answer;

        if (input && input.value.toUpperCase() === answer) {
            correct++;
            cell.classList.add('correct');
        } else if (input && input.value !== '') {
            cell.classList.add('incorrect');
        }
    });

    if (correct === total) {
        resultDiv.innerHTML = `
            <div class="alert alert-success" style="font-size: 18px; padding: 20px; margin: 20px 0;">
                <h3>🎉 ¡Crucigrama completado correctamente!</h3>
                <p>Todas las respuestas son correctas</p>
                <small style="display: block; margin-top: 10px; opacity: 0.8;">
                    Tu progreso ha sido guardado.
                </small>
            </div>
        `;

        submitBtn.disabled = true;
        submitBtn.textContent = 'Completado ✓';

        fetch(`/activities/${activityId}/submit`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ completed: true })
        })
        .then(res => res.json())
        .then(data => {
            console.log('✅ Crucigrama guardado:', data);
            if (data.created) {
                updateProgressBar();
            }
        })
        .catch(error => {
            console.error('Error al guardar:', error);
        });
    } else {
        resultDiv.innerHTML = `
            <div class="alert alert-warning" style="padding: 15px;">
                ⚠️ Tienes <strong>${correct}</strong> de <strong>${total}</strong> respuestas correctas.
                <br>Revisa las celdas marcadas en rojo.
            </div>
        `;
    }
}
</script>

<script>
// ========== SECUENCIA DE BIENVENIDA ==========
const welcomeSequence = [
    {
        turtle: 'toby',
        audio: "{{ asset('videos/welcome/audio1.mp3') }}"  // "Hola soy Toby"
    },
    {
        turtle: 'mely',
        audio: "{{ asset('videos/welcome/audio2.mp3') }}"  // "Y yo soy Mely..."
    },
    {
        turtle: 'toby',
        audio: "{{ asset('videos/welcome/audio3.mp3') }}"  // "Para esto solo..."
    },
    {
        turtle: 'mely',
        audio: "{{ asset('videos/welcome/audio4.mp3') }}"  // "Disfruta el curso"
    }
];

let currentStepIndex = 0;
let currentAudio = null;
let isWelcomeActive = true;

function resetTurtles() {
    ['toby', 'mely'].forEach(turtle => {
        const staticEl = document.getElementById(`welcome-${turtle}-static`);
        const videoEl = document.getElementById(`welcome-${turtle}-video`);

        if (!staticEl || !videoEl) return;

        videoEl.classList.remove('welcome-active'); // Corregido
        videoEl.pause();

        staticEl.classList.remove('welcome-hidden'); // Corregido
        staticEl.classList.add('welcome-active');    // Aseguramos que se vea
    });
}

function showWelcomeModal() {
    const modal = document.getElementById('welcomeModal');
    if (!modal) return; // bienvenida desactivada en este curso
    modal.style.display = 'flex';

    resetTurtles();

    // 👇 ESPERA interacción
    modal.addEventListener('click', startSequence, { once: true });
}

function startSequence() {
    playWelcomeStep(0);
}

function playWelcomeStep(index) {
    if (!isWelcomeActive) return; // 🔴 DETENER TODO

    if (index >= welcomeSequence.length) {
        setTimeout(() => { closeWelcomeModal(); }, 1000);
        return;
    }

    currentStepIndex = index;
    const step = welcomeSequence[index];
    const activeTurtle = step.turtle;
    const inactiveTurtle = activeTurtle === 'toby' ? 'mely' : 'toby';

    // Activa la tortuga que habla
    const activeStatic = document.getElementById(`welcome-${activeTurtle}-static`);
    const activeVideo = document.getElementById(`welcome-${activeTurtle}-video`);

    activeStatic.classList.remove('welcome-active');
    activeStatic.classList.add('welcome-hidden');
    activeVideo.classList.add('welcome-active');
    activeVideo.play();

    // Desactiva la otra
    const inactiveStatic = document.getElementById(`welcome-${inactiveTurtle}-static`);
    const inactiveVideo = document.getElementById(`welcome-${inactiveTurtle}-video`);

    inactiveVideo.classList.remove('welcome-active');
    inactiveVideo.pause();
    inactiveStatic.classList.add('welcome-active');
    inactiveStatic.classList.remove('welcome-hidden');

    if (currentAudio) { currentAudio.pause(); }

    currentAudio = new Audio(step.audio);
    // La boca de la tortuguita sigue al audio (partials/tortugas)
    if (window.umiTortugas) window.umiTortugas.sincronizarBienvenida(currentAudio, activeVideo);
    currentAudio.onended = () => {
    if (!isWelcomeActive) return; // 🔴 DETENER

    activeVideo.classList.remove('welcome-active');
    activeVideo.pause();
    activeStatic.classList.add('welcome-active');
    activeStatic.classList.remove('welcome-hidden');

    setTimeout(() => {
        if (isWelcomeActive) {
            playWelcomeStep(index + 1);
        }
    }, 500);
};

    currentAudio.play().catch(e => console.error("Error al reproducir audio:", e));
}

function closeWelcomeModal() {
    isWelcomeActive = false; // 🔴 CORTA TODO

    if (currentAudio) {
        currentAudio.pause();
        currentAudio = null;
    }

    document.getElementById('welcome-toby-video').pause();
    document.getElementById('welcome-mely-video').pause();

    const modal = document.getElementById('welcomeModal');
    modal.style.display = 'none';

    sessionStorage.setItem('welcomeSeen', 'true');
}

// Auto-mostrar modal al cargar la página (solo una vez por sesión)
document.addEventListener('DOMContentLoaded', function() {
    const alreadySeen = sessionStorage.getItem('welcomeSeen');

    if (!alreadySeen) {
        showWelcomeModal();
    }
});

</script>

<script> //JS listas
document.addEventListener("DOMContentLoaded", function () {

    const departments = @json($departments);

    // CLICK EN DEPARTAMENTO
    document.querySelectorAll('.dept-card-modal').forEach(card => {
        card.addEventListener('click', function () {

            let deptId = this.dataset.id;

            // Activar selección
            document.querySelectorAll('.dept-card-modal')
                .forEach(c => c.classList.remove('active-card'));

            this.classList.add('active-card');

            let dept = departments.find(d => d.id == deptId);

            let html = '';

            if (!dept || !dept.workstations || dept.workstations.length === 0) {
                html = `<div class="empty">No hay puestos</div>`;
            } else {
                dept.workstations.forEach(w => {
                    html += `
                        <div class="card work-card-modal" data-id="${w.id}">
                            ${w.name}
                        </div>
                    `;
                });
            }

            document.getElementById('workstations-modal').innerHTML = html;

            // Reset participantes
            document.getElementById('participants-modal').innerHTML =
                `<div class="empty">Selecciona un puesto</div>`;

            attachWorkEvents(dept);
        });
    });

    // EVENTOS DE PUESTOS
    function attachWorkEvents(dept) {

        document.querySelectorAll('.work-card-modal').forEach(card => {
            card.addEventListener('click', function () {

                let workId = this.dataset.id;

                document.querySelectorAll('.work-card-modal')
                    .forEach(c => c.classList.remove('active-card'));

                this.classList.add('active-card');

                let workstation = dept.workstations.find(w => w.id == workId);

                let html = '';

                if (!workstation || !workstation.participants || workstation.participants.length === 0) {
                    html = `<div class="empty">No hay participantes</div>`;
                } else {

                    html += `<strong>${dept.name} - ${workstation.name}</strong>`;

                    workstation.participants.forEach(p => {
                        html += `
                            <div class="card">
                                ${p.name}
                            </div>
                        `;
                    });
                }

                document.getElementById('participants-modal').innerHTML = html;
            });
        });
    }

});
</script>

<script>
function openGuide(url) {
    window.open(url, '_blank');
}

function showNoGuideMessage() {
    alert("Este curso no cuenta con una guía disponible 📭");
}
</script>

<script>
// VIRTUAL: mostrar la lista de participantes de un período (como los horarios de presencial)
function mostrarPeriodo(periodId) {
    const src = document.getElementById('period-table-data-' + periodId);
    const box = document.getElementById('period-table-container');
    if (!src || !box) return;
    document.querySelectorAll('.content-panel').forEach((p) => p.style.display = 'none');
    document.getElementById('period-table-title').textContent = src.dataset.title || '';
    document.getElementById('period-table-body').innerHTML = src.innerHTML;
    const pdf = document.getElementById('period-pdf');
    if (pdf) {
        pdf.href = src.dataset.pdf;
        pdf.style.display = Number(src.dataset.total) ? 'inline-flex' : 'none';
    }
    box.style.display = 'block';
    document.querySelectorAll('.period-item').forEach((el) => el.classList.toggle('is-selected', el.dataset.periodId === String(periodId)));
}

// Regresar al contenido del curso (temas)
function ocultarPeriodo(irAlTema) {
    const box = document.getElementById('period-table-container');
    if (!box || box.style.display === 'none') return;
    box.style.display = 'none';
    document.querySelectorAll('.period-item').forEach((el) => el.classList.remove('is-selected'));
    if (irAlTema) {
        const link = document.querySelector('.syllabus-link.active') || document.querySelector('.syllabus-link');
        if (link) link.click();
    }
}

// Al usar el temario o los botones Anterior / Autoplay / Siguiente se oculta la lista
document.addEventListener('click', (e) => {
    if (e.target.closest('.syllabus-link, #btnPrev, #btnNext, #btnAutoplay')) ocultarPeriodo(false);
}, true);
</script>
<style>
    .file-viewer > div[style*="overflow: auto"] {
        max-height: none !important;
        overflow: hidden !important;
        background: #ffffff !important;
        border-radius: 10px;
    }
    .file-viewer canvas[data-pdf-id] {
        width: 100% !important;
        height: auto !important;
        display: block !important;
    }

    /* Visor PDF de Temas/Subtemas: controles junto al título y descripción. */
    .content-panel-heading-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 18px;
        width: 100%;
        margin-bottom: 16px;
    }
    .content-panel-heading-copy {
        flex: 1 1 auto;
        min-width: 0;
    }
    .content-panel-heading-copy h2 {
        margin: 0 0 6px !important;
    }
    .content-panel-heading-copy p {
        margin: 0 !important;
    }
    .content-panel-heading-row .pdf-heading-navigation {
        flex: 0 1 440px;
        min-width: 315px;
        gap: 10px;
        margin: 0 !important;
        padding: 9px 12px !important;
        border-radius: 9px;
    }
    .content-panel-heading-row .pdf-heading-navigation .exam-nav-btn {
        flex: 0 0 auto;
        padding: 8px 12px;
        white-space: nowrap;
        font-size: .88rem;
    }
    .content-panel-heading-row .pdf-heading-navigation .question-counter {
        flex: 1 1 auto;
        min-width: 0;
        text-align: center;
        white-space: nowrap;
        font-size: .88rem;
    }
    @media (max-width: 780px) {
        .content-panel-heading-row {
            flex-direction: column;
            gap: 12px;
        }
        .content-panel-heading-row .pdf-heading-navigation {
            width: 100%;
            min-width: 0;
            flex: 0 0 auto;
        }
    }
</style>
<style>
    /* El personaje queda fijo en la pantalla de UMI, sin saltos ni flotación externa. */
    #turtle-mascot {
        position: fixed !important;
        right: 24px !important;
        bottom: 24px !important;
        left: auto !important;
        top: auto !important;
        z-index: 999999 !important;
        display: block;
        width: max-content !important;
        max-width: calc(100vw - 24px) !important;
        max-height: calc(100vh - 24px) !important;
        overflow: visible !important;
        pointer-events: auto !important;
        touch-action: none !important;
        user-select: none !important;
        -webkit-user-select: none !important;
        cursor: grab !important;
        animation: none !important;
        transform: none !important;
    }

    #turtle-mascot.is-dragging {
        cursor: grabbing !important;
        transition: none !important;
    }

    #turtle-mascot .turtle-wrapper {
        position: relative !important;
        transform: none !important;
        animation: none !important;
        transition: none !important;
        will-change: auto !important;
        overflow: visible !important;
        pointer-events: auto !important;
    }

    #turtle-mascot .turtle-video {
        display: block !important;
        max-width: calc(100vw - 24px) !important;
        max-height: calc(100vh - 24px) !important;
        object-fit: contain !important;
        background: transparent !important;
        pointer-events: auto !important;
        cursor: grab !important;
        animation: none !important;
    }

    #turtle-mascot.is-dragging .turtle-video { cursor: grabbing !important; }

    /* No se muestran globos, reacciones ni emojis sobre el personaje. */
    #turtle-mascot .turtle-mood-bubble,
    .turtle-mood-bubble {
        display: none !important;
        visibility: hidden !important;
        opacity: 0 !important;
    }
</style>

<script>
(function initUmiInstructorDrag() {
    if (window.__umiInstructorDragReady) return;
    window.__umiInstructorDragReady = true;

    let draggedElement = null;
    let pointerId = null;
    let offsetX = 0;
    let offsetY = 0;

    const viewportSize = () => ({
        width: document.documentElement.clientWidth || window.innerWidth,
        height: document.documentElement.clientHeight || window.innerHeight
    });

    function clampInstructorToViewport(element) {
        if (!element || !element.isConnected) return;
        const rect = element.getBoundingClientRect();
        if (!rect.width || !rect.height) return;
        const viewport = viewportSize();
        const margin = 8;
        const maxLeft = Math.max(margin, viewport.width - rect.width - margin);
        const maxTop = Math.max(margin, viewport.height - rect.height - margin);
        const left = Math.min(Math.max(rect.left, margin), maxLeft);
        const top = Math.min(Math.max(rect.top, margin), maxTop);
        element.style.setProperty('left', `${left}px`, 'important');
        element.style.setProperty('top', `${top}px`, 'important');
        element.style.setProperty('right', 'auto', 'important');
        element.style.setProperty('bottom', 'auto', 'important');
    }

    document.addEventListener('pointerdown', function (event) {
        const element = event.target.closest && event.target.closest('#turtle-mascot');
        if (!element || !element.classList.contains('active')) return;
        if (event.pointerType === 'mouse' && event.button !== 0) return;

        const rect = element.getBoundingClientRect();
        if (!rect.width || !rect.height) return;

        draggedElement = element;
        pointerId = event.pointerId;
        offsetX = event.clientX - rect.left;
        offsetY = event.clientY - rect.top;

        // Cambia de anclaje right/bottom a coordenadas left/top sin que el personaje salte.
        element.style.setProperty('left', `${rect.left}px`, 'important');
        element.style.setProperty('top', `${rect.top}px`, 'important');
        element.style.setProperty('right', 'auto', 'important');
        element.style.setProperty('bottom', 'auto', 'important');
        element.dataset.umiUserMoved = '1';
        element.classList.add('is-dragging');
        try { element.setPointerCapture(event.pointerId); } catch (_) {}
        event.preventDefault();
    }, { passive: false });

    document.addEventListener('pointermove', function (event) {
        if (!draggedElement || event.pointerId !== pointerId) return;
        const viewport = viewportSize();
        const width = draggedElement.getBoundingClientRect().width;
        const height = draggedElement.getBoundingClientRect().height;
        const margin = 8;
        const maxLeft = Math.max(margin, viewport.width - width - margin);
        const maxTop = Math.max(margin, viewport.height - height - margin);
        const left = Math.min(Math.max(event.clientX - offsetX, margin), maxLeft);
        const top = Math.min(Math.max(event.clientY - offsetY, margin), maxTop);
        draggedElement.style.setProperty('left', `${left}px`, 'important');
        draggedElement.style.setProperty('top', `${top}px`, 'important');
        event.preventDefault();
    }, { passive: false });

    function finishDrag(event) {
        if (!draggedElement) return;
        if (event && pointerId !== null && event.pointerId !== pointerId) return;
        const element = draggedElement;
        element.classList.remove('is-dragging');
        try { if (pointerId !== null) element.releasePointerCapture(pointerId); } catch (_) {}
        draggedElement = null;
        pointerId = null;
    }

    document.addEventListener('pointerup', finishDrag);
    document.addEventListener('pointercancel', finishDrag);

    window.addEventListener('resize', function () {
        const element = document.getElementById('turtle-mascot');
        if (element && element.dataset.umiUserMoved === '1') {
            clampInstructorToViewport(element);
        }
    });
})();
</script>




{{-- UMI HOTFIX: tamaño real del instructor humano (evita overrides globales) --}}
<style>
    /* El estilo anterior limitaba el tamaño con reglas de viewport y !important.
       Estas reglas fijan un tamaño intermedio para los humanos y evitan que reglas globales lo sobrescriban. */
    #turtle-mascot[data-instructor="instructor_male"] .turtle-video,
    #turtle-mascot[data-instructor="instructor_female"] .turtle-video {
        display: block !important;
        width: auto !important;
        height: 220px !important;
        max-width: 160px !important;
        max-height: 220px !important;
        min-width: 0 !important;
        min-height: 0 !important;
        object-fit: contain !important;
        background: transparent !important;
    }
</style>

@endsection
