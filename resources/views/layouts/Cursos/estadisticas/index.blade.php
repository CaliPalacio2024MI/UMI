@extends('layouts.app')

@section('title', 'Estadísticas - ' . $course->title)

@vite(['resources/css/Cursos/horarios.css'])

@section('content')
@php
    $resumen = $datos['resumen'];
    $bloques = $datos['bloques'];
    $general = $datos['general'];
    $pond    = $datos['ponderacion'];
    $iconoMod = fn ($m) => $m === 'presencial' ? 'fa-solid fa-user' : 'fa-solid fa-computer';
    $claseEstado = fn ($e) => match ($e) {
        'Completado', 'Aprobado' => 'is-ok',
        'En progreso' => 'is-prog',
        default => 'is-ini',
    };
    $areaTitulo = $esUniversidad ? 'Carrera' : 'Departamento';

    // Recuadros de arriba: cambian según la pestaña (General o un curso)
    $recuadros = ['general' => $resumen];
    foreach ($bloques as $b) {
        $recuadros['c' . $b['id']] = [
            'total'       => $b['total'],
            'asistieron'  => $b['asistieron'],
            'porcentaje'  => $b['porcentaje'],
            'completaron' => $b['filas']->whereIn('estado', ['Completado', 'Aprobado'])->count(),
        ];
    }
@endphp

<div class="container-fluid horarios-view est-view">

    <div class="est-head">
        <div>
            <h1 class="est-title">Estadísticas: {{ $course->title }}</h1>
            <div class="est-chips">
                <span class="est-chip"><i class="fa-solid fa-computer"></i> Virtual {{ $pond['virtual'] }}%</span>
                <span class="est-chip"><i class="fa-solid fa-user"></i> Presencial {{ $pond['presencial'] }}%</span>
                <span class="est-chip"><i class="fa-solid fa-layer-group"></i> {{ $bloques->count() }} curso(s)</span>
            </div>
        </div>
        <a href="{{ url('/cursos') }}" class="btn-salir"><i class="fas fa-arrow-left"></i> Salir</a>
    </div>

    @if($errors->any())
        <div class="est-error"><i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}</div>
    @endif

    {{-- Filtro de fechas --}}
    <form method="GET" action="{{ route('courses.stats', $course) }}" class="est-filtros">
        <div class="est-filtro">
            <label for="desde">Desde</label>
            <input type="date" id="desde" name="desde" value="{{ $desde }}">
        </div>
        <div class="est-filtro">
            <label for="hasta">Hasta</label>
            <input type="date" id="hasta" name="hasta" value="{{ $hasta }}">
        </div>
        <button type="submit" class="est-btn"><i class="fa-solid fa-filter"></i> Filtrar</button>
        @if($desde || $hasta)
            <a href="{{ route('courses.stats', $course) }}" class="est-btn est-btn-outline">Limpiar</a>
        @endif
    </form>

    {{-- Resumen --}}
    <div class="est-cards">
        <div class="est-card">
            <span class="est-card-label" style="color:#2f4b7c;"><i class="fa-solid fa-users"></i> Participantes</span>
            <strong class="est-card-value" data-k="total">{{ $resumen['total'] }}</strong>
        </div>
        <div class="est-card">
            <span class="est-card-label" style="color:#1e8449;"><i class="fa-solid fa-user-check"></i> Asistieron</span>
            <strong class="est-card-value" data-k="asistieron">{{ $resumen['asistieron'] }}</strong>
        </div>
        <div class="est-card">
            <span class="est-card-label" style="color:#b7791f;"><i class="fa-solid fa-percent"></i> Asistencia</span>
            <strong class="est-card-value" data-k="porcentaje">{{ $resumen['porcentaje'] }}%</strong>
            <div class="est-bar"><div id="estBarPct" style="width:{{ $resumen['porcentaje'] }}%"></div></div>
        </div>
        <div class="est-card">
            <span class="est-card-label" style="color:#0f766e;"><i class="fa-solid fa-award"></i> Completaron</span>
            <strong class="est-card-value" data-k="completaron">{{ $resumen['completaron'] }}</strong>
        </div>
    </div>

    @if($bloques->isEmpty())
        <div class="est-vacio">Este curso híbrido aún no tiene cursos afiliados.</div>
    @else

    {{-- Pestañas: General + una por curso --}}
    <div class="est-tabs" role="tablist">
        <button type="button" class="est-tab activo" data-tab="general" role="tab">
            <i class="fa-solid fa-table-list"></i> General
        </button>
        @foreach($bloques as $b)
            <button type="button" class="est-tab" data-tab="c{{ $b['id'] }}" role="tab" title="{{ $b['titulo'] }}">
                <i class="{{ $iconoMod($b['modalidad']) }}"></i> <span>{{ $b['titulo'] }}</span>
            </button>
        @endforeach
        <div class="est-buscar">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" id="estBuscar" placeholder="Buscar nombre o RFC" autocomplete="off">
        </div>
    </div>

    {{-- GENERAL --}}
    <section class="est-panel" data-panel="general">
        <div class="est-table-wrap">
            <table class="est-table">
                <thead>
                    <tr>
                        <th class="est-c">#</th>
                        <th>Nombre</th>
                        <th>RFC</th>
                        @foreach($bloques as $b)
                            <th class="est-th-curso est-c" title="{{ $b['titulo'] }}"><i class="{{ $iconoMod($b['modalidad']) }}"></i> {{ \Illuminate\Support\Str::limit($b['titulo'], 22) }}</th>
                        @endforeach
                        <th class="est-c" title="Virtual {{ $pond['virtual'] }}% + Presencial {{ $pond['presencial'] }}%">Final ponderado</th>
                        <th class="est-c">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($general as $i => $p)
                        <tr data-q="{{ mb_strtolower($p['nombre'] . ' ' . $p['rfc']) }}">
                            <td class="est-c">{{ $i + 1 }}</td>
                            <td class="est-nombre">{{ $p['nombre'] }}</td>
                            <td>{{ $p['rfc'] }}</td>
                            @foreach($bloques as $b)
                                @php $v = $p['cursos'][$b['id']] ?? null; @endphp
                                <td class="est-c">
                                    @if(is_null($v))
                                        <span class="est-na" title="No inscrito">—</span>
                                    @else
                                        <div class="est-prog"><span>{{ $v }}%</span><div class="est-bar"><div style="width:{{ $v }}%"></div></div></div>
                                    @endif
                                </td>
                            @endforeach
                            <td class="est-c"><strong class="est-final">{{ $p['final'] }}%</strong></td>
                            <td class="est-c"><span class="est-estado {{ $claseEstado($p['estado']) }}">{{ $p['estado'] }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ 5 + $bloques->count() }}" class="est-empty">Sin participantes en estas fechas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- POR CURSO --}}
    @foreach($bloques as $b)
        <section class="est-panel" data-panel="c{{ $b['id'] }}" hidden>
            <div class="est-curso-head">
                <div class="est-curso-titulo">
                    <i class="{{ $iconoMod($b['modalidad']) }}"></i> {{ $b['titulo'] }}
                </div>
                <a href="{{ route('course.show', $b['id']) }}" class="est-btn est-btn-outline est-ir">Ir al curso <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <div class="est-table-wrap">
                <table class="est-table">
                    <thead>
                        <tr>
                            <th class="est-c">#</th>
                            <th>Nombre</th>
                            <th>RFC</th>
                            <th>{{ $areaTitulo }}</th>
                            <th class="est-c">Estado</th>
                            <th class="est-c">Calificación</th>
                            <th>Progreso</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($b['filas'] as $i => $f)
                            <tr data-q="{{ mb_strtolower($f['nombre'] . ' ' . $f['rfc']) }}">
                                <td class="est-c">{{ $i + 1 }}</td>
                                <td class="est-nombre">{{ $f['nombre'] }}</td>
                                <td>{{ $f['rfc'] }}</td>
                                <td>{{ $f['area'] }}</td>
                                <td class="est-c"><span class="est-estado {{ $claseEstado($f['estado']) }}">{{ $f['estado'] }}</span></td>
                                <td class="est-c">{{ is_null($f['calificacion']) ? '—' : $f['calificacion'] }}</td>
                                <td>
                                    <div class="est-prog">
                                        <span>{{ $f['detalle'] ? $f['detalle'] . ' · ' : '' }}{{ $f['progreso'] }}%</span>
                                        <div class="est-bar"><div style="width:{{ $f['progreso'] }}%"></div></div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="est-empty">Sin participantes en estas fechas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
    @endif
