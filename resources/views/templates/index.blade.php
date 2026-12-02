@extends('layouts.app')

@section('title', 'Biblioteca de Temas')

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
            <h1>Biblioteca de Temas</h1>
            <h2>Gestiona tus plantillas de temas</h2>
        </div>
        {{-- Quitamos el botón de finalizar porque aquí es gestión libre --}}
    </div>

    <div class="topics-layout">
        {{-- Columna del formulario (IZQUIERDA) --}}
        <div class="topics-form">
            <div id="form-topic" class="form-mode-container" style="display: block;">
                <div class="header-topic">
                    <h3>Añadir Nuevo Tema</h3>
                </div>

                <form method="POST" action="{{ route('templates.store') }}" enctype="multipart/form-data" class="umi-narration-form">
                    @csrf
                    <div class="topics-library-form-scroll">
                    <div class="form-group">
                        <label for="title">Título del Tema</label>
                        <input type="text" name="title" id="title" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="description">Descripción Detallada del Tema</label>
                        <textarea name="description" id="description" class="form-control" rows="4"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="file">Material adjunto (PDF o video) — Opcional</label>
                        <input type="file" name="file" id="file" class="form-control" accept=".pdf,.mp4,.doc,.docx">
                    </div>

                    @include('partials.narration-selectors', [
                        'prefix' => 'topic-template',
                        'selectedInstructors' => ['none'],
                        'selectedVoices' => ['none']
                    ])

                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-primary">+ Añadir Tema</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Columna del listado (DERECHA) --}}
        <div class="topics-list">
            <div class="list-header">
                <h3>Temas en la Biblioteca ({{ $templates->count() }})</h3>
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
                            <a href="{{ route('templates.edit', $template->id) }}" title="Editar Tema" style="color: #010a16; font-size: 1.2rem; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.2)'" onmouseout="this.style.transform='scale(1)'">
                                <i class="fas fa-edit"></i>
                            </a>

                            {{-- Icono de borrar --}}
                            <form action="{{ route('templates.destroy', $template->id) }}" method="POST" onsubmit="return confirm('¿Estás seguro de eliminar este tema de la biblioteca?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="Eliminar Tema" style="background: none; border: none; color: #df3c36; font-size: 1.2rem; cursor: pointer; padding: 0; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.2)'" onmouseout="this.style.transform='scale(1)'">
                                    <i class="fas fa-backspace"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="empty-message">Aún no has añadido ningún tema a esta biblioteca.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

@include('partials.narration-validation')
@endsection