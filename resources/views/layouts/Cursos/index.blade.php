@extends('layouts.app')

@section('title', 'Cursos - ' . session('active_institution_name'))

@vite(['resources/css/Cursos/courses.css', 'resources/js/app.js'])

@section('content')
<div class="courses-wrapper">
    <!-- Header -->
    <div class="courses-header">
        <div>
            <h1 class="courses-title">Cursos Disponibles</h1>
            <p class="courses-subtitle">
                @if(Auth::user()->hasAnyActiveRole(['master', 'docente', 'gerente_capacitacion']))
                    Gestiona y crea cursos para los estudiantes
                @else
                    Explora y inscríbete a los cursos disponibles
                @endif
            </p>
        </div>

        @if(Auth::user()->hasAnyActiveRole(['master', 'docente', 'gerente_capacitacion']))
            <button onclick="window.location.href='{{ route('courses.create') }}'" class="btn-create">
               + Crear Curso
            </button>
        @endif
    </div>

    {{-- Mensaje al crear/editar un curso (mismo estilo que Horarios) --}}
    @if(session('success'))
        <div style="padding: 15px; background-color: #dcfce7; color: #166534; border-radius: 8px; margin-bottom: 20px; border-left: 5px solid #22c55e;">
            <i class="fas fa-check-circle"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div style="padding: 15px; background-color: #fee2e2; color: #991b1b; border-radius: 8px; margin-bottom: 20px; border-left: 5px solid #ef4444;">
            <i class="fas fa-circle-exclamation"></i> {{ session('error') }}
        </div>
    @endif

    <!-- Grid de cursos -->
    <div class="courses-container">
        @forelse ($course as $courses)
            <div class="course-card {{ !$courses->active ? 'course-disabled' : '' }}">
                @php
                    // Etiqueta de modalidad (misma que en las tarjetas del curso híbrido)
                    [$modIcono, $modTexto] = match($courses->modality) {
                        'virtual'    => ['fa-solid fa-computer', 'Virtual'],
                        'presencial' => ['fa-solid fa-user', 'Presencial'],
                        'hibrida'    => ['fa-solid fa-book-open-reader', 'Híbrido'],
                        default      => ['fa-solid fa-book', ucfirst((string) $courses->modality)],
                    };
                @endphp
                <a href="{{ route('course.show', $courses) }}" class="course-card-show">
                    <div class="course-img-wrap">
                        <img src="{{ $courses->image ? asset('storage/' . $courses->image) : asset('images/curso-default.jpg') }}"
                             onerror="this.onerror=null; this.src='{{ asset('images/curso-default.jpg') }}';"
                             alt="Imagen del curso">
                        <span class="course-mod-badge"><i class="{{ $modIcono }}"></i> {{ $modTexto }}</span>
                    </div>
                    <div class="course-info">
                        <h3 class="course-title">{{ $courses->title }}</h3>
                        <p class="course-description">{{ $courses->description }}</p>
                        <div class="course-meta">
                            @if (session('active_institution_name') == 'Universidad Mundo Imperial')
                                <span>Créditos: {{ $courses->credits }}</span>
                                <span>Horas: {{ $courses->hours }}</span>
                            @else
                                <span>Horas: {{ $courses->hours }}</span>
                            @endif

                        </div>
                </a>

                    <div class="btn-display">

                       {{-- Gestionar Horarios (presencial): no lo ve el anfitrión/alumno --}}
                        @if($courses->modality === 'presencial' && Auth::user()->hasAnyActiveRole(['master', 'docente', 'gerente_capacitacion', 'gerente_th']))
                            <a href="{{ route('courses.sessions.index', $courses) }}" class="btn-action" title="Horarios">
                                <i class="fa-regular fa-clock"></i>
                            </a>
                        @endif

                        {{-- Estadísticas (híbrido) --}}
                        @if($courses->modality === 'hibrida')
                            @can('update', $courses)
                                <a href="{{ route('courses.stats', $courses) }}" class="btn-action" title="Estadísticas">
                                    <i class="fa-solid fa-chart-column"></i>
                                </a>
                            @endcan
                        @endif

                        {{-- Lista de vigencias (solo cursos virtuales y solo quien los administra) --}}
                         @if($courses->modality === 'virtual' && Auth::user()->hasAnyActiveRole(['master', 'docente', 'gerente_capacitacion']))
                        <a href="{{ route('courses.periods.index', $courses) }}" class="btn-action" title="Vigencia/Listas">
                        <i class="fa-solid fa-clipboard-user"></i>
                        </a>
                        @endif

                        {{-- EDITAR --}}
                        @can('update', $courses)
                            <a href="{{ route('courses.edit', $courses) }}" class="btn-edit">
                                <img src="{{asset('images/icons/pen-to-square-solid-full.svg')}}"
                                alt=""
                                style="width:27px;height:27px"
                                loading="lazy">
                            </a>
                        @endcan
                        {{--ELIMINAR --}}
                        @can('delete', $courses)
                            @php
                                // Texto de la advertencia según el tipo de curso
                                $padres = $courses->parentHybridCourses->pluck('title');
                                $avisoEliminar = $courses->modality === 'hibrida'
                                    ? 'Se eliminará el curso híbrido. Sus cursos no se borran.'
                                    : ($padres->isNotEmpty()
                                        ? 'También se quitará del curso híbrido: ' . $padres->join(', ') . '. No se puede deshacer.'
                                        : 'Se eliminará el curso y su información. No se puede deshacer.');
                            @endphp
                            <form id="delete-course-form-{{ $courses->id }}" action="{{ route('courses.destroy', $courses) }}" method="POST">
                               @csrf
                               @method('DELETE')

                                <button type="button"
                                    class="btn-delete"
                                    title="Eliminar"
                                    onclick="confirmarEliminarCurso('delete-course-form-{{ $courses->id }}', @js($courses->title), @js($avisoEliminar))">
                                    <img src="{{asset('images/icons/Vector.svg')}}"
                                    alt=""
                                    style="width:27px;height:19px"
                                    loading="lazy">
                                </button>
                            </form>
                        @endcan

                    </div>
                </div>
            </div>
        @empty
            <div class="no-courses-message">
                <p>Aún no hay cursos disponibles. ¡Vuelve pronto!</p>
            </div>
        @endforelse
    </div>
