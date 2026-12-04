@php
    $umiSelectedInstructors = old('instructors', $selectedInstructors ?? ['none']);
    $umiSelectedVoices = old('voices', $selectedVoices ?? ['none']);
    if (!is_array($umiSelectedInstructors)) $umiSelectedInstructors = ['none'];
    if (!is_array($umiSelectedVoices)) $umiSelectedVoices = ['none'];
    $umiPrefix = $prefix ?? 'narration';
    // Si la narración se muestra fuera del <form>, sus casillas se ligan a él con el atributo form
    $umiForm = $form ?? null;

    $umiInstructorOptions = [
        ['value' => 'none', 'label' => 'Sin instructor', 'icon' => '🚫', 'detail' => 'No mostrar personaje'],
        ['value' => 'toby', 'label' => 'Toby', 'icon' => '🐢', 'detail' => 'Personaje Toby'],
        ['value' => 'meli', 'label' => 'Meli', 'icon' => '🐢', 'detail' => 'Personaje Meli'],
        ['value' => 'instructor_male', 'label' => 'Instructor masculino', 'icon' => '👨‍💼', 'detail' => 'Personaje masculino'],
        ['value' => 'instructor_female', 'label' => 'Instructor femenino', 'icon' => '👩‍💼', 'detail' => 'Personaje femenino'],
    ];
    $umiVoiceOptions = [
        ['value' => 'none', 'label' => 'Sin voz', 'icon' => '🔇', 'detail' => 'Reproducción silenciosa'],
        ['value' => 'toby', 'label' => 'Voz de Toby', 'icon' => '🐢', 'detail' => 'Narración de Toby'],
        ['value' => 'meli', 'label' => 'Voz de Meli', 'icon' => '🐢', 'detail' => 'Narración de Meli'],
        ['value' => 'male', 'label' => 'Voz masculina', 'icon' => '👨', 'detail' => 'Narrador masculino'],
        ['value' => 'female', 'label' => 'Voz femenina', 'icon' => '👩', 'detail' => 'Narradora femenina'],
    ];
@endphp

<section class="umi-narration-card" aria-label="Configuración de narración">
    <div class="umi-narration-heading">
        <span class="umi-narration-icon" aria-hidden="true">🎙️</span>
        <div>
            <h4>Configuración de narración</h4>
            <p>Selecciona todos los personajes y voces que necesites. Las listas son independientes.</p>
        </div>
    </div>

    <div class="umi-narration-grid">
        <fieldset id="{{ $umiPrefix }}-instructors" class="umi-field umi-choice-fieldset" data-narration-group="instructors">
            <legend>Instructores</legend>
            <input type="hidden" name="instructors[]" value="" @if($umiForm) form="{{ $umiForm }}" @endif>
            <div class="umi-choice-list">
                @foreach($umiInstructorOptions as $option)
                    <label class="umi-choice-item">
                        <input
                            type="checkbox"
                            @if($umiForm) form="{{ $umiForm }}" @endif
                            name="instructors[]"
                            value="{{ $option['value'] }}"
                            data-narration-instructors
                            @checked(in_array($option['value'], $umiSelectedInstructors, true))
                        >
                        <span class="umi-choice-check" aria-hidden="true"></span>
                        <span class="umi-choice-icon" aria-hidden="true">{{ $option['icon'] }}</span>
                        <span class="umi-choice-copy">
                            <strong>{{ $option['label'] }}</strong>
                            <small>{{ $option['detail'] }}</small>
                        </span>
                    </label>
                @endforeach
            </div>
            <small class="umi-field-help">Puedes marcar tantos personajes como vayas a utilizar. “Sin instructor” se selecciona por separado.</small>
        </fieldset>

        <fieldset id="{{ $umiPrefix }}-voices" class="umi-field umi-choice-fieldset" data-narration-group="voices">
            <legend>Voces</legend>
            <input type="hidden" name="voices[]" value="" @if($umiForm) form="{{ $umiForm }}" @endif>
            <div class="umi-choice-list">
                @foreach($umiVoiceOptions as $option)
                    <label class="umi-choice-item">
                        <input
                            type="checkbox"
                            @if($umiForm) form="{{ $umiForm }}" @endif
                            name="voices[]"
                            value="{{ $option['value'] }}"
                            data-narration-voices
                            @checked(in_array($option['value'], $umiSelectedVoices, true))
                        >
                        <span class="umi-choice-check" aria-hidden="true"></span>
                        <span class="umi-choice-icon" aria-hidden="true">{{ $option['icon'] }}</span>
                        <span class="umi-choice-copy">
                            <strong>{{ $option['label'] }}</strong>
                            <small>{{ $option['detail'] }}</small>
                        </span>
                    </label>
                @endforeach
            </div>
            <small class="umi-field-help">Puedes marcar varias voces. No se asignan por género del personaje.</small>
        </fieldset>
    </div>

    <div class="umi-narration-hint" data-narration-feedback role="status" aria-live="polite">
        Puedes combinar varios personajes y voces. “Sin voz” requiere “Sin instructor”.
    </div>
</section>
