@php
    $umiSelectedInstructors = old('instructors', $selectedInstructors ?? ['none']);
    $umiSelectedVoices = old('voices', $selectedVoices ?? ['none']);
    if (!is_array($umiSelectedInstructors)) $umiSelectedInstructors = ['none'];
    if (!is_array($umiSelectedVoices)) $umiSelectedVoices = ['none'];
    $umiPrefix = $prefix ?? 'narration';
@endphp

<section class="umi-narration-card" aria-label="Configuración de narración">
    <div class="umi-narration-heading">
        <span class="umi-narration-icon" aria-hidden="true">🎙️</span>
        <div>
            <h4>Configuración de narración</h4>
            <p>Instructor y voz se eligen por separado. Puedes seleccionar hasta dos de cada lista.</p>
        </div>
    </div>

    <div class="umi-narration-grid">
        <div class="umi-field">
            <label for="{{ $umiPrefix }}-instructors">Instructor(es)</label>
            <select id="{{ $umiPrefix }}-instructors" name="instructors[]" class="form-control umi-multi-select" multiple size="5" data-narration-instructors aria-describedby="{{ $umiPrefix }}-instructors-help">
                <option value="none" @selected(in_array('none', $umiSelectedInstructors, true))>🚫 Sin instructor</option>
                <option value="toby" @selected(in_array('toby', $umiSelectedInstructors, true))>🐢 Toby</option>
                <option value="meli" @selected(in_array('meli', $umiSelectedInstructors, true))>🐢 Meli</option>
                <option value="instructor_male" @selected(in_array('instructor_male', $umiSelectedInstructors, true))>👨‍💼 Instructor masculino</option>
                <option value="instructor_female" @selected(in_array('instructor_female', $umiSelectedInstructors, true))>👩‍💼 Instructor femenino</option>
            </select>
            <small id="{{ $umiPrefix }}-instructors-help">Para elegir dos, mantén presionada la tecla Ctrl mientras seleccionas.</small>
        </div>

        <div class="umi-field">
            <label for="{{ $umiPrefix }}-voices">Voz(es)</label>
            <select id="{{ $umiPrefix }}-voices" name="voices[]" class="form-control umi-multi-select" multiple size="5" data-narration-voices aria-describedby="{{ $umiPrefix }}-voices-help">
                <option value="none" @selected(in_array('none', $umiSelectedVoices, true))>🔇 Sin voz</option>
                <option value="toby" @selected(in_array('toby', $umiSelectedVoices, true))>🐢 Voz de Toby</option>
                <option value="meli" @selected(in_array('meli', $umiSelectedVoices, true))>🐢 Voz de Meli</option>
                <option value="male" @selected(in_array('male', $umiSelectedVoices, true))>👨 Voz masculina (Brian)</option>
                <option value="female" @selected(in_array('female', $umiSelectedVoices, true))>👩 Voz femenina (Veronica)</option>
            </select>
            <small id="{{ $umiPrefix }}-voices-help">Puedes elegir hasta dos voces. No se vinculan automáticamente con el género del personaje.</small>
        </div>
    </div>

    <div class="umi-narration-hint" data-narration-feedback role="status" aria-live="polite">
        Si eliges uno o dos instructores, selecciona el mismo número de voces. “Sin voz” requiere “Sin instructor”.
    </div>
</section>
