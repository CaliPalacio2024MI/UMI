{{--
    Ojito para mostrar / ocultar la contraseña en TODOS los campos de contraseña.
    Funciona también en los formularios que se abren después (modales).
    Para excluir un campo: <input type="password" data-sin-ojo>
--}}
<style>
    .pw-wrap { position: relative; display: block; width: 100%; flex: 1 1 auto; }
    .pw-wrap > input { padding-right: 42px !important; width: 100%; box-sizing: border-box; }
    .pw-eye { position: absolute; top: 50%; right: 8px; transform: translateY(-50%); border: 0; background: transparent;
              color: #64748b; cursor: pointer; padding: 4px 6px; line-height: 1; font-size: 1rem; }
    .pw-eye:hover { color: #223f70; }
    .pw-eye:focus-visible { outline: 2px solid #223f70; border-radius: 4px; }
    /* Con error: el ícono rojo de validación queda a la izquierda del ojito, sin encimarse */
    .pw-wrap > input.is-invalid { padding-right: 70px !important; background-position: right 40px center !important; }
</style>
<script>
(function () {
    function ponerOjo(input) {
        if (input.dataset.ojo || input.hasAttribute('data-sin-ojo')) return;
        // El login ya trae su propio ojito
        if (input.parentElement && input.parentElement.querySelector('.toggle-password')) return;
        input.dataset.ojo = '1';

        const wrap = document.createElement('span');
        wrap.className = 'pw-wrap';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'pw-eye';
        btn.setAttribute('aria-label', 'Mostrar contraseña');
        btn.innerHTML = '<i class="fa-solid fa-eye"></i>';
        btn.addEventListener('click', () => {
            const ver = input.type === 'password';
            input.type = ver ? 'text' : 'password';
            btn.innerHTML = ver ? '<i class="fa-solid fa-eye-slash"></i>' : '<i class="fa-solid fa-eye"></i>';
            btn.setAttribute('aria-label', ver ? 'Ocultar contraseña' : 'Mostrar contraseña');
        });
        wrap.appendChild(btn);

        // Mensajes cortos del navegador (en vez de "Alarga el texto a 8 o más caracteres…")
        input.addEventListener('invalid', () => {
            if (input.validity.valueMissing) input.setCustomValidity('Escribe la contraseña.');
            else if (input.validity.tooShort) input.setCustomValidity('Mínimo ' + input.minLength + ' caracteres.');
        });
        input.addEventListener('input', () => input.setCustomValidity(''));

        // Si un formulario agrega su mensaje de error dentro del contenedor, se pasa debajo
        // del campo para que el ojito siga centrado en la caja de la contraseña.
        new MutationObserver((cambios) => cambios.forEach((c) => c.addedNodes.forEach((n) => {
            if (n !== btn && n !== input && n.parentNode === wrap) wrap.after(n);
        }))).observe(wrap, { childList: true });
    }

    function revisar(raiz) {
        (raiz.querySelectorAll ? raiz : document).querySelectorAll('input[type="password"]').forEach(ponerOjo);
    }

    document.addEventListener('DOMContentLoaded', () => {
        revisar(document);
        new MutationObserver((cambios) => cambios.forEach((c) => c.addedNodes.forEach((n) => {
            if (n.nodeType !== 1) return;
            if (n.matches && n.matches('input[type="password"]')) ponerOjo(n); else revisar(n);
        }))).observe(document.body, { childList: true, subtree: true });
    });
})();
</script>
