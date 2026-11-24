<script>
(function () {
    function initNarrationForms() {
        document.querySelectorAll('form.umi-narration-form').forEach(function (form) {
            if (form.dataset.umiNarrationReady === '1') return;
            const instructorSelect = form.querySelector('[data-narration-instructors]');
            const voiceSelect = form.querySelector('[data-narration-voices]');
            const feedback = form.querySelector('[data-narration-feedback]');
            if (!instructorSelect || !voiceSelect) return;
            form.dataset.umiNarrationReady = '1';

            const values = select => Array.from(select.selectedOptions).map(option => option.value);
            const showMessage = message => {
                if (feedback) feedback.textContent = message;
            };
            [instructorSelect, voiceSelect].forEach(select => {
                let previousValues = values(select);
                select.addEventListener('change', function () {
                    let currentValues = values(select);
                    const added = currentValues.filter(value => !previousValues.includes(value));
                    const newlyAdded = added[added.length - 1];

                    // “none” es exclusivo; al elegirlo limpia los otros valores.
                    if (newlyAdded === 'none') {
                        Array.from(select.options).forEach(option => { option.selected = option.value === 'none'; });
                    } else if (newlyAdded && currentValues.includes('none')) {
                        const noneOption = Array.from(select.options).find(option => option.value === 'none');
                        if (noneOption) noneOption.selected = false;
                    }

                    currentValues = values(select);
                    if (currentValues.length > 2) {
                        const toRemove = newlyAdded || currentValues[currentValues.length - 1];
                        const optionToRemove = Array.from(select.options).find(option => option.value === toRemove);
                        if (optionToRemove) optionToRemove.selected = false;
                        showMessage('Puedes seleccionar como máximo dos opciones en cada lista.');
                    }
                    previousValues = values(select);
                });
            });

            form.addEventListener('submit', function (event) {
                const instructors = values(instructorSelect);
                const voices = values(voiceSelect);
                let message = '';

                if (instructors.length < 1) {
                    message = 'Selecciona un instructor o “Sin instructor”.';
                } else if (voices.length < 1) {
                    message = 'Selecciona una voz o “Sin voz”.';
                } else if (instructors.length > 2 || voices.length > 2) {
                    message = 'Solo puedes seleccionar hasta dos instructores y dos voces.';
                } else if (instructors.includes('none') && instructors.length > 1) {
                    message = '“Sin instructor” no se puede combinar con personajes.';
                } else if (voices.includes('none') && voices.length > 1) {
                    message = '“Sin voz” no se puede combinar con otras voces.';
                } else if (voices.includes('none') && instructors.some(value => value !== 'none')) {
                    message = 'Para guardar “Sin voz”, selecciona también “Sin instructor”.';
                } else if (instructors.some(value => value !== 'none') && instructors.length !== voices.length) {
                    message = 'Selecciona el mismo número de voces que de instructores.';
                }

                if (message) {
                    event.preventDefault();
                    showMessage(message);
                    (feedback || form).scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initNarrationForms);
    else initNarrationForms();
})();
</script>