</div>

<style>
    .est-view { padding-bottom: 30px; }
    .est-head { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap; margin-bottom:18px; }
    .est-title { font-size:28px; font-weight:800; color:#1e293b; margin:0 0 8px; }
    .est-chips { display:flex; flex-wrap:wrap; gap:8px; }
    .est-chip { background:#eef2f8; color:#223f70; border-radius:99px; padding:4px 12px; font-size:.82rem; font-weight:600; display:inline-flex; align-items:center; gap:6px; }
    .est-error { padding:12px 15px; background:#fee2e2; color:#991b1b; border-radius:8px; margin-bottom:14px; }
    .est-filtros { display:flex; flex-wrap:wrap; gap:12px; align-items:flex-end; background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:12px 16px; margin-bottom:14px; }
    .est-filtro { display:flex; flex-direction:column; gap:5px; flex:0 1 190px; }
    .est-filtro label { font-size:.8rem; font-weight:600; color:#475569; margin:0; }
    .est-filtro input { min-height:40px; border:1px solid #cfd6e6; border-radius:8px; padding:0 10px; }
    .est-btn { display:inline-flex; align-items:center; gap:8px; min-height:40px; padding:0 16px; border-radius:8px; background:#2f4b7c; color:#fff !important; font-weight:700; text-decoration:none; border:1px solid #2f4b7c; cursor:pointer; white-space:nowrap; }
    .est-btn:hover { background:#0d2240; }
    .est-btn-outline { background:#fff; color:#2f4b7c !important; }
    .est-btn-outline:hover { background:#eef2f8; }
    .est-cards { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:14px; margin-bottom:18px; }
    .est-card { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:14px 18px; box-shadow:0 2px 6px rgba(0,0,0,.06); }
    .est-card-label { display:flex; align-items:center; gap:8px; font-size:.85rem; font-weight:700; }
    .est-card-value { display:block; font-size:1.8rem; color:#1e293b; margin-top:4px; }
    .est-bar { height:6px; background:#edf2f7; border-radius:99px; overflow:hidden; margin-top:4px; }
    .est-bar > div { height:100%; background:#2f4b7c; border-radius:99px; }
    .est-tabs { display:flex; flex-wrap:wrap; align-items:center; gap:6px; border-bottom:2px solid #e2e8f0; margin-bottom:12px; }
    .est-tab { border:0; background:none; padding:10px 14px; font-weight:600; color:#64748b; cursor:pointer; border-bottom:3px solid transparent; margin-bottom:-2px; display:inline-flex; align-items:center; gap:7px; max-width:260px; }
    .est-tab span { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .est-tab:hover { color:#223f70; }
    .est-tab.activo { color:#223f70; border-bottom-color:#223f70; }
    .est-buscar { margin-left:auto; display:flex; align-items:center; gap:8px; border:1px solid #cfd8e6; border-radius:8px; padding:0 10px; background:#fff; margin-bottom:6px; }
    .est-buscar i { color:#94a3b8; }
    .est-buscar input { border:0; outline:0; padding:8px 0; min-width:200px; background:transparent; }
    .est-curso-head { display:flex; flex-wrap:wrap; align-items:center; gap:10px 14px; margin-bottom:10px; }
    .est-curso-titulo { font-weight:700; color:#1e293b; font-size:1.05rem; display:flex; align-items:center; gap:8px; }
    .est-ir { margin-left:auto; min-height:34px; font-size:.88rem; }
    .est-table-wrap { overflow:auto; max-height:62vh; border:1px solid #e2e8f0; border-radius:10px; background:#fff; }
    .est-table { width:100%; border-collapse:collapse; font-size:.9rem; }
    .est-table thead th { position:sticky; top:0; z-index:1; background:#2f4b7c; color:#fff; text-align:left; padding:10px 12px; font-weight:600; white-space:nowrap; }
    .est-table td { padding:9px 12px; border-top:1px solid #eef2f7; vertical-align:middle; color:#334155; }
    .est-table tbody tr:hover { background:#f8fafc; }
    .est-nombre { font-weight:600; color:#1e293b; }
    /* Encabezado y datos con la misma alineación */
    .est-table th, .est-table td { text-align:left !important; }
    .est-table th.est-c, .est-table td.est-c { text-align:center !important; }
    .est-table td.est-c .est-prog { margin:0 auto; }
    .est-prog { min-width:110px; }
    .est-prog span { font-size:.82rem; color:#334155; white-space:nowrap; }
    .est-final { color:#0d2240; font-size:1rem; }
    .est-na { color:#cbd5e1; }
    .est-estado { display:inline-block; padding:2px 10px; border-radius:99px; font-size:.75rem; font-weight:700; white-space:nowrap; }
    .est-estado.is-ok { background:#dcfce7; color:#166534; }
    .est-estado.is-prog { background:#fef3c7; color:#92400e; }
    .est-estado.is-ini { background:#f1f5f9; color:#64748b; }
    .est-empty { padding:30px !important; text-align:center; color:#94a3b8; }
    .est-vacio { background:#fff; border:1px dashed #cbd5e1; border-radius:12px; padding:30px; text-align:center; color:#64748b; }
    @media (max-width: 900px) { .est-cards { grid-template-columns:repeat(2, minmax(0, 1fr)); } .est-buscar { margin-left:0; width:100%; } .est-buscar input { min-width:0; width:100%; } }
</style>

<script>
(function () {
    const tabs = document.querySelectorAll('.est-tab');
    const panels = document.querySelectorAll('.est-panel');
    const recuadros = @json($recuadros);
    function pintarRecuadros(tab) {
        const r = recuadros[tab] || recuadros.general;
        document.querySelectorAll('.est-card-value[data-k]').forEach((el) => {
            const k = el.dataset.k;
            el.textContent = k === 'porcentaje' ? `${r[k]}%` : r[k];
        });
        const barra = document.getElementById('estBarPct');
        if (barra) barra.style.width = `${r.porcentaje}%`;
    }
    tabs.forEach((t) => t.addEventListener('click', () => {
        tabs.forEach((x) => x.classList.toggle('activo', x === t));
        panels.forEach((p) => { p.hidden = p.dataset.panel !== t.dataset.tab; });
        pintarRecuadros(t.dataset.tab);
    }));

    const buscar = document.getElementById('estBuscar');
    if (buscar) {
        buscar.addEventListener('input', () => {
            const q = buscar.value.trim().toLowerCase();
            document.querySelectorAll('.est-table tbody tr[data-q]').forEach((tr) => {
                tr.style.display = !q || tr.dataset.q.includes(q) ? '' : 'none';
            });
        });
    }
})();
</script>
@endsection
