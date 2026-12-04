<script>
(function () {
    function initNarrationForms() {
        document.querySelectorAll('form.umi-narration-form').forEach(function (form) {
            if (form.dataset.umiNarrationReady === '1') return;
            // La narración puede estar dentro del form o en un bloque aparte ligado por id
            const fuera = form.id ? document.querySelector('[data-narration-for="' + form.id + '"]') : null;
            const buscar = sel => Array.from(form.querySelectorAll(sel)).concat(fuera ? Array.from(fuera.querySelectorAll(sel)) : []);
            const instructorInputs = buscar('[data-narration-instructors]');
            const voiceInputs = buscar('[data-narration-voices]');
            const feedback = buscar('[data-narration-feedback]')[0] || null;
            if (!instructorInputs.length || !voiceInputs.length) return;
            form.dataset.umiNarrationReady = '1';

            const selectedValues = inputs => inputs.filter(input => input.checked).map(input => input.value);
            const syncExclusiveOption = (inputs, changedInput) => {
                if (changedInput.value === 'none' && changedInput.checked) {
                    inputs.forEach(input => { if (input !== changedInput) input.checked = false; });
                } else if (changedInput.value !== 'none' && changedInput.checked) {
                    const noneInput = inputs.find(input => input.value === 'none');
                    if (noneInput) noneInput.checked = false;
                }
            };
            const showMessage = message => {
                if (feedback) feedback.textContent = message;
            };
            const updateHint = () => {
                const instructors = selectedValues(instructorInputs);
                const voices = selectedValues(voiceInputs);
                if (voices.includes('none') && instructors.some(value => value !== 'none')) {
                    showMessage('Para usar “Sin voz”, marca “Sin instructor” y desmarca los personajes.');
                } else if (instructors.includes('none') && voices.some(value => value !== 'none')) {
                    showMessage('Modo voz sin personaje: la narración se escuchará sin mostrar instructor.');
                } else {
                    showMessage('Puedes combinar cuantos personajes y voces necesites. “Sin voz” requiere “Sin instructor”.');
                }
            };

            instructorInputs.forEach(input => input.addEventListener('change', function () {
                syncExclusiveOption(instructorInputs, this);
                updateHint();
            }));
            voiceInputs.forEach(input => input.addEventListener('change', function () {
                syncExclusiveOption(voiceInputs, this);
                updateHint();
            }));

            form.addEventListener('submit', function (event) {
                const instructors = selectedValues(instructorInputs);
                const voices = selectedValues(voiceInputs);
                let message = '';

                if (!instructors.length) {
                    message = 'Selecciona uno o varios instructores, o marca “Sin instructor”.';
                } else if (!voices.length) {
                    message = 'Selecciona una o varias voces, o marca “Sin voz”.';
                } else if (instructors.includes('none') && instructors.length > 1) {
                    message = '“Sin instructor” no se combina con personajes.';
                } else if (voices.includes('none') && voices.length > 1) {
                    message = '“Sin voz” se selecciona por separado.';
                } else if (voices.includes('none') && !instructors.includes('none')) {
                    message = '“Sin voz” requiere “Sin instructor”.';
                }

                if (message) {
                    event.preventDefault();
                    showMessage(message);
                    (feedback || form).scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
            updateHint();
        });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initNarrationForms);
    else initNarrationForms();
})();
</script>
