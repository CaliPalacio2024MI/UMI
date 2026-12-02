{{--
    Selección de cursos que conforman un curso híbrido (crear y editar).
    Mantiene el <select id="courses_select" name="selected_courses[]"> oculto, así el
    envío del formulario y la suma de horas siguen funcionando igual.
    Parámetros: $courses, $hc_selected (ids seleccionados)
--}}
@php
    $hc_selected = collect(old('selected_courses', $hc_selected ?? []))->map(fn ($id) => (int) $id)->all();
    $hc_lista = $courses->filter(fn ($c) => $c->modality !== 'hibrida');
@endphp

<div class="hc-picker">
    <div class="hc-head">
        <label class="hc-label">Cursos que lo conforman</label>
        <span class="hc-count" id="hcCount">0 seleccionados</span>
    </div>

    <div class="hc-tools">
        <div class="hc-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" id="hcBuscar" placeholder="Buscar curso" autocomplete="off">
        </div>
        <div class="hc-filtros" role="group">
            <button type="button" class="hc-filtro activo" data-f="todos">Todos</button>
            <button type="button" class="hc-filtro" data-f="virtual"><i class="fa-solid fa-computer"></i> Virtual</button>
            <button type="button" class="hc-filtro" data-f="presencial"><i class="fa-solid fa-user"></i> Presencial</button>
        </div>
    </div>

    <div class="hc-grid" id="hcGrid">
        @forelse($hc_lista as $c)
            <button type="button" class="hc-item" data-id="{{ $c->id }}" data-mod="{{ $c->modality }}"
                    data-q="{{ mb_strtolower($c->title) }}" aria-pressed="false">
                <img src="{{ $c->image ? asset('storage/' . $c->image) : asset('images/curso-default.jpg') }}"
                     onerror="this.onerror=null; this.src='{{ asset('images/curso-default.jpg') }}';" alt="">
                <span class="hc-info">
                    <span class="hc-title">{{ $c->title }}</span>
                    <span class="hc-meta">
                        <i class="{{ $c->modality === 'virtual' ? 'fa-solid fa-computer' : 'fa-solid fa-user' }}"></i>
                        {{ ucfirst($c->modality) }} · {{ (int) $c->hours }} h
                    </span>
                </span>
                <span class="hc-check"><i class="fa-solid fa-check"></i></span>
            </button>
        @empty
            <p class="hc-vacio">No hay cursos virtuales o presenciales para agregar.</p>
        @endforelse
        <p class="hc-vacio" id="hcSinResultados" style="display:none;">Sin resultados.</p>
    </div>

    <select id="courses_select" name="selected_courses[]" multiple hidden>
        @foreach($hc_lista as $c)
            <option value="{{ $c->id }}" data-hours="{{ $c->hours }}" data-mod="{{ $c->modality }}"
                {{ in_array((int) $c->id, $hc_selected, true) ? 'selected' : '' }}>{{ $c->title }}</option>
        @endforeach
    </select>
</div>

<style>
    .hc-picker { margin-top: 6px; }
    .hc-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 8px; }
    .hc-label { font-weight: 600; color: #0d2240; margin: 0; }
    .hc-count { font-size: .85rem; font-weight: 600; color: #223f70; background: #e8eef8; padding: 3px 10px; border-radius: 999px; }
    .hc-tools { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 10px; }
    .hc-search { flex: 1 1 220px; display: flex; align-items: center; gap: 8px; border: 1px solid #cfd8e6; border-radius: 8px; padding: 0 10px; background: #fff; }
    .hc-search i { color: #94a3b8; }
    .hc-search input { border: 0; outline: 0; padding: 9px 0; width: 100%; font-size: .95rem; background: transparent; }
    .hc-filtros { display: flex; gap: 6px; }
    .hc-filtro { border: 1px solid #cfd8e6; background: #fff; color: #334155; border-radius: 999px; padding: 6px 12px; font-size: .85rem; cursor: pointer; }
    .hc-filtro.activo { background: #223f70; border-color: #223f70; color: #fff; }
    .hc-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 10px; max-height: 330px; overflow-y: auto; padding: 2px; }
    .hc-item { position: relative; display: flex; align-items: center; gap: 10px; text-align: left; border: 1.5px solid #dbe3ef; background: #fff; border-radius: 10px; padding: 8px; cursor: pointer; transition: border-color .15s, box-shadow .15s; }
    .hc-item:hover { border-color: #9fb3d4; }
    .hc-item img { width: 54px; height: 54px; border-radius: 8px; object-fit: cover; flex-shrink: 0; background: #eef2f7; }
    .hc-info { display: flex; flex-direction: column; min-width: 0; padding-right: 22px; }
    .hc-title { font-weight: 600; color: #0d2240; font-size: .92rem; line-height: 1.25; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .hc-meta { font-size: .8rem; color: #64748b; margin-top: 3px; }
    .hc-check { position: absolute; top: 8px; right: 8px; width: 20px; height: 20px; border-radius: 50%; border: 1.5px solid #cbd5e1; display: grid; place-items: center; font-size: .7rem; color: transparent; background: #fff; }
    .hc-item[aria-pressed="true"] { border-color: #223f70; box-shadow: 0 0 0 3px rgba(34, 63, 112, .12); background: #f6f9fd; }
    .hc-item[aria-pressed="true"] .hc-check { background: #223f70; border-color: #223f70; color: #fff; }
    .hc-vacio { grid-column: 1 / -1; color: #64748b; margin: 6px 0; }
</style>

<script>
(function () {
    const select = document.getElementById('courses_select');
    const grid = document.getElementById('hcGrid');
    if (!select || !grid) return;
    const items = Array.from(grid.querySelectorAll('.hc-item'));
    const buscar = document.getElementById('hcBuscar');
    const contador = document.getElementById('hcCount');
    const sinRes = document.getElementById('hcSinResultados');
    let filtro = 'todos';

    const opcion = (id) => select.querySelector(`option[value="${id}"]`);

    function pintar() {
        let n = 0, horas = 0;
        items.forEach((it) => {
            const op = opcion(it.dataset.id);
            const sel = !!(op && op.selected);
            it.setAttribute('aria-pressed', sel ? 'true' : 'false');
            if (sel) { n++; horas += Number(op.dataset.hours || 0); }
        });
        contador.textContent = n ? `${n} seleccionado${n === 1 ? '' : 's'} · ${horas} h` : '0 seleccionados';
    }

    function filtrar() {
        const q = (buscar.value || '').trim().toLowerCase();
        let visibles = 0;
        items.forEach((it) => {
            const ok = (filtro === 'todos' || it.dataset.mod === filtro) && (!q || it.dataset.q.includes(q));
            it.style.display = ok ? '' : 'none';
            if (ok) visibles++;
        });
        if (sinRes) sinRes.style.display = items.length && !visibles ? '' : 'none';
    }

    items.forEach((it) => it.addEventListener('click', () => {
        const op = opcion(it.dataset.id);
        if (!op) return;
        op.selected = !op.selected;
        select.dispatchEvent(new Event('change', { bubbles: true })); // recalcula horas
        pintar();
    }));

    document.querySelectorAll('.hc-filtro').forEach((b) => b.addEventListener('click', () => {
        document.querySelectorAll('.hc-filtro').forEach((x) => x.classList.toggle('activo', x === b));
        filtro = b.dataset.f;
        filtrar();
    }));
    buscar.addEventListener('input', filtrar);
    select.addEventListener('change', pintar);
    const modalidad = document.getElementById('modality');
    if (modalidad) modalidad.addEventListener('change', () => setTimeout(pintar, 0));

    pintar();
})();
</script>
