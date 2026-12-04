@extends('layouts.app')

@section('title', 'Biblioteca de Subtemas')

{{-- Importante: Cargamos el CSS que hace que las columnas funcionen --}}
@vite(['resources/css/Cursos/topic.css', 'resources/js/app.js'])

@section('content')
<div class="topics-container topics-library">

    {{-- Mensaje de éxito --}}
    @if (session('success'))
        <div class="alert-success">
            {{ session('success') }}
        </div>
    @endif

    {{-- Encabezado --}}
    <div class="topics-header">
        <div>
            <h1>Biblioteca de Subtemas</h1>
            <h2>Gestiona tus plantillas de subtemas</h2>
        </div>
        {{-- Quitamos el botón de finalizar porque aquí es gestión libre --}}
    </div>

    <div class="topics-layout">
        {{-- Columna del formulario (IZQUIERDA) --}}
        <div class="topics-form">
            <div id="form-topic" class="form-mode-container" style="display: block;">
                <div class="header-topic">
                    <h3>Añadir Nuevo Subtema</h3>
                </div>

                <form method="POST" action="{{ route('subtopics_template.store') }}" enctype="multipart/form-data" class="umi-narration-form" id="form-biblioteca-subtema">
                    @csrf
                    <div class="topics-library-form-scroll">
                    <div class="form-group">
                        <label for="title">Título del Subtema</label>
                        <input type="text" name="title" id="title" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="description">Descripción Detallada del Subtema</label>
                        <textarea name="description" id="description" class="form-control" rows="4"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="file">Material adjunto (PDF o video) — Opcional</label>
                        <input type="file" name="file" id="file" class="form-control" accept=".pdf,.mp4,.doc,.docx">
                    </div>

                    </div>

                </form>
            </div>
        </div>

        {{-- Columna del listado (DERECHA) --}}
        <div class="topics-list">
            <div class="list-header">
                <h3>Subtemas en la Biblioteca ({{ $templates->count() }})</h3>
            </div>

            <div class="list-container">
                @forelse($templates as $template)
                    <div class="topic-item shadow-sm" style="background: white; padding: 15px; border-radius: 10px; margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center; border: 1px solid #eee;">
                        
                        <div class="topic-info">
                            <h4 style="margin: 0; color: #333; font-weight: bold;">{{ $template->title }}</h4>{{-- Configuración independiente guardada en la plantilla --}}
                            @php
                                $narration = \App\Support\NarrationSelection::fromModel($template);
                                $instructorNames = ['toby' => 'Toby', 'meli' => 'Meli', 'instructor_male' => 'Instructor masculino', 'instructor_female' => 'Instructor femenino', 'none' => 'Sin instructor'];
                                $voiceNames = ['toby' => 'Voz de Toby', 'meli' => 'Voz de Meli', 'male' => 'Voz masculina', 'female' => 'Voz femenina', 'none' => 'Sin voz'];
                            @endphp
                            <div class="umi-selection-summary">
                                @foreach($narration['instructors'] as $selectedInstructor)
                                    <span class="umi-narration-chip">{{ $instructorNames[$selectedInstructor] ?? $selectedInstructor }}</span>
                                @endforeach
                                @foreach($narration['voices'] as $selectedVoice)
                                    <span class="umi-narration-chip voice">{{ $voiceNames[$selectedVoice] ?? $selectedVoice }}</span>
                                @endforeach
                            </div>
                            <p style="margin: 5px 0 0; color: #666; font-size: 0.9rem;">
                                {{ Str::limit($template->description, 100) }}
                            </p>
                        </div>

                        <div class="topic-actions" style="display: flex; gap: 10px; align-items: center;">
                            {{-- Icono de editar --}}
                            <a href="{{ route('subtopics_template.edit', $template->id) }}" title="Editar Subtema" style="color: #010a16; font-size: 1.2rem; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.2)'" onmouseout="this.style.transform='scale(1)'">
                                <i class="fas fa-edit"></i>
                            </a>

                            {{-- Icono de borrar --}}
                            <form action="{{ route('subtopics_template.destroy', $template->id) }}" method="POST" onsubmit="return confirm('¿Estás seguro de eliminar este subtema de la biblioteca?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="Eliminar Subtema" style="background: none; border: none; color: #df3c36; font-size: 1.2rem; cursor: pointer; padding: 0; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.2)'" onmouseout="this.style.transform='scale(1)'">
                                    <i class="fas fa-backspace"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="empty-message">Aún no has añadido ningún subtema a esta biblioteca.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Narración abajo, a todo lo ancho: instructores y voces lado a lado --}}
    <div class="biblio-narracion" data-narration-for="form-biblioteca-subtema">
        @include('partials.narration-selectors', [
            'prefix' => 'subtopic-template',
            'form' => 'form-biblioteca-subtema',
            'selectedInstructors' => ['none'],
            'selectedVoices' => ['none']
        ])
        <div class="form-actions biblio-narracion-acciones">
            <button type="submit" form="form-biblioteca-subtema" class="btn-primary">+ Añadir Subtema</button>
        </div>
    </div>
</div>

<style>
    /* Recuadros de arriba a su altura; la narración va abajo */
    .topics-library .topics-form,
    .topics-library .topics-list { height: auto !important; min-height: 0 !important; max-height: 560px !important; }
    .biblio-narracion { margin-top: 20px; padding: 18px 22px; background: #ECF0F1; border-radius: 14px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
    .biblio-narracion .umi-narration-card { margin-top: 0 !important; }
    .biblio-narracion .umi-narration-grid { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
    .biblio-narracion, .biblio-narracion * { box-sizing: border-box; }
    .topics-container .biblio-narracion label.umi-choice-item { display: flex !important; flex-direction: row; align-items: center !important; margin: 0 !important; }
    .topics-container .biblio-narracion .umi-choice-check { flex: 0 0 18px !important; width: 18px !important; height: 18px !important; }
    .topics-container .biblio-narracion .umi-choice-copy small { margin: 0; }
    .topics-container .biblio-narracion-acciones { display: flex; justify-content: flex-end; margin-top: 14px; padding: 0 !important; background: transparent !important; border: 0 !important; box-shadow: none !important; }
    @media (max-width: 900px) {
        .biblio-narracion .umi-narration-grid { grid-template-columns: minmax(0, 1fr) !important; }
    }
</style>

@include('partials.narration-validation')
@endsection