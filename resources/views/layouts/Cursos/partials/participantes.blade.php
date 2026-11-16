{{--
    Ventanas compartidas por Horarios (presencial / híbrido) y Periodos (virtual)
    para que todas las modalidades se vean y funcionen igual:
      - Modal de advertencia al eliminar
      - Botón verde → "Asignar participantes" (Propiedad → Departamento → Puesto → Anfitriones
                                               / Clasificación → Carrera → Materia → Alumnos)
    Variables:
      $pp_entity      'horario' | 'período'
      $pp_catalogUrl  URL del catálogo (con __ID__)
      $pp_storeUrl    URL para guardar la lista (con __ID__ si aplica)
--}}
{{-- MODAL: ADVERTENCIA AL ELIMINAR (sin Bootstrap). Colores: advertencia y "Sí, eliminar" en rojo con triángulo, Cancelar blanco con borde y texto azul marino --}}
<div id="deleteSessionModal" class="umi-confirm-overlay" role="dialog" aria-modal="true"
     aria-labelledby="deleteSessionModalTitle" aria-hidden="true">
    <div class="umi-confirm-box">
        <div class="umi-confirm-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
        <h5 id="deleteSessionModalTitle">¿Eliminar este {{ $pp_entity }}?</h5>
        <p class="umi-confirm-info"><strong id="deleteSessionInfo"></strong></p>
        <p class="umi-confirm-text" id="deleteSessionText">
            Se eliminará el {{ $pp_entity }} y su información asociada. Esta acción no se puede deshacer.
        </p>
        <div class="umi-confirm-actions">
            <button type="button" id="btnCancelDeleteSession" class="umi-confirm-cancel">Cancelar</button>
            <button type="button" id="btnConfirmDeleteSession" class="umi-confirm-danger"><i class="fa-solid fa-triangle-exclamation"></i> Sí, eliminar</button>
        </div>
    </div>
</div>

