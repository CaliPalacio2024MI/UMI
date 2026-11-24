@extends('layouts.app')

@section('title', 'Editar Subtema - Biblioteca')

{{-- Cargamos el mismo CSS para mantener la estructura de 2 columnas --}}
@vite(['resources/css/Cursos/topic.css', 'resources/js/app.js'])

@section('content')
<div class="topics-container">

    <div class="topics-header">
        <div>
            <h1>Biblioteca de Subtemas</h1>
            <h2>Modificando: {{ $template->title }}</h2>
        </div>
        <a href="{{ route('subtopics_template.index') }}" class="btn-secondary">
            Volver al listado
        </a>
    </div>

    <div class="topics-layout">
        {{-- Columna del formulario (IZQUIERDA) --}}
        <div class="topics-form">

            <div class="form-mode-container" style="display: block; border: 1px solid #ddd; border-radius: 10px; overflow: hidden;">
                <div class="header-topic" style="background-color: #1a3a63;">
                    <h3 style="color: white; margin: 0;">Editar Subtema</h3>
                </div>

                <form method="POST" action="{{ route('subtopics_template.update', $template->id) }}" enctype="multipart/form-data" class="umi-narration-form" style="padding: 20px; background: white;">
                    @csrf
                    @method('PUT')

                    <div class="form-group">
                        <label for="title" style="font-weight: bold;">Título del Subtema</label>
                        <input type="text" name="title" id="title" class="form-control" value="{{ $template->title }}" required>
                    </div>

                    <div class="form-group">
                        <label for="description" style="font-weight: bold;">Descripción Detallada</label>
                        <textarea name="description" id="description" class="form-control" rows="6">{{ $template->description }}</textarea>
                    </div>

                    <div class="form-group">
                        <label for="file" style="font-weight: bold;">Material adjunto (PDF o video) — Opcional</label>
                        <input type="file" name="file" id="file" class="form-control" accept=".pdf,.mp4,.doc,.docx">
                        @if($template->file_path)
                            <small class="text-muted">Archivo actual: {{ basename($template->file_path) }}</small>
                        @endif
                    </div>

                    @include('partials.narration-selectors', [
                        'prefix' => 'subtopic-template-edit',
                        'selectedInstructors' => \App\Support\NarrationSelection::fromModel($template)['instructors'],
                        'selectedVoices' => \App\Support\NarrationSelection::fromModel($template)['voices']
                    ])

                    <div class="form-actions" style="margin-top: 20px;">
                        {{-- Botón guardar cambios --}}
                        <button type="submit" class="btn-primary" style="background-color: #1a3a63; border: none; padding: 10px 20px;">
                            Guardar Cambios
                        </button>
                        <a href="{{ route('subtopics_template.index') }}" style="text-decoration: none; color: #666; margin-left: 15px; font-weight: bold;">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>

        {{-- Columna del listado (DERECHA) --}}
        <div class="topics-list">
            <div class="list-header">
                <h3>Otros Subtemas en la Biblioteca</h3>
            </div>

            <div class="list-container">
                @foreach($templates as $item)
                    {{-- El borde del seleccionado --}}
                    <div class="topic-item shadow-sm" 
                         style="background: white; padding: 15px; border-radius: 10px; margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center; border: {{ $item->id == $template->id ? '2px solid #1a3a63' : '1px solid #eee' }};">
                        
                        <div class="topic-info">
                            {{-- Título --}}
                            <h4 style="margin: 0; color: {{ $item->id == $template->id ? '#1a3a63' : '#333' }}; font-weight: bold;">
                                {{ $item->title }}
                            </h4>{{-- Configuración independiente guardada en la plantilla --}}
                            @php
                                $narration = \App\Support\NarrationSelection::fromModel($item);
                                $instructorNames = ['toby' => 'Toby', 'meli' => 'Meli', 'instructor_male' => 'Instructor masculino', 'instructor_female' => 'Instructor femenino', 'none' => 'Sin instructor'];
                                $voiceNames = ['toby' => 'Voz de Toby', 'meli' => 'Voz de Meli', 'male' => 'Voz masculina (Brian)', 'female' => 'Voz femenina (Veronica)', 'none' => 'Sin voz'];
                            @endphp
                            <div class="umi-selection-summary">
                                @foreach($narration['instructors'] as $selectedInstructor)
                                    <span class="umi-narration-chip">{{ $instructorNames[$selectedInstructor] ?? $selectedInstructor }}</span>
                                @endforeach
                                @foreach($narration['voices'] as $selectedVoice)
                                    <span class="umi-narration-chip voice">{{ $voiceNames[$selectedVoice] ?? $selectedVoice }}</span>
                                @endforeach
                            </div>
                            <p style="margin: 5px 0 0; color: #666; font-size: 0.85rem;">
                                {{ Str::limit($item->description, 80) }}
                            </p>
                        </div>

                        <div class="topic-actions">
                            @if($item->id != $template->id)
                            <a href="{{ route('subtopics_template.edit', $item->id) }}" title="Editar Subtema" style="color: #010a16; font-size: 1.2rem; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.2)'" onmouseout="this.style.transform='scale(1)'">
                                <i class="fas fa-edit"></i>
                            </a>
                            @endif 
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

@include('partials.narration-validation')
@endsection