</div>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
    /* Etiqueta de modalidad sobre la imagen (antes era el ícono de la esquina inferior) */
    .course-img-wrap { position: relative; }
    .course-img-wrap img { display: block; }
    .course-mod-badge { position: absolute; top: 12px; left: 12px; background: rgba(13, 34, 64, .85); color: #fff; font-size: .78rem; font-weight: 700; padding: 4px 10px; border-radius: 99px; display: inline-flex; align-items: center; gap: 6px; line-height: 1.4; }
</style>

<script>
// Inscripción a cursos
function enrollInCourse(courseId) {
    if (!confirm('¿Estás seguro de que quieres inscribirte a este curso?')) {
        return;
    }

    fetch(`/courses/${courseId}/enroll`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            location.reload();
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al inscribirse al curso');
    });
}

// Desinscripción de cursos
function unenrollFromCourse(courseId) {
    if (!confirm('¿Estás seguro de que quieres desinscribirte de este curso?')) {
        return;
    }

    fetch(`/courses/${courseId}/unenroll`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            location.reload();
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al desinscribirse del curso');
    });
}
</script>

{{-- MODAL: ADVERTENCIA AL ELIMINAR CURSO (mismo diseño que en Horarios) --}}
<div id="deleteCourseModal" class="umi-confirm-overlay" role="dialog" aria-modal="true" aria-labelledby="deleteCourseTitle" aria-hidden="true">
    <div class="umi-confirm-box">
        <div class="umi-confirm-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
        <h5 id="deleteCourseTitle">¿Eliminar este curso?</h5>
        <p class="umi-confirm-info"><strong id="deleteCourseInfo"></strong></p>
        <p class="umi-confirm-text" id="deleteCourseText"></p>
        <div class="umi-confirm-actions">
            <button type="button" id="btnCancelDeleteCourse" class="umi-confirm-cancel">Cancelar</button>
            <button type="button" id="btnConfirmDeleteCourse" class="umi-confirm-danger"><i class="fa-solid fa-triangle-exclamation"></i> Sí, eliminar</button>
        </div>
    </div>
