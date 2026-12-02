{{--
    Curso VIRTUAL terminado (revisión del 2 de diciembre).
    Cuando el participante ya hizo el examen final, ya no entra a los temas:
    solo ve su resultado y sus respuestas.
--}}
@extends('layouts.app')

@section('title', $course->title)

@section('content')
@php
    // Salir: al híbrido si vino de ahí, a Mis Reconocimientos si vino de ahí, si no a Cursos
    $urlSalir = route('Cursos.index');
    $hibridoOrigen = request()->integer('hibrido');
    if ($hibridoOrigen && $course->parentHybridCourses()->where('courses.id', $hibridoOrigen)->exists()) {
        $urlSalir = route('course.show', array_filter(['course' => $hibridoOrigen, 'desde' => request('desde') === 'reconocimientos' ? 'reconocimientos' : null]));
    } elseif (request('desde') === 'reconocimientos') {
        $urlSalir = route('courses.certificates.index');
    }

    $preguntas = $examen->content['questions'] ?? [];
    $misRespuestas = is_array($resultado->answers ?? null) ? $resultado->answers : [];
    $calificacion = rtrim(rtrim(number_format((float) $resultado->score, 2), '0'), '.');
@endphp

<div class="vr-view">
    <div class="vr-head">
        <h1 class="vr-title">{{ $course->title }}</h1>
        <a href="{{ $urlSalir }}" class="vr-salir"><i class="fa-solid fa-right-from-bracket"></i> Salir</a>
    </div>

    <div class="vr-aviso">
        <div class="vr-aviso-ico"><i class="fa-solid fa-award"></i></div>
        <div>
            <strong>¡Aprobaste el curso!</strong>
            <span>Tu reconocimiento está en Mis Reconocimientos.</span>
        </div>
    </div>

    <div class="vr-resumen">
        <div>
            <span class="vr-label">Calificación del examen</span>
            <strong class="vr-valor">{{ $calificacion }}%</strong>
        </div>
        <div>
            <span class="vr-label">Estado</span>
            <span class="vr-estado">Aprobado</span>
        </div>
        <div>
            <span class="vr-label">Terminado el</span>
            <strong>{{ $resultado->created_at->format('d/m/Y') }}</strong>
        </div>
    </div>

    <h2 class="vr-sub">{{ $examen->title }}</h2>

    @if(empty($misRespuestas))
        {{-- Exámenes hechos antes de guardar respuestas: solo hay calificación --}}
        <div class="vr-nota">Las respuestas de este examen no se guardaron; solo se conserva tu calificación.</div>
    @else
        <ol class="vr-preguntas">
            @foreach($preguntas as $i => $p)
                @php
                    $elegida = $misRespuestas[$i] ?? null;
                    $correcta = $p['correct_answer'] ?? null;
                    $bien = ! is_null($elegida) && (string) $elegida === (string) $correcta;
                @endphp
                <li class="vr-pregunta {{ $bien ? 'is-bien' : 'is-mal' }}">
                    <div class="vr-p-head">
                        <span>{{ $p['question'] ?? '' }}</span>
                        <span class="vr-marca">{!! $bien ? '<i class="fa-solid fa-check"></i> Correcta' : '<i class="fa-solid fa-xmark"></i> Incorrecta' !!}</span>
                    </div>
                    <ul class="vr-opciones">
                        @foreach($p['options'] ?? [] as $j => $opcion)
                            @php
                                $esElegida = ! is_null($elegida) && (string) $elegida === (string) $j;
                                $esCorrecta = (string) $correcta === (string) $j;
                            @endphp
                            <li class="{{ $esCorrecta ? 'es-correcta' : '' }} {{ $esElegida && ! $esCorrecta ? 'es-error' : '' }}">
                                {{ $opcion }}
                                @if($esElegida)<em>Tu respuesta</em>@endif
                                @if($esCorrecta && ! $esElegida)<em>Respuesta correcta</em>@endif
                            </li>
                        @endforeach
                    </ul>
                </li>
            @endforeach
        </ol>
    @endif
</div>

<style>
    .vr-view { max-width: 980px; padding-bottom: 30px; }
    .vr-head { display:flex; align-items:center; justify-content:space-between; gap:14px; margin-bottom:16px; }
    .vr-title { font-size:26px; font-weight:800; color:#1e293b; margin:0; }
    .vr-salir { display:inline-flex; align-items:center; gap:8px; padding:10px 22px; border-radius:10px; background:#1d4ed8; color:#fff !important; font-weight:700; text-decoration:none; white-space:nowrap; }
    .vr-aviso { display:flex; align-items:center; gap:14px; padding:14px 18px; border-radius:12px; background:#dcfce7; border:1px solid #86efac; color:#166534; margin-bottom:14px; }
    .vr-aviso-ico { width:42px; height:42px; border-radius:50%; background:#16a34a; color:#fff; display:flex; align-items:center; justify-content:center; font-size:1.2rem; flex:0 0 auto; }
    .vr-aviso strong { display:block; font-size:1.05rem; }
    .vr-aviso span { font-size:.9rem; }
    .vr-resumen { display:flex; flex-wrap:wrap; gap:24px; background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:16px 20px; margin-bottom:18px; }
    .vr-resumen > div { display:flex; flex-direction:column; gap:4px; min-width:150px; }
    .vr-label { font-size:.8rem; color:#64748b; }
    .vr-valor { font-size:1.6rem; color:#1e293b; }
    .vr-estado { align-self:flex-start; padding:3px 12px; border-radius:99px; background:#dcfce7; color:#166534; font-weight:700; font-size:.85rem; }
    .vr-sub { font-size:1.15rem; color:#1e293b; margin:6px 0 12px; }
    .vr-nota { padding:14px 16px; border-radius:10px; background:#f8fafc; border:1px dashed #cbd5e1; color:#64748b; }
    .vr-preguntas { list-style:decimal; padding-left:22px; margin:0; display:flex; flex-direction:column; gap:12px; }
    .vr-pregunta { background:#fff; border:1px solid #e2e8f0; border-left:4px solid #16a34a; border-radius:10px; padding:12px 16px; }
    .vr-pregunta.is-mal { border-left-color:#dc2626; }
    .vr-p-head { display:flex; justify-content:space-between; gap:12px; font-weight:600; color:#1e293b; margin-bottom:8px; }
    .vr-marca { font-size:.8rem; white-space:nowrap; color:#166534; }
    .is-mal .vr-marca { color:#b91c1c; }
    .vr-opciones { list-style:none; padding:0; margin:0; display:flex; flex-direction:column; gap:6px; }
    .vr-opciones li { padding:7px 12px; border-radius:8px; background:#f8fafc; color:#334155; display:flex; justify-content:space-between; gap:10px; }
    .vr-opciones li.es-correcta { background:#dcfce7; color:#166534; font-weight:600; }
    .vr-opciones li.es-error { background:#fee2e2; color:#991b1b; }
    .vr-opciones em { font-style:normal; font-size:.75rem; opacity:.85; white-space:nowrap; }
    @media (max-width: 600px) {
        .vr-head { flex-direction:column; align-items:stretch; }
        .vr-salir { justify-content:center; }
        .vr-title { font-size:22px; }
    }
</style>
@endsection
