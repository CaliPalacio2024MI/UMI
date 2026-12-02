{{--
    Módulo "Estadísticas" (menú Cursos, reunión 1 dic).
    Todos los cursos que gestiona la persona (presenciales, virtuales e híbridos):
    cuántos hay y de qué tipo, quiénes los toman, cuántos aprobaron y cuáles nadie ha tomado.
    Al dar clic en un curso se despliegan sus participantes. Botón para exportar a Excel.
--}}
@extends('layouts.app')

@section('title', 'Estadísticas')

@section('content')
@php
    $modInfo = fn ($m) => match ($m) {
        'presencial' => ['fa-solid fa-user', 'Presencial'],
        'hibrida'    => ['fa-solid fa-book-open-reader', 'Híbrido'],
        default      => ['fa-solid fa-computer', 'Virtual'],
    };
    $claseEstado = fn ($e) => match ($e) {
        'Aprobado', 'Completado' => 'is-ok',
        'En progreso' => 'is-prog',
        default => 'is-ini',
    };
    $etiquetaPersonas = $esUniversidad ? 'Alumnos' : 'Anfitriones';
    $columnas = $esUniversidad ? 7 : 8;
@endphp

<div class="est-view">
    <div class="est-head">
        <div>
            <h1 class="est-title">Estadísticas</h1>
            <p class="est-sub">{{ optional($institucion)->name }}</p>
        </div>
        @if($cursos->isNotEmpty())
            {{-- Descarga exactamente lo que está filtrado --}}
            <a href="{{ route('courses.estadisticas.excel', request()->query()) }}" class="est-excel" data-no-intercept>
                <i class="fa-solid fa-file-excel"></i> Exportar a Excel
            </a>
        @endif
    </div>

    @if($listaCursos->isEmpty())
        <div class="est-vacio">
            <i class="fa-solid fa-chart-column"></i>
            <h3>Aún no hay cursos</h3>
            <p>Cuando crees cursos, aquí verás sus estadísticas.</p>
        </div>
    @else
        {{-- Filtros: se aplican a los recuadros, las gráficas, la tabla y el Excel --}}
        <form method="GET" action="{{ route('courses.estadisticas') }}" class="est-filtros">
            <label class="est-buscar">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" name="q" value="{{ $filtros['q'] }}" placeholder="Buscar curso o participante" aria-label="Buscar curso o participante">
            </label>
            <select name="curso" class="est-select" aria-label="Curso">
                <option value="">Todos los cursos</option>
                @foreach($listaCursos as $lc)
                    <option value="{{ $lc->id }}" @selected($filtros['curso'] === (int) $lc->id)>{{ $lc->title }}</option>
                @endforeach
            </select>
            <select name="mod" class="est-select" aria-label="Modalidad">
                <option value="">Todas las modalidades</option>
                <option value="presencial" @selected($filtros['mod'] === 'presencial')>Presencial</option>
                <option value="virtual" @selected($filtros['mod'] === 'virtual')>Virtual</option>
                <option value="hibrida" @selected($filtros['mod'] === 'hibrida')>Híbrido</option>
            </select>
            <select name="part" class="est-select" aria-label="Participantes">
                <option value="">Con y sin participantes</option>
                <option value="con" @selected($filtros['part'] === 'con')>Con participantes</option>
                <option value="sin" @selected($filtros['part'] === 'sin')>Sin participantes</option>
            </select>
            <label class="est-fecha">Desde <input type="date" name="desde" value="{{ $filtros['desde'] }}"></label>
            <label class="est-fecha">Hasta <input type="date" name="hasta" value="{{ $filtros['hasta'] }}"></label>
            <button type="submit" class="est-btn">Filtrar</button>
            @if($hayFiltros)
                <a href="{{ route('courses.estadisticas') }}" class="est-btn est-btn-sec">Limpiar</a>
            @endif
        </form>

        @if($cursos->isEmpty())
            <div class="est-vacio">
                <i class="fa-solid fa-filter"></i>
                <h3>No hay cursos con esos filtros</h3>
                <p>Cambia o limpia los filtros.</p>
            </div>
        @else
        {{-- Recuadros generales --}}
        <div class="est-cards">
            <div class="est-card">
                <span class="est-card-label" style="color:#223f70;"><i class="fa-solid fa-book"></i> Cursos</span>
                <strong class="est-card-value">{{ $totales['cursos'] }}</strong>
                <div class="est-chips">
                    <span>{{ $porModalidad['presencial'] }} presencial</span>
                    <span>{{ $porModalidad['virtual'] }} virtual</span>
                    <span>{{ $porModalidad['hibrida'] }} híbrido</span>
                </div>
            </div>
            <div class="est-card">
                <span class="est-card-label" style="color:#b7791f;"><i class="fa-solid fa-users"></i> {{ $etiquetaPersonas }}</span>
                <strong class="est-card-value">{{ $totales['personas'] }}</strong>
                <div class="est-chips">
                    <span>{{ $totales['en_progreso'] }} en progreso</span>
                    <span>{{ $totales['sin_iniciar'] }} sin iniciar</span>
                </div>
            </div>
            <div class="est-card">
                <span class="est-card-label" style="color:#0f766e;"><i class="fa-solid fa-award"></i> Reconocimientos</span>
                <strong class="est-card-value">{{ $totales['aprobados'] }}</strong>
                <div class="est-chips">
                    <span>{{ $totales['sin_participantes'] }} curso(s) sin participantes</span>
                </div>
            </div>
            <div class="est-card">
                <span class="est-card-label" style="color:#0f766e;"><i class="fa-solid fa-percent"></i> Aprobación</span>
                <strong class="est-card-value">{{ $totales['porcentaje'] }}%</strong>
                <div class="est-bar"><div style="width: {{ $totales['porcentaje'] }}%"></div></div>
            </div>
        </div>

        {{-- Gráficas --}}
        @php
            $conPart = $cursos->where('participantes', '>', 0)->values();
            $graf = [
                'cursos'      => $conPart->map(fn ($c) => \Illuminate\Support\Str::limit($c['curso']->title, 34))->values(),
                'aprobados'   => $conPart->pluck('aprobados')->values(),
                'enProgreso'  => $conPart->pluck('en_progreso')->values(),
                'sinIniciar'  => $conPart->pluck('sin_iniciar')->values(),
                'modalidad'   => [$porModalidad['presencial'], $porModalidad['virtual'], $porModalidad['hibrida']],
                'estados'     => [$totales['aprobados'], $totales['en_progreso'], $totales['sin_iniciar']],
            ];
        @endphp
        <div class="est-graficas">
            <div class="est-graf est-graf-ancha">
                <h3>Participantes por curso</h3>
                @if($conPart->isEmpty())
                    <p class="est-graf-vacia">Ningún curso tiene participantes todavía.</p>
                @else
                    <div class="est-lienzo" style="height: {{ max(180, 46 * $conPart->count() + 60) }}px;">
                        <canvas id="grafCursos" aria-label="Participantes por curso"></canvas>
                    </div>
                @endif
            </div>
            <div class="est-graf">
                <h3>Estado de los participantes</h3>
                <div class="est-lienzo est-lienzo-dona"><canvas id="grafEstados" aria-label="Estado de los participantes"></canvas></div>
            </div>
            <div class="est-graf">
                <h3>Cursos por modalidad</h3>
                <div class="est-lienzo est-lienzo-dona"><canvas id="grafModalidad" aria-label="Cursos por modalidad"></canvas></div>
            </div>
        </div>
        <script type="application/json" id="estDatosGraficas">@json($graf)</script>

        {{-- Tabla por curso: clic para ver a sus participantes --}}
        <div class="est-table-wrap">
            <table class="est-table" id="estTabla">
                <thead>
                    <tr>
                        <th style="width:34px;"></th>
                        <th>Curso</th>
                        <th class="est-c">Creado</th>
                        <th class="est-c">Participantes</th>
                        <th class="est-c">Sin iniciar</th>
                        <th class="est-c">En progreso</th>
                        <th class="est-c">Aprobados</th>
                        <th>% de aprobación</th>
                    </tr>
                </thead>
                @foreach($cursos as $c)
                    @php
                        [$icono, $modTexto] = $modInfo($c['modalidad']);
                    @endphp
                    <tbody class="est-grupo">
                        <tr class="est-fila" tabindex="0" role="button" aria-expanded="false">
                            <td class="est-c"><i class="fa-solid fa-chevron-right est-flecha"></i></td>
                            <td>
                                <span class="est-curso">{{ $c['curso']->title }}</span>
                                <span class="est-mod"><i class="{{ $icono }}"></i> {{ $modTexto }}</span>
                            </td>
                            <td class="est-c">{{ optional($c['curso']->created_at)->format('d/m/Y') ?? '—' }}</td>
                            <td class="est-c"><strong>{{ $c['participantes'] }}</strong></td>
                            <td class="est-c">{{ $c['sin_iniciar'] }}</td>
                            <td class="est-c">{{ $c['en_progreso'] }}</td>
                            <td class="est-c"><span class="est-cuenta">{{ $c['aprobados'] }}</span></td>
                            <td class="est-prog">
                                <span>{{ $c['porcentaje'] }}%</span>
                                <div class="est-bar"><div style="width: {{ $c['porcentaje'] }}%"></div></div>
                            </td>
                        </tr>
                        <tr class="est-detalle" hidden>
                            <td colspan="8">
                                @if($c['filas']->isEmpty())
                                    <div class="est-nadie">Nadie ha tomado este curso todavía.</div>
                                @else
                                    <div class="est-sub-wrap">
                                        <table class="est-sub-tabla">
                                            <thead>
                                                <tr>
                                                    <th>Nombre</th>
                                                    <th>RFC</th>
                                                    <th>{{ $esUniversidad ? 'Carrera' : 'Departamento' }}</th>
                                                    @unless($esUniversidad)<th>Puesto</th>@endunless
                                                    <th>Avance</th>
                                                    <th class="est-c">Estado</th>
                                                    <th class="est-c">Calificación</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($c['filas'] as $f)
                                                    @php $perfil = $perfiles[$f['persona']->id] ?? ['area' => '—', 'puesto' => '—']; @endphp
                                                    <tr>
                                                        <td class="est-nombre">{{ \App\Services\Certificados::nombre($f['persona']) }}</td>
                                                        <td>{{ $f['persona']->RFC ?? '—' }}</td>
                                                        <td>{{ $perfil['area'] ?? '—' }}</td>
                                                        @unless($esUniversidad)<td>{{ $perfil['puesto'] ?? '—' }}</td>@endunless
                                                        <td class="est-prog">
                                                            <span>{{ (int) $f['progreso'] }}%</span>
                                                            <div class="est-bar"><div style="width: {{ (int) $f['progreso'] }}%"></div></div>
                                                        </td>
                                                        <td class="est-c"><span class="est-estado {{ $claseEstado($f['estado']) }}">{{ $f['estado'] }}</span></td>
                                                        <td class="est-c">{{ is_null($f['calificacion']) ? '—' : $f['calificacion'] }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                @endforeach
            </table>
        </div>
        @endif
    @endif
</div>

<style>
    .est-view { padding-bottom: 30px; }
    .est-head { display:flex; align-items:flex-start; justify-content:space-between; gap:14px; flex-wrap:wrap; margin-bottom:18px; }
    .est-title { font-size:28px; font-weight:800; color:#1e293b; margin:0; }
    .est-sub { margin:4px 0 0; color:#64748b; }
    .est-excel { display:inline-flex; align-items:center; gap:8px; padding:10px 16px; border-radius:10px; background:#1d6f42; color:#fff !important; font-weight:700; text-decoration:none; white-space:nowrap; }
    .est-excel:hover { background:#155232; }
    .est-cards { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:14px; margin-bottom:16px; }
    .est-card { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:14px 18px; box-shadow:0 2px 6px rgba(0,0,0,.06); min-width:0; }
    .est-card-label { display:flex; align-items:center; gap:8px; font-size:.85rem; font-weight:700; }
    .est-card-value { display:block; font-size:1.8rem; color:#1e293b; margin-top:4px; }
    .est-chips { display:flex; flex-wrap:wrap; gap:6px; margin-top:6px; }
    .est-chips span { font-size:.75rem; color:#475569; background:#f1f5f9; border-radius:99px; padding:2px 8px; }
    .est-filtros { display:flex; flex-wrap:wrap; align-items:center; gap:10px; margin-bottom:16px; }
    .est-fecha { display:flex; align-items:center; gap:6px; margin:0; font-size:.85rem; color:#475569; }
    .est-fecha input { border:1px solid #cfd8e6; border-radius:8px; padding:7px 8px; background:#fff; }
    .est-btn { border:0; border-radius:8px; padding:9px 18px; background:#2f4b7c; color:#fff !important; font-weight:700; text-decoration:none; cursor:pointer; }
    .est-btn-sec { background:#e2e8f0; color:#1e293b !important; }
    .est-graficas { display:grid; grid-template-columns:2fr 1fr 1fr; gap:14px; margin-bottom:16px; }
    .est-graf { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:14px 16px; box-shadow:0 2px 6px rgba(0,0,0,.06); min-width:0; }
    .est-graf h3 { font-size:.95rem; font-weight:700; color:#1e293b; margin:0 0 10px; }
    .est-lienzo { position:relative; width:100%; }
    .est-lienzo-dona { height:230px; }
    .est-graf-vacia { color:#94a3b8; margin:30px 0; text-align:center; }
    @media (max-width: 1100px) { .est-graficas { grid-template-columns:1fr 1fr; } .est-graf-ancha { grid-column:1 / -1; } }
    @media (max-width: 700px) { .est-graficas { grid-template-columns:1fr; } }
    .est-buscar { flex:1 1 260px; display:flex; align-items:center; gap:8px; border:1px solid #cfd8e6; border-radius:8px; padding:0 10px; background:#fff; margin:0; }
    .est-buscar i { color:#94a3b8; }
    .est-buscar input { border:0; outline:0; padding:9px 0; width:100%; background:transparent; }
    .est-select { border:1px solid #cfd8e6; border-radius:8px; padding:8px 10px; background:#fff; min-width:180px; }
    .est-table-wrap { overflow:auto; border:1px solid #e2e8f0; border-radius:10px; background:#fff; }
    .est-table { width:100%; border-collapse:collapse; font-size:.9rem; }
    .est-table > thead th { background:#2f4b7c; color:#fff; padding:10px 12px; font-weight:600; white-space:nowrap; text-align:left; }
    .est-table td { padding:10px 12px; border-top:1px solid #eef2f7; vertical-align:middle; color:#334155; text-align:left; }
    .est-table th.est-c, .est-table td.est-c, .est-sub-tabla .est-c { text-align:center; }
    .est-fila { cursor:pointer; }
    .est-fila:hover { background:#f8fafc; }
    .est-fila:focus-visible { outline:2px solid #223f70; outline-offset:-2px; }
    .est-flecha { color:#64748b; transition:transform .15s; }
    .est-grupo.abierto .est-flecha { transform:rotate(90deg); color:#223f70; }
    .est-grupo.abierto .est-fila { background:#f1f5fb; }
    .est-detalle > td { background:#f8fafc; padding:10px 16px 14px 54px !important; }
    .est-sub-wrap { overflow:auto; }
    .est-sub-tabla { width:100%; border-collapse:collapse; background:#fff; border:1px solid #e2e8f0; }
    .est-sub-tabla th { background:#eef2f8; color:#223f70; padding:8px 10px; font-size:.8rem; font-weight:700; white-space:nowrap; text-align:left; }
    .est-sub-tabla td { padding:8px 10px; border-top:1px solid #eef2f7; }
    .est-curso, .est-nombre { font-weight:600; color:#1e293b; }
    .est-curso { display:block; }
    .est-mod { display:inline-flex; align-items:center; gap:5px; margin-top:3px; font-size:.75rem; font-weight:700; color:#fff; background:rgba(13,34,64,.85); padding:2px 8px; border-radius:99px; }
    .est-cuenta { display:inline-block; min-width:28px; padding:2px 8px; border-radius:99px; background:#dcfce7; color:#166534; font-weight:700; }
    .est-prog { min-width:130px; }
    .est-prog span { font-size:.82rem; color:#334155; white-space:nowrap; }
    .est-bar { height:6px; background:#edf2f7; border-radius:99px; overflow:hidden; margin-top:4px; }
    .est-bar > div { height:100%; background:#2f4b7c; border-radius:99px; }
    .est-estado { display:inline-block; padding:2px 10px; border-radius:99px; font-size:.75rem; font-weight:700; white-space:nowrap; }
    .est-estado.is-ok { background:#dcfce7; color:#166534; }
    .est-estado.is-prog { background:#fef3c7; color:#92400e; }
    .est-estado.is-ini { background:#f1f5f9; color:#64748b; }
    .est-nadie, .est-empty { padding:16px !important; text-align:center !important; color:#94a3b8; }
    .est-vacio { background:#fff; border:1px dashed #cbd5e1; border-radius:12px; padding:36px; text-align:center; color:#64748b; }
    .est-vacio > i { font-size:2.4rem; color:#2f4b7c; margin-bottom:10px; }
    .est-vacio h3 { color:#1e293b; margin:6px 0; }
    @media (max-width: 1000px) {
        .est-cards { grid-template-columns:repeat(2, minmax(0, 1fr)); }
    }
    /* Celular */
    @media (max-width: 600px) {
        .est-title { font-size:22px; }
        .est-cards { gap:8px; }
        .est-card { padding:10px 12px; }
        .est-card-value { font-size:1.4rem; }
        .est-select { min-width:0; flex:1 1 140px; }
        .est-detalle > td { padding:8px !important; }
        .est-excel { width:100%; justify-content:center; }
    }
</style>

<script>
(function () {
    // Abrir / cerrar un curso para ver a sus participantes
    const tabla = document.getElementById('estTabla');
    if (tabla) {
        tabla.querySelectorAll('.est-grupo').forEach((g) => {
            const fila = g.querySelector('.est-fila');
            const alternar = () => {
                const abierto = !g.classList.contains('abierto');
                g.classList.toggle('abierto', abierto);
                g.querySelector('.est-detalle').hidden = !abierto;
                fila.setAttribute('aria-expanded', abierto ? 'true' : 'false');
            };
            fila.addEventListener('click', alternar);
            fila.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); alternar(); }
            });
        });
    }

    // Gráficas (Chart.js ya viene cargado en el layout)
    const nodo = document.getElementById('estDatosGraficas');
    if (!nodo || typeof Chart === 'undefined') return;
    const d = JSON.parse(nodo.textContent);
    const VERDE = '#16a34a', AMBAR = '#f59e0b', GRIS = '#cbd5e1';
    const conEtiquetas = (typeof ChartDataLabels !== 'undefined') ? [ChartDataLabels] : [];
    const sinEtiquetas = { datalabels: { display: false } };

    // Evita dobles gráficas si la página se vuelve a abrir sin recargar
    ['grafCursos', 'grafEstados', 'grafModalidad'].forEach((id) => {
        const c = document.getElementById(id);
        const previa = c && Chart.getChart(c);
        if (previa) previa.destroy();
    });

    const lienzoCursos = document.getElementById('grafCursos');
    if (lienzoCursos) {
        new Chart(lienzoCursos, {
            type: 'bar',
            data: {
                labels: d.cursos,
                datasets: [
                    { label: 'Aprobados', data: d.aprobados, backgroundColor: VERDE },
                    { label: 'En progreso', data: d.enProgreso, backgroundColor: AMBAR },
                    { label: 'Sin iniciar', data: d.sinIniciar, backgroundColor: GRIS },
                ],
            },
            options: {
                indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                scales: { x: { stacked: true, beginAtZero: true, ticks: { precision: 0 } }, y: { stacked: true } },
                plugins: Object.assign({ legend: { position: 'bottom' } }, sinEtiquetas),
            },
        });
    }

    const dona = (id, etiquetas, valores, colores) => {
        const lienzo = document.getElementById(id);
        if (!lienzo) return;
        const total = valores.reduce((a, b) => a + b, 0);
        new Chart(lienzo, {
            type: 'doughnut',
            data: { labels: etiquetas, datasets: [{ data: valores, backgroundColor: colores, borderWidth: 2 }] },
            plugins: conEtiquetas,
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '58%',
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: { callbacks: { label: (c) => `${c.label}: ${c.raw} (${total ? Math.round(c.raw * 100 / total) : 0}%)` } },
                    datalabels: {
                        color: '#fff', font: { weight: 'bold' },
                        formatter: (v) => (total && v) ? Math.round(v * 100 / total) + '%' : '',
                    },
                },
            },
        });
    };
    dona('grafEstados', ['Aprobados', 'En progreso', 'Sin iniciar'], d.estados, [VERDE, AMBAR, GRIS]);
    dona('grafModalidad', ['Presencial', 'Virtual', 'Híbrido'], d.modalidad, ['#2f4b7c', '#0ea5e9', '#8b5cf6']);
})();
</script>
@endsection