</div>

<style>
    .umi-confirm-overlay { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; box-sizing: border-box; z-index: 9999; display: none; align-items: center; justify-content: center; background: rgba(13, 34, 64, .45); padding: 16px; }
    .umi-confirm-overlay.is-open { display: flex; }
    .umi-confirm-box { width: 100%; max-width: 420px; background: #fff; border-radius: 12px; padding: 28px; text-align: center; box-shadow: 0 12px 35px rgba(13, 34, 64, .25); }
    .umi-confirm-icon { font-size: 42px; color: #dc3545; line-height: 1; margin-bottom: 12px; }
    .umi-confirm-box h5 { font-weight: 700; color: #0d2240; margin: 0 0 10px; font-size: 1.2rem; }
    .umi-confirm-info { margin: 0 0 6px; color: #444; }
    .umi-confirm-text { margin: 0; color: #666; font-size: .92rem; }
    .umi-confirm-actions { display: flex; justify-content: center; gap: 10px; margin-top: 22px; }
    .umi-confirm-actions button { min-width: 120px; padding: 9px 16px; border-radius: 7px; font-weight: 600; cursor: pointer; }
    .umi-confirm-cancel { background: #fff; color: #0d2240; border: 1px solid #0d2240; }
    .umi-confirm-cancel:hover { background: #f1f4f9; }
    .umi-confirm-danger { background: #dc3545; color: #fff; border: 1px solid #dc3545; }
    .umi-confirm-danger:hover { background: #c82333; }
    .umi-confirm-danger i { margin-right: 6px; }
    .umi-confirm-danger:disabled { opacity: .7; cursor: wait; }
</style>

<script>
(function () {
    // Si se regresa a esta página sin recargar, quita el cuadro viejo que se quedó en <body>
    document.querySelectorAll('body > #deleteCourseModal').forEach((viejo) => viejo.remove());
    const overlay = document.getElementById('deleteCourseModal');
    // Se mueve al <body> para que quede centrado en la pantalla
    // (si queda dentro de un contenedor con animación, "fixed" se mide desde ese contenedor)
    document.body.appendChild(overlay);
    const btnConfirm = document.getElementById('btnConfirmDeleteCourse');
    const btnCancel = document.getElementById('btnCancelDeleteCourse');
    let formId = null;

    function cerrar() {
        overlay.classList.remove('is-open');
        overlay.setAttribute('aria-hidden', 'true');
        formId = null;
    }

    window.confirmarEliminarCurso = function (id, titulo, texto) {
        formId = id;
        document.getElementById('deleteCourseInfo').textContent = titulo || '';
        document.getElementById('deleteCourseText').textContent = texto || '';
        btnConfirm.disabled = false;
        btnConfirm.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> Sí, eliminar';
        overlay.classList.add('is-open');
        overlay.setAttribute('aria-hidden', 'false');
        btnCancel.focus();
    };

    btnCancel.addEventListener('click', cerrar);
    overlay.addEventListener('click', (e) => { if (e.target === overlay) cerrar(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && overlay.classList.contains('is-open')) cerrar(); });
    btnConfirm.addEventListener('click', () => {
        const form = formId && document.getElementById(formId);
        if (!form) return cerrar();
        btnConfirm.disabled = true;
        btnConfirm.textContent = 'Eliminando…';
        form.submit();
    });
})();
</script>
@endsection