<style>
    .umi-confirm-overlay {
        position: fixed; inset: 0; z-index: 2000;
        display: none; align-items: center; justify-content: center;
        background: rgba(13, 34, 64, .45); padding: 16px;
    }
    .umi-confirm-overlay.is-open { display: flex; }
    .umi-confirm-box {
        width: 100%; max-width: 420px; background: #fff; border-radius: 12px;
        padding: 28px; text-align: center; box-shadow: 0 12px 35px rgba(13, 34, 64, .25);
    }
    .umi-confirm-icon { font-size: 42px; color: #dc3545; line-height: 1; margin-bottom: 12px; }
    .umi-confirm-box h5 { font-weight: 700; color: #0d2240; margin: 0 0 10px; font-size: 1.2rem; }
    .umi-confirm-info { margin: 0 0 6px; color: #444; }
    .umi-confirm-text { margin: 0; color: #666; font-size: .92rem; }
    .umi-confirm-actions { display: flex; justify-content: center; gap: 10px; margin-top: 22px; }
    .umi-confirm-actions button {
        min-width: 120px; padding: 9px 16px; border-radius: 7px; font-weight: 600; cursor: pointer;
    }
    .umi-confirm-cancel { background: #fff; color: #0d2240; border: 1px solid #0d2240; }  /* blanco con borde y texto azul marino */
    .umi-confirm-cancel:hover { background: #f1f4f9; }
    .umi-confirm-danger { background: #dc3545; color: #fff; border: 1px solid #dc3545; }  /* rojo, con triángulo */
    .umi-confirm-danger:hover { background: #c82333; }
    .umi-confirm-danger i { margin-right: 6px; }
    .umi-confirm-danger:disabled { opacity: .7; cursor: wait; }
</style>

<script>
    (function () {
        const overlay = document.getElementById('deleteSessionModal');
        const info = document.getElementById('deleteSessionInfo');
        const btnConfirm = document.getElementById('btnConfirmDeleteSession');
        const btnCancel = document.getElementById('btnCancelDeleteSession');
        let horarioPorEliminar = null;

        function cerrar() {
            overlay.classList.remove('is-open');
            overlay.setAttribute('aria-hidden', 'true');
            horarioPorEliminar = null;
        }

        // Genérico: formId = id del <form> DELETE a enviar
        window.confirmarEliminar = function (formId, info_, texto) {
            horarioPorEliminar = formId;
            info.textContent = info_ || '';
            if (texto) document.getElementById('deleteSessionText').textContent = texto;
            btnConfirm.disabled = false;
            btnConfirm.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> Sí, eliminar';
            overlay.classList.add('is-open');
            overlay.setAttribute('aria-hidden', 'false');
            btnCancel.focus();
        };

        // Horarios (presencial / híbrido)
        window.confirmarEliminarHorario = function (sessionId, fecha, inicio, fin) {
            window.confirmarEliminar('delete-session-form-' + sessionId, fecha + '  ·  ' + inicio + ' - ' + fin);
        };

        // Periodos (virtual)
        window.confirmarEliminarPeriodo = function (periodId, rango) {
            window.confirmarEliminar('delete-period-form-' + periodId, rango,
                'Se eliminará el período y los usuarios asignados perderán acceso. Esta acción no se puede deshacer.');
        };

        btnCancel.addEventListener('click', cerrar);
        overlay.addEventListener('click', function (e) { if (e.target === overlay) cerrar(); });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && overlay.classList.contains('is-open')) cerrar();
        });

        btnConfirm.addEventListener('click', function () {
            const form = horarioPorEliminar && document.getElementById(horarioPorEliminar);
            if (!form) return;
            btnConfirm.disabled = true;
            btnConfirm.textContent = 'Eliminando...';
            form.submit();
        });
    })();
</script>

{{-- ===================================================================
     MODAL: LISTA DE PARTICIPANTES DEL HORARIO (sin Bootstrap)
     Propiedad:   Departamentos → Puestos → Anfitriones
     Universidad: Clasificaciones → Carreras → Materias → Alumnos
     Solo aparece lo registrado en la unidad elegida. Se puede elegir uno o
     varios de cada nivel; al elegir un nivel se marcan sus hijos y las
     personas que coinciden, y se puede desmarcar a quien no vaya.
     =================================================================== --}}
<div id="groupModal" class="umi-gm-overlay" role="dialog" aria-modal="true" aria-labelledby="groupModalTitle" aria-hidden="true">
    <div class="umi-gm-box">
        <div class="umi-gm-header">
            <div>
                <h5 id="groupModalTitle">Asignar participantes</h5>
                <span id="groupModalHorario" class="umi-gm-sub"></span>
            </div>
            
            {{-- CHECKBOX MAESTRO: ABIERTO PARA TODOS --}}
            <div style="margin-left: auto; margin-right: 20px; display: flex; align-items: center; gap: 8px;">
                <input type="checkbox" id="gmOpenForAll" style="width: 18px; height: 18px; cursor: pointer;">
                <label for="gmOpenForAll" style="font-weight: 700; color: #1e8449; cursor: pointer; margin: 0; font-size: 0.95rem;">Abierto para todos</label>
            </div>
            
            <button type="button" class="umi-gm-close" id="groupModalClose" aria-label="Cerrar">&times;</button>
        </div>

        <div class="umi-gm-body">
            <div id="groupModalLoading" class="umi-gm-loading">Cargando información…</div>
            <div id="groupModalError" class="umi-gm-error" style="display:none;"></div>

            <div id="groupModalContent" style="display:none;">
                <div class="umi-gm-row">
                    <label for="gmProperty" id="gmPropertyLabel">Propiedad</label>
                    <select id="gmProperty" class="umi-gm-input"></select>
                </div>

                <div id="gmColumns" class="umi-gm-columns"></div>

                {{-- Sin "Tipo de grupo" ni mínimo/máximo: abierto o cerrado se define solo con lo que se selecciona --}}
                <input type="hidden" id="gmType" value="abierto">
                <input type="hidden" id="gmMin" value="">
                <input type="hidden" id="gmMax" value="">

                <p id="gmCounter" class="umi-gm-counter"></p>
            </div>
        </div>

        <div class="umi-gm-footer">
            <button type="button" class="umi-gm-btn-outline" id="groupModalCancel">Cancelar</button>
            <button type="button" class="umi-gm-btn" id="groupModalSave" disabled>Guardar lista</button>
        </div>
    </div>
</div>

<style>
    .umi-gm-overlay { position: fixed; inset: 0; z-index: 2000; display: none; align-items: center; justify-content: center; background: rgba(13, 34, 64, .45); padding: 16px; }
    .umi-gm-overlay.is-open { display: flex; }
    .umi-gm-box { width: 100%; max-width: 1180px; max-height: calc(100vh - 32px); display: flex; flex-direction: column; background: #fff; border-radius: 12px; box-shadow: 0 12px 35px rgba(13, 34, 64, .25); }
    .umi-gm-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 20px 24px 14px; border-bottom: 1px solid #e5e9f0; }
    .umi-gm-header h5 { margin: 0; color: #0d2240; font-weight: 700; font-size: 1.2rem; }
    .umi-gm-sub { display: block; margin-top: 2px; color: #223f70; font-weight: 600; font-size: .92rem; }
    .umi-gm-close { border: none; background: none; font-size: 28px; line-height: 1; color: #888; cursor: pointer; }
    .umi-gm-body { padding: 18px 24px; overflow-y: auto; }
    .umi-gm-loading, .umi-gm-error { padding: 14px; border-radius: 8px; text-align: center; }
    .umi-gm-loading { color: #555; }
    .umi-gm-error { background: #fee2e2; color: #991b1b; }
    .umi-gm-row { display: flex; flex-direction: column; gap: 6px; }
    .umi-gm-row label { font-weight: 600; color: #0d2240; margin: 0; }
    .umi-gm-input { width: 100%; min-height: 42px; padding: 9px 12px; border: 1px solid #cfd6e6; border-radius: 8px; background: #fff; box-sizing: border-box; }
    .umi-gm-input:focus { outline: none; border-color: #223f70; box-shadow: 0 0 0 2px rgba(34, 63, 112, .12); }
    .umi-gm-columns { display: grid; grid-template-columns: repeat(var(--gm-cols, 3), minmax(0, 1fr)); gap: 14px; margin-top: 16px; }
    .umi-gm-panel { border: 1px solid #e2e5e9; border-radius: 8px; padding: 10px; display: flex; flex-direction: column; min-width: 0; }
    .umi-gm-panel-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 8px; color: #0d2240; }
    .umi-gm-links { white-space: nowrap; }
    .umi-gm-links button { border: none; background: none; color: #223f70; font-size: .82rem; font-weight: 600; cursor: pointer; padding: 0 2px; }
    .umi-gm-links button:hover { text-decoration: underline; }
    .umi-gm-search { min-height: 36px; padding: 6px 10px; margin-bottom: 8px; }
    .umi-gm-list { height: 260px; overflow-y: auto; display: flex; flex-direction: column; gap: 4px; }
    .umi-gm-item { display: flex; align-items: flex-start; gap: 8px; margin: 0; padding: 6px 8px; border-radius: 6px; cursor: pointer; font-size: .92rem; color: #333; }
    .umi-gm-item:hover { background: #f3f6fb; }
    .umi-gm-item input { margin-top: 3px; width: 16px; height: 16px; flex: 0 0 16px; }
    .umi-gm-item small { display: block; color: #6b7280; font-size: .78rem; }
    .umi-gm-group-title { margin: 6px 0 2px; font-size: .78rem; font-weight: 700; color: #6b7280; text-transform: uppercase; letter-spacing: .02em; }
    .umi-gm-empty { color: #888; font-size: .88rem; padding: 8px; }
    .umi-gm-settings { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 14px; margin-top: 16px; }
    .umi-gm-counter { margin: 14px 0 0; font-weight: 600; color: #223f70; }
    .umi-gm-counter.is-warning { color: #b45309; }
    .umi-gm-footer { display: flex; justify-content: flex-end; gap: 10px; padding: 14px 24px 20px; border-top: 1px solid #e5e9f0; }
    .umi-gm-btn, .umi-gm-btn-outline { min-width: 140px; padding: 10px 16px; border-radius: 7px; font-weight: 600; cursor: pointer; border: 1px solid #0d2240; }
    .umi-gm-btn { background: #0d2240; color: #fff; }
    .umi-gm-btn:disabled { opacity: .6; cursor: not-allowed; }
    .umi-gm-btn-outline { background: #fff; color: #0d2240; }
    @media (max-width: 960px) {
        .umi-gm-columns { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 640px) {
        .umi-gm-columns { grid-template-columns: 1fr; }
        .umi-gm-list { height: 180px; }
        .umi-gm-settings { grid-template-columns: 1fr 1fr; }
        .umi-gm-settings .umi-gm-row:first-child { grid-column: 1 / -1; }
        .umi-gm-footer { flex-direction: column-reverse; }
        .umi-gm-btn, .umi-gm-btn-outline { width: 100%; }
    }
</style>

<script>
(function () {
    const overlay = document.getElementById('groupModal');
    if (!overlay) return;

    const $ = (id) => document.getElementById(id);
    const el = {
        horario: $('groupModalHorario'), loading: $('groupModalLoading'), error: $('groupModalError'),
        content: $('groupModalContent'), property: $('gmProperty'), propertyLabel: $('gmPropertyLabel'),
        columns: $('gmColumns'), type: $('gmType'), min: $('gmMin'), max: $('gmMax'), counter: $('gmCounter'),
        save: $('groupModalSave'), cancel: $('groupModalCancel'), close: $('groupModalClose'),
        openForAll: $('gmOpenForAll')
    };
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || @json(csrf_token());
    const catalogTpl = @json($pp_catalogUrl);
    const storeTpl = @json($pp_storeUrl);

    let sessionId = null;
    let catalog = null;
    let selected = {};          // { nivel: Set(ids), people: Set(ids) }
    let seenPeople = new Set(); // personas ya mostradas (para no volver a marcar a quien se desmarcó)
    let searchTerm = '';
    let confirmEmpty = false;

    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const norm = (v) => String(v ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();

    function open(id, label) {
        sessionId = id;
        confirmEmpty = false;
        el.horario.textContent = label || '';
        el.openForAll.checked = false; // Resetear checkbox maestro
        overlay.classList.add('is-open');
        overlay.setAttribute('aria-hidden', 'false');
        load(null, true);
    }

    function close() {
        overlay.classList.remove('is-open');
        overlay.setAttribute('aria-hidden', 'true');
    }

    async function load(institutionId, useSaved) {
        el.loading.style.display = 'block';
        el.error.style.display = 'none';
        el.content.style.display = 'none';
        el.save.disabled = true;

        try {
            const url = new URL(catalogTpl.replace('__ID__', sessionId), window.location.origin);
            if (institutionId) url.searchParams.set('institution_id', institutionId);
            const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            catalog = await res.json();
        } catch (e) {
            console.error('No se pudo cargar la lista de participantes:', e);
            el.loading.style.display = 'none';
            el.error.textContent = 'No se pudo cargar la información. Intenta de nuevo.';
            el.error.style.display = 'block';
            return;
        }

        selected = { people: new Set() };
        catalog.levels.forEach((lv) => { selected[lv.key] = new Set(); });
        seenPeople = new Set();
        searchTerm = '';

        const saved = catalog.group;
        const sameUnitAsSaved = saved && Number(saved.institution_id) === Number(catalog.institution_id);

        if (useSaved) {
            el.type.value = saved?.type || 'abierto';
            el.min.value = saved?.min_participants ?? '';
            el.max.value = saved?.max_participants ?? '';
            
            // Si el tipo de grupo es abierto, marcar el checkbox maestro
            if(el.type.value === 'abierto' && saved && Object.keys(saved).length > 0) {
                el.openForAll.checked = true;
            }
        }
        // Varias propiedades: la propiedad activa ya viene marcada si no hay nada guardado
        if (!(sameUnitAsSaved && saved.selections && Object.keys(saved.selections).length)) {
            Object.entries(catalog.preselect || {}).forEach(([k, ids]) => (ids || []).forEach((id) => selected[k]?.add(Number(id))));
        }
        if (sameUnitAsSaved) {
            catalog.levels.forEach((lv) => (saved.selections?.[lv.key] || []).forEach((id) => selected[lv.key].add(Number(id))));
            (saved.participants || []).forEach((id) => selected.people.add(Number(id)));
        }
        // Listas guardadas antes de elegir varias propiedades: deducir la propiedad de cada departamento
        if (catalog.multi_unit && selected.institutions && !selected.institutions.size && selected.departments?.size) {
            const deptLv = catalog.levels.find((lv) => lv.key === 'departments');
            (deptLv?.items || []).forEach((d) => { if (selected.departments.has(Number(d.id))) selected.institutions.add(Number(d.parent)); });
        }

        // Con varias propiedades se eligen en la primera columna; el selector de arriba se oculta
        el.property.closest('.umi-gm-row').style.display = catalog.multi_unit ? 'none' : '';
        el.propertyLabel.textContent = catalog.unit_label || 'Propiedad';
        el.property.innerHTML = '';
        if (!catalog.properties.length) el.property.add(new Option('No tienes unidades asignadas', ''));
        catalog.properties.forEach((p) => el.property.add(new Option(p.name, p.id, false, Number(p.id) === Number(catalog.institution_id))));

        buildColumns();
        // Con un grupo guardado, las personas visibles ya se "vieron": respetar a quien se desmarcó
        if (sameUnitAsSaved) visiblePeople().forEach((p) => seenPeople.add(p.id));

        el.loading.style.display = 'none';
        el.content.style.display = 'block';
        render();
    }

    function buildColumns() {
        const cols = catalog.levels.map((lv) => ({ key: lv.key, title: lv.title }))
            .concat([{ key: 'people', title: catalog.people_title || 'Participantes' }]);
        el.columns.style.setProperty('--gm-cols', cols.length);
        el.columns.innerHTML = cols.map((c) => `
            <div class="umi-gm-panel">
                <div class="umi-gm-panel-head">
                    <strong>${esc(c.title)}</strong>
                    <span class="umi-gm-links">
                        <button type="button" data-gm-all="${c.key}">Todos</button>
                        <button type="button" data-gm-none="${c.key}">Ninguno</button>
                    </span>
                </div>
                ${c.key === 'people' ? '<input type="search" id="gmSearch" class="umi-gm-input umi-gm-search" placeholder="Buscar por nombre o RFC">' : ''}
                <div class="umi-gm-list" data-gm-list="${c.key}"></div>
            </div>`).join('');
        $('gmSearch').addEventListener('input', (e) => { searchTerm = norm(e.target.value); render(); });
    }

    // Elementos de cada nivel cuyo padre está elegido (el primer nivel siempre se muestra)
    function availableItems(levelIndex) {
        const lv = catalog.levels[levelIndex];
        if (levelIndex === 0) return lv.items;
        const parentKey = catalog.levels[levelIndex - 1].key;
        return lv.items.filter((it) => selected[parentKey].has(Number(it.parent)));
    }

    // Personas que coinciden con todos los niveles en los que tienen datos
    function visiblePeople() {
        return catalog.people.filter((p) => catalog.levels.every((lv) => {
            const ids = p.links?.[lv.key] || [];
            return ids.length === 0 || ids.some((id) => selected[lv.key].has(Number(id)));
        }));
    }

    function listHtml(items, kind, emptyText) {
        if (!items.length) return `<div class="umi-gm-empty">${esc(emptyText)}</div>`;
        return items.map((it) => it.title
            ? `<div class="umi-gm-group-title">${esc(it.title)}</div>`
            : `<label class="umi-gm-item"${it.hidden ? ' style="display:none"' : ''}>
                   <input type="checkbox" data-kind="${kind}" value="${it.id}" ${selected[kind].has(Number(it.id)) ? 'checked' : ''}>
                   <span>${esc(it.name)}${it.sub ? `<small>${esc(it.sub)}</small>` : ''}</span>
               </label>`).join('');
    }

    function setList(kind, html) {
        const box = el.columns.querySelector(`[data-gm-list="${kind}"]`);
        const top = box.scrollTop;
        box.innerHTML = html;
        box.scrollTop = top;
    }

    function render() {
        catalog.levels.forEach((lv, i) => {
            const items = availableItems(i);
            const validIds = new Set(items.map((it) => Number(it.id)));
            [...selected[lv.key]].forEach((id) => { if (!validIds.has(id)) selected[lv.key].delete(id); });

            let rows = items;
            if (i > 0) {   // agrupar por el nivel anterior
                const parentLv = catalog.levels[i - 1];
                const parentName = Object.fromEntries(parentLv.items.map((p) => [Number(p.id), p.name]));
                const order = Object.fromEntries(availableItems(i - 1).map((p, idx) => [Number(p.id), idx]));
                rows = [];
                let last = null;
                [...items].sort((a, b) => (order[Number(a.parent)] ?? 0) - (order[Number(b.parent)] ?? 0)).forEach((it) => {
                    if (Number(it.parent) !== last) { last = Number(it.parent); rows.push({ title: parentName[last] || '' }); }
                    rows.push(it);
                });
            }
            const emptyText = i === 0 ? lv.empty : (selected[catalog.levels[i - 1].key].size ? lv.empty : `Elige ${catalog.levels[i - 1].title.toLowerCase()}.`);
            setList(lv.key, listHtml(rows, lv.key, emptyText));
        });

        // Personas: aparecen sin marcar; se palomea a quien sí va
        const people = visiblePeople();
        const anyLevelSelected = catalog.levels.some((lv) => selected[lv.key].size);
        const shown = anyLevelSelected ? people : [];
        // Las personas aparecen sin palomear: se eligen una por una (o con "Todos")
        shown.forEach((p) => { if (!seenPeople.has(p.id)) seenPeople.add(p.id); });
        const shownIds = new Set(shown.map((p) => p.id));
        [...selected.people].forEach((id) => { if (!shownIds.has(id)) selected.people.delete(id); });

        const lastLevel = catalog.levels[catalog.levels.length - 1];
        setList('people', listHtml(
            shown.map((p) => ({ id: p.id, name: p.name, sub: p.sub, hidden: searchTerm && !norm(p.name + ' ' + (p.sub || '')).includes(searchTerm) })),
            'people',
            anyLevelSelected ? `No hay ${(catalog.people_title || 'participantes').toLowerCase()} registrados con esa selección.` : `Elige ${lastLevel.title.toLowerCase()}.`
        ));

        updateCounter(shown.length);
    }

    function updateCounter(total) {
        if (total === undefined) total = catalog.levels.some((lv) => selected[lv.key].size) ? visiblePeople().length : 0;
        const count = selected.people.size;
        const max = parseInt(el.max.value, 10);
        const who = (catalog.people_title || 'participantes').toLowerCase();
        let text = `${count} de ${total} ${who} seleccionado(s)`;
        const over = Number.isFinite(max) && count > max;
        if (over) text += ` — supera el máximo de ${max}`;
        el.counter.textContent = text;
        el.counter.classList.toggle('is-warning', over);
        el.save.disabled = !catalog || !catalog.properties.length;
    }

    // Marcar/desmarcar en cascada: un elemento arrastra a todos sus descendientes
    function cascade(levelIndex, ids, checked) {
        // Al marcar algo solo se muestran sus opciones de abajo; cada quien palomea lo que necesite
        if (checked) return;
        for (let i = levelIndex + 1; i < catalog.levels.length && ids.length; i++) {
            const lv = catalog.levels[i];
            const children = lv.items.filter((it) => ids.includes(Number(it.parent))).map((it) => Number(it.id));
            children.forEach((id) => checked ? selected[lv.key].add(id) : selected[lv.key].delete(id));
            ids = children;
        }
    }

    // ==========================================
    // LÓGICA DEL CHECKBOX "ABIERTO PARA TODOS"
    // ==========================================
    el.openForAll.addEventListener('change', (e) => {
        const isChecked = e.target.checked;
        
        if (isChecked) {
            // 1. Simular clic en "Todos" del primer nivel (ej. Propiedades/Clasificaciones)
            const firstLevelKey = catalog.levels[0].key;
            const btnAllFirstLevel = document.querySelector(`button[data-gm-all="${firstLevelKey}"]`);
            if (btnAllFirstLevel) btnAllFirstLevel.click();
            
            // 2. Para asegurar que todos los subniveles y personas se marquen, iteramos y marcamos todo
            setTimeout(() => {
                catalog.levels.forEach((lv) => {
                    const btnAllLevel = document.querySelector(`button[data-gm-all="${lv.key}"]`);
                    if (btnAllLevel) btnAllLevel.click();
                });
                // Finalmente, marcamos a todas las personas
                const btnAllPeople = document.querySelector(`button[data-gm-all="people"]`);
                if (btnAllPeople) btnAllPeople.click();
            }, 100); 
            // Usamos setTimeout breve para darle tiempo al DOM de procesar el cascade del nivel 1
        } else {
            // Si desmarca, limpiamos todo
            catalog.levels.forEach(lv => selected[lv.key].clear());
            selected.people.clear();
            render();
        }
    });
    // ==========================================

    overlay.addEventListener('change', (e) => {
        const cb = e.target.closest('input[type="checkbox"][data-kind]');
        if (!cb) return;
        const kind = cb.dataset.kind;
        const id = Number(cb.value);
        if (cb.checked) selected[kind].add(id); else selected[kind].delete(id);
        
        // Si el usuario cambia algo manualmente, evaluamos si desmarcar "Abierto para todos"
        if(!cb.checked && el.openForAll.checked) {
            el.openForAll.checked = false;
        }

        if (kind === 'people') { updateCounter(); return; }
        cascade(catalog.levels.findIndex((lv) => lv.key === kind), [id], cb.checked);
        render();
    });

    overlay.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-gm-all],[data-gm-none]');
        if (!btn) return;
        const all = btn.hasAttribute('data-gm-all');
        const kind = all ? btn.dataset.gmAll : btn.dataset.gmNone;
        
        if (kind === 'people') {
            if (all) visiblePeople().forEach((p) => selected.people.add(p.id)); else selected.people.clear();
            render();
            return;
        }
        const idx = catalog.levels.findIndex((lv) => lv.key === kind);
        const ids = availableItems(idx).map((it) => Number(it.id));
        ids.forEach((id) => all ? selected[kind].add(id) : selected[kind].delete(id));
        cascade(idx, ids, all);
        render();
    });

    el.max.addEventListener('input', () => updateCounter());
    el.property.addEventListener('change', () => load(el.property.value, false));
    el.cancel.addEventListener('click', close);
    el.close.addEventListener('click', close);
    overlay.addEventListener('mousedown', (e) => { if (e.target === overlay) close(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && overlay.classList.contains('is-open')) close(); });

    el.save.addEventListener('click', async () => {
        const users = [...selected.people];
        const who = (catalog.people_title || 'participantes').toLowerCase();
        // Sin confirm() del navegador: el primer clic avisa, el segundo guarda la lista vacía
        if (!users.length && !confirmEmpty) {
            confirmEmpty = true;
            el.error.textContent = `No hay ${who} seleccionados. Presiona "Guardar lista" otra vez para guardarla vacía.`;
            el.error.style.display = 'block';
            return;
        }
        confirmEmpty = false;

        el.save.disabled = true;
        el.save.textContent = 'Guardando…';
        el.error.style.display = 'none';

        const selections = {};
        catalog.levels.forEach((lv) => { selections[lv.key] = [...selected[lv.key]]; });

        // Abierto = se seleccionó todo (todos invitados); si no, cerrado
        const abierto = catalog.levels.every((lv) => lv.items.length && lv.items.every((it) => selected[lv.key].has(Number(it.id))));
        el.type.value = abierto ? 'abierto' : 'cerrado';

        try {
            const res = await fetch(storeTpl.replace('__ID__', sessionId), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf },
                credentials: 'same-origin',
                body: JSON.stringify({
                    session_id: sessionId,
                    institution_id: el.property.value || null,
                    selections: selections,
                    users: users,
                    type: el.type.value,
                    min_participants: null,
                    max_participants: null,
                }),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const first = data.errors ? Object.values(data.errors)[0][0] : (data.message || 'HTTP ' + res.status);
                throw new Error(first);
            }
            window.location.reload();
        } catch (e) {
            el.error.textContent = 'No se pudo guardar: ' + e.message;
            el.error.style.display = 'block';
            el.save.disabled = false;
            el.save.textContent = 'Guardar lista';
        }
    });

    window.abrirListaParticipantes = open;
})();
</script>