{{--
    Configuración de sesiones (solo modalidad Presencial). Se usa en crear y editar curso.
    Parámetro opcional: $sc_course (el curso al editar)
--}}
@php
    $sc_course = $sc_course ?? null;
@endphp
<div id="presencial_section" class="sesiones-config" style="display:none;">
    <h3 class="sesiones-config-title">Sesiones del curso</h3>
    <p class="sesiones-config-help">Se crean vacías en Horarios.</p>

    <div class="form-row">
        <div class="form-group flex-1">
            <label for="sessions_count">Número de sesiones</label>
            <input type="number" id="sessions_count" name="sessions_count" min="1" max="60" step="1"
                   value="{{ old('sessions_count', $sc_course->sessions_count ?? '') }}" placeholder="Ej. 5">
        </div>

        <div class="form-group flex-1">
            <label for="min_sessions">Mínimo de sesiones aprobadas</label>
            <input type="number" id="min_sessions" name="min_sessions" min="1" max="60" step="1"
                   value="{{ old('min_sessions', $sc_course->min_sessions ?? '') }}" placeholder="Ej. 4">
        </div>

        <div class="form-group flex-1">
            <label for="min_grade">Calificación mínima por sesión</label>
            <input type="number" id="min_grade" name="min_grade" min="0" max="100" step="1"
                   value="{{ old('min_grade', $sc_course->min_grade ?? '') }}" placeholder="0 a 100">
        </div>
    </div>

    <p id="sesionesResumen" class="sesiones-config-resumen"></p>

    @foreach(['sessions_count', 'min_sessions', 'min_grade'] as $campo)
        @error($campo)
            <p class="sesiones-config-error">{{ $message }}</p>
        @enderror
    @endforeach
</div>

<style>
    /* Mismos colores que el resto del formulario (sin caja azul aparte) */
    .sesiones-config { margin-top: 15px; }
    .sesiones-config-title { margin: 0 0 4px; color: #333; }
    .sesiones-config-help { margin: 0 0 12px; color: #555; font-size: .9rem; }
    .sesiones-config input { box-sizing: border-box; }
    .sesiones-config-resumen { margin: 0 0 20px; color: #223F70; font-weight: 600; font-size: .92rem; }
    .sesiones-config-resumen:empty { display: none; }
    .sesiones-config-error { margin: 6px 0 0; color: #b91c1c; font-weight: 600; font-size: .9rem; }
</style>

<script>
(function () {
    const modalidad = document.getElementById('modality');
    const caja = document.getElementById('presencial_section');
    if (!modalidad || !caja) return;
    const total = document.getElementById('sessions_count');
    const minimo = document.getElementById('min_sessions');
    const calif = document.getElementById('min_grade');
    const resumen = document.getElementById('sesionesResumen');

    function mostrar() {
        const presencial = modalidad.value === 'presencial';
        caja.style.display = presencial ? 'block' : 'none';
        [total, minimo, calif].forEach((i) => { i.required = presencial; });
        actualizar();
    }

    function actualizar() {
        const n = parseInt(total.value, 10);
        minimo.max = Number.isFinite(n) && n > 0 ? n : 60;
        const m = parseInt(minimo.value, 10);
        const c = parseInt(calif.value, 10);
        minimo.setCustomValidity(Number.isFinite(n) && Number.isFinite(m) && m > n
            ? 'El mínimo de sesiones aprobadas no puede ser mayor que el número de sesiones.' : '');
        resumen.textContent = Number.isFinite(n) && Number.isFinite(m) && Number.isFinite(c) && m <= n
            ? `Aprueba con ${m} de ${n} sesiones (mínimo ${c} en cada una).`
            : '';
    }

    modalidad.addEventListener('change', mostrar);
    [total, minimo, calif].forEach((i) => i.addEventListener('input', actualizar));
    mostrar();
})();
</script>
