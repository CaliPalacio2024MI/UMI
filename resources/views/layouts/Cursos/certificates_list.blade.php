{{--
    Página "Mis Reconocimientos" (menú Cursos). Reunión 23 nov: en la plataforma se dice "reconocimiento".
    - Anfitrión / alumno: sus cursos con avance, estado, calificación y su reconocimiento al aprobar.
    - Master, Gerente de Capacitación, Docente (y Gerente de TH, solo consulta):
        * Reconocimientos emitidos: una fila por persona; al dar clic se despliegan sus cursos
          (calificación, fecha de inicio, fecha de fin y descarga).
        * Cursos: estadística por curso (participantes, avance, aprobados, no aprobados, % de aprobación);
          al dar clic se despliega el avance de cada participante.
--}}
@extends('layouts.app')

@section('title', 'Mis Reconocimientos')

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
    $fecha = fn ($f) => $f ? \Carbon\Carbon::parse($f)->format('d/m/Y') : '—';
    $etiquetaPersonas = $esUniversidad ? 'Alumnos' : 'Anfitriones';
@endphp

<div class="container-fluid cert-view">

    <div class="cert-head">
        @if(session('active_institution_logo'))
            <img src="{{ asset('storage/' . session('active_institution_logo')) }}" alt="" class="cert-logo">
        @endif
        <div>
            <h1 class="cert-title">Mis Reconocimientos</h1>
            <p class="cert-sub">{{ session('active_institution_name') }}</p>
        </div>
    </div>

    @if(session('error'))
        <div class="cert-alert is-error"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
    @endif

@if($gestiona)
    {{-- ============================ GERENTE / MASTER ============================ --}}
    <div class="cert-tabs" role="tablist">
        <button type="button" data-tab="emitidos" class="cert-tab {{ $tab === 'emitidos' ? 'activo' : '' }}">
            <i class="fa-solid fa-award"></i> Reconocimientos emitidos
        </button>
        <button type="button" data-tab="cursos" class="cert-tab {{ $tab === 'cursos' ? 'activo' : '' }}">
            <i class="fa-solid fa-chart-column"></i> Cursos
        </button>
    </div>

    {{-- ---------- Reconocimientos emitidos: una fila por persona ---------- --}}
    <section class="cert-panel" data-panel="emitidos" @if($tab !== 'emitidos') hidden @endif>
        <div class="cert-cards cert-cards-2">
            <div class="cert-card">
                <span class="cert-card-label" style="color:#0f766e;"><i class="fa-solid fa-award"></i> Reconocimientos emitidos</span>
                <strong class="cert-card-value">{{ $personas->sum(fn ($p) => $p['cursos']->count()) }}</strong>
            </div>
            <div class="cert-card">
                <span class="cert-card-label" style="color:#2f4b7c;"><i class="fa-solid fa-users"></i> {{ $etiquetaPersonas }}</span>
                <strong class="cert-card-value">{{ $personas->count() }}</strong>
            </div>
        </div>

        <div class="cert-filtros">
            <div class="cert-buscar">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="recBuscar" placeholder="Buscar nombre, RFC o curso" autocomplete="off">
            </div>
            <select id="recCurso" class="cert-select">
                <option value="">Todos los cursos</option>
                @foreach($personas->flatMap(fn ($p) => $p['cursos']->pluck('curso'))->unique('id')->sortBy('title') as $c)
                    <option value="{{ $c->id }}">{{ $c->title }}</option>
                @endforeach
            </select>
            <select id="recMod" class="cert-select">
                <option value="">Todas las modalidades</option>
                <option value="virtual">Virtual</option>
                <option value="presencial">Presencial</option>
                <option value="hibrida">Híbrido</option>
            </select>
        </div>

        <div class="cert-table-wrap">
            <table class="cert-table" id="tablaRec">
                <thead>
                    <tr>
                        <th class="cert-c" style="width:44px;"></th>
                        <th>Nombre</th>
                        <th>RFC</th>
                        <th>{{ $esUniversidad ? 'Carrera' : 'Departamento' }}</th>
                        @unless($esUniversidad)
                            <th>Puesto</th>
                        @endunless
                        <th class="cert-c">Reconocimientos</th>
                    </tr>
                </thead>
                @forelse($personas as $i => $p)
                    <tbody class="cert-grupo" data-q="{{ mb_strtolower($p['nombre'] . ' ' . $p['persona']->RFC . ' ' . $p['cursos']->pluck('curso.title')->join(' ')) }}">
                        <tr class="cert-fila" tabindex="0" role="button" aria-expanded="false">
                            <td class="cert-c"><i class="fa-solid fa-chevron-right cert-flecha"></i></td>
                            <td class="cert-nombre">{{ $p['nombre'] }}</td>
                            <td>{{ $p['persona']->RFC ?: '—' }}</td>
                            <td>{{ $p['perfil']['area'] }}</td>
                            @unless($esUniversidad)
                                <td>{{ $p['perfil']['puesto'] }}</td>
                            @endunless
                            <td class="cert-c"><span class="cert-cuenta">{{ $p['cursos']->count() }}</span></td>
                        </tr>
                        <tr class="cert-detalle" hidden>
                            <td colspan="{{ $esUniversidad ? 5 : 6 }}">
                                <table class="cert-sub-tabla">
                                    <thead>
                                        <tr>
                                            <th>Curso</th>
                                            <th class="cert-c">Calificación</th>
                                            <th class="cert-c">Fecha de inicio</th>
                                            <th class="cert-c">Fecha de fin</th>
                                            <th class="cert-c">Reconocimiento</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($p['cursos'] as $r)
                                            @php [$ico, $txt] = $modInfo($r['modalidad']); @endphp
                                            <tr data-curso="{{ $r['curso']->id }}" data-mod="{{ $r['modalidad'] }}">
                                                <td>
                                                    <div class="cert-curso">{{ $r['curso']->title }}</div>
                                                    <span class="cert-mod"><i class="{{ $ico }}"></i> {{ $txt }}</span>
                                                </td>
                                                <td class="cert-c">{{ is_null($r['calificacion']) ? '—' : $r['calificacion'] }}</td>
                                                <td class="cert-c">{{ $fecha($r['inicio'] ?? null) }}</td>
                                                <td class="cert-c">{{ $fecha($r['fecha'] ?? null) }}</td>
                                                <td class="cert-c">
                                                    <a href="{{ route('courses.certificate.user', [$r['curso'], $p['persona']]) }}" class="cert-btn">
                                                        <i class="fa-solid fa-download"></i> Descargar
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    </tbody>
                @empty
                    <tbody><tr><td colspan="6" class="cert-empty">Aún no hay reconocimientos emitidos en tus cursos.</td></tr></tbody>
                @endforelse
                @if($personas->isNotEmpty())
                    <tbody id="recSinRes" hidden><tr><td colspan="6" class="cert-empty">Sin resultados.</td></tr></tbody>
                @endif
            </table>
        </div>
    </section>

    {{-- ---------- Cursos: estadística por curso ---------- --}}
    <section class="cert-panel" data-panel="cursos" @if($tab !== 'cursos') hidden @endif>
        @php
            // Personas distintas (una misma persona puede estar en varios cursos)
            $personasUnicas = $cursosStats->flatMap(fn ($c) => $c['filas']->pluck('persona.id'))->unique()->count();
            // % de aprobación sobre todas las inscripciones
            $totPart = $cursosStats->sum('participantes');
            $totAprob = $cursosStats->sum('aprobados');
        @endphp
        <div class="cert-cards">
            <div class="cert-card">
                <span class="cert-card-label" style="color:#2f4b7c;"><i class="fa-solid fa-book"></i> Cursos activos</span>
                <strong class="cert-card-value">{{ $cursosStats->count() }}</strong>
            </div>
            <div class="cert-card">
                <span class="cert-card-label" style="color:#b7791f;"><i class="fa-solid fa-users"></i> {{ $etiquetaPersonas }}</span>
                <strong class="cert-card-value">{{ $personasUnicas }}</strong>
            </div>
            <div class="cert-card">
                <span class="cert-card-label" style="color:#0f766e;"><i class="fa-solid fa-percent"></i> Aprobación</span>
                <strong class="cert-card-value">{{ $totPart ? round($totAprob * 100 / $totPart) : 0 }}%</strong>
                <div class="cert-bar"><div style="width:{{ $totPart ? round($totAprob * 100 / $totPart) : 0 }}%"></div></div>
            </div>
        </div>

        <div class="cert-filtros">
            <div class="cert-buscar">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="curBuscar" placeholder="Buscar curso o participante" autocomplete="off">
            </div>
            <select id="curMod" class="cert-select">
                <option value="">Todas las modalidades</option>
                <option value="virtual">Virtual</option>
                <option value="presencial">Presencial</option>
                <option value="hibrida">Híbrido</option>
            </select>
        </div>

        <div class="cert-table-wrap">
            <table class="cert-table" id="tablaCur">
                <thead>
                    <tr>
                        <th class="cert-c" style="width:44px;"></th>
                        <th>Curso</th>
                        <th class="cert-c">Participantes</th>
                        <th>Avance</th>
                        <th class="cert-c">Aprobados</th>
                        <th class="cert-c">No aprobados</th>
                        <th class="cert-c">% de aprobación</th>
                    </tr>
                </thead>
                @forelse($cursosStats as $c)
                    @php [$ico, $txt] = $modInfo($c['modalidad']); @endphp
                    <tbody class="cert-grupo" data-mod="{{ $c['modalidad'] }}"
                           data-q="{{ mb_strtolower($c['curso']->title . ' ' . $c['filas']->map(fn ($f) => \App\Services\Certificados::nombre($f['persona']) . ' ' . $f['persona']->RFC)->join(' ')) }}">
                        <tr class="cert-fila" tabindex="0" role="button" aria-expanded="false">
                            <td class="cert-c"><i class="fa-solid fa-chevron-right cert-flecha"></i></td>
                            <td>
                                <div class="cert-curso">{{ $c['curso']->title }}</div>
                                <span class="cert-mod"><i class="{{ $ico }}"></i> {{ $txt }}</span>
                            </td>
                            <td class="cert-c">{{ $c['participantes'] }}</td>
                            <td>
                                <div class="cert-prog">
                                    <span>{{ $c['avance'] }}%</span>
                                    <div class="cert-bar"><div style="width:{{ $c['avance'] }}%"></div></div>
                                </div>
                            </td>
                            <td class="cert-c"><span class="cert-estado is-ok">{{ $c['aprobados'] }}</span></td>
                            <td class="cert-c"><span class="cert-estado is-ini">{{ $c['no_aprobados'] }}</span></td>
                            <td class="cert-c"><strong>{{ $c['porcentaje'] }}%</strong></td>
                        </tr>
                        <tr class="cert-detalle" hidden>
                            <td colspan="7">
                                <table class="cert-sub-tabla">
                                    <thead>
                                        <tr>
                                            <th>Nombre</th>
                                            <th>RFC</th>
                                            <th>Avance</th>
                                            <th class="cert-c">Estado</th>
                                            <th class="cert-c">Calificación</th>
                                            <th class="cert-c">Reconocimiento</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($c['filas'] as $f)
                                            <tr>
                                                <td class="cert-nombre">{{ \App\Services\Certificados::nombre($f['persona']) }}</td>
                                                <td>{{ $f['persona']->RFC ?: '—' }}</td>
                                                <td>
                                                    <div class="cert-prog">
                                                        <span>{{ $f['detalle'] ? $f['detalle'] . ' · ' : '' }}{{ $f['progreso'] }}%</span>
                                                        <div class="cert-bar"><div style="width:{{ $f['progreso'] }}%"></div></div>
                                                    </div>
                                                </td>
                                                <td class="cert-c"><span class="cert-estado {{ $claseEstado($f['estado']) }}">{{ $f['estado'] }}</span></td>
                                                <td class="cert-c">{{ is_null($f['calificacion']) ? '—' : $f['calificacion'] }}</td>
                                                <td class="cert-c">
                                                    @if($f['aprobado'])
                                                        <a href="{{ route('courses.certificate.user', [$c['curso'], $f['persona']]) }}" class="cert-btn">
                                                            <i class="fa-solid fa-download"></i> Descargar
                                                        </a>
                                                    @else
                                                        <span class="cert-pend">—</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    </tbody>
                @empty
                    <tbody><tr><td colspan="7" class="cert-empty">Aún no hay cursos con participantes.</td></tr></tbody>
                @endforelse
                @if($cursosStats->isNotEmpty())
                    <tbody id="curSinRes" hidden><tr><td colspan="7" class="cert-empty">Sin resultados.</td></tr></tbody>
                @endif
            </table>
        </div>
    </section>

@else
    {{-- ============================ ANFITRIÓN / ALUMNO ============================ --}}
    @php $aprobadosMios = $misCursos->where('aprobado', true)->count(); @endphp
    @php $reprobadosMios = $misCursos->where('reprobado', true)->count(); @endphp
    @if($misCursos->isNotEmpty())
        @if($reprobadosMios)
            <div class="cert-alert is-error">
                <i class="fa-solid fa-circle-xmark"></i>
                Reprobaste {{ $reprobadosMios === 1 ? 'un curso' : $reprobadosMios . ' cursos' }}. Si necesitas una prórroga, contacta a tu gerente de capacitación.
            </div>
        @endif
        @if($aprobadosMios)
            <div class="cert-alert is-ok">
                <i class="fa-solid fa-award"></i>
                Tienes {{ $aprobadosMios }} reconocimiento{{ $aprobadosMios === 1 ? '' : 's' }} listo{{ $aprobadosMios === 1 ? '' : 's' }} para descargar.
            </div>
        @endif

        <div class="cert-cards">
            <div class="cert-card">
                <span class="cert-card-label" style="color:#2f4b7c;"><i class="fa-solid fa-book"></i> Mis cursos</span>
                <strong class="cert-card-value">{{ $misCursos->count() }}</strong>
            </div>
            <div class="cert-card">
                <span class="cert-card-label" style="color:#b7791f;"><i class="fa-solid fa-hourglass-half"></i> En progreso</span>
                <strong class="cert-card-value">{{ $misCursos->where('estado', 'En progreso')->where('reprobado', '!==', true)->count() }}</strong>
            </div>
            <div class="cert-card">
                <span class="cert-card-label" style="color:#0f766e;"><i class="fa-solid fa-award"></i> Reconocimientos</span>
                <strong class="cert-card-value">{{ $aprobadosMios }}</strong>
            </div>
        </div>

        <div class="cert-table-wrap">
            <table class="cert-table cert-mob">
                <thead>
                    <tr>
                        <th>Curso</th>
                        <th>Avance</th>
                        <th class="cert-c">Estado</th>
                        <th class="cert-c">Calificación</th>
                        <th class="cert-c">Reconocimiento</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($misCursos as $r)
                        @php [$ico, $txt] = $modInfo($r['modalidad']); @endphp
                        <tr>
                            <td>
                                <a href="{{ route('course.show', ['course' => $r['curso'], 'desde' => 'reconocimientos']) }}" class="cert-curso cert-link">{{ $r['curso']->title }}</a>
                                <span class="cert-mod"><i class="{{ $ico }}"></i> {{ $txt }}</span>
                            </td>
                            <td>
                                <div class="cert-prog">
                                    <span>{{ $r['detalle'] ? $r['detalle'] . ' · ' : '' }}{{ $r['progreso'] }}%</span>
                                    <div class="cert-bar"><div style="width:{{ $r['progreso'] }}%"></div></div>
                                </div>
                            </td>
                            <td class="cert-c" data-label="Estado">
                                @if($r['reprobado'] ?? false)
                                    <span class="cert-estado is-mal">Reprobado</span>
                                @else
                                    <span class="cert-estado {{ $claseEstado($r['estado']) }}">{{ $r['estado'] }}</span>
                                @endif
                            </td>
                            <td class="cert-c" data-label="Calificación">{{ is_null($r['calificacion']) ? '—' : $r['calificacion'] }}</td>
                            <td class="cert-c" data-label="Reconocimiento">
                                @if($r['aprobado'])
                                    <a href="{{ route('courses.certificate', $r['curso']) }}" class="cert-btn">
                                        <i class="fa-solid fa-download"></i> Descargar
                                    </a>
                                @elseif($r['reprobado'] ?? false)
                                    <span class="cert-pend" style="color:#b91c1c;">Contacta a tu gerente de capacitación</span>
                                @else
                                    <span class="cert-pend">Al aprobar</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="cert-vacio">
            <i class="fa-solid fa-award"></i>
            <h3>Aún no tienes cursos en esta unidad.</h3>
            <p>Cuando apruebes un curso, aquí podrás descargar tu reconocimiento.</p>
            <a href="{{ route('Cursos.index') }}" class="cert-btn">Ir a Cursos</a>
        </div>
    @endif
@endif
</div>

<style>
    .cert-view { padding-bottom: 30px; }
    .cert-head { display:flex; align-items:center; gap:18px; margin-bottom:20px; }
    .cert-logo { height:56px; width:auto; }
    .cert-title { font-size:28px; font-weight:800; color:#1e293b; margin:0; }
    .cert-sub { margin:4px 0 0; color:#64748b; }
    .cert-alert { padding:12px 16px; border-radius:10px; margin-bottom:16px; font-weight:600; display:flex; align-items:center; gap:10px; }
    .cert-alert.is-ok { background:#dcfce7; color:#166534; border-left:5px solid #22c55e; }
    .cert-alert.is-error { background:#fee2e2; color:#991b1b; border-left:5px solid #ef4444; }
    .cert-tabs { display:flex; gap:6px; border-bottom:2px solid #e2e8f0; margin-bottom:16px; }
    .cert-tab { background:none; border:0; cursor:pointer; font-size:1rem; padding:10px 14px; font-weight:600; color:#64748b; border-bottom:3px solid transparent; margin-bottom:-2px; display:inline-flex; align-items:center; gap:8px; }
    .cert-tab:hover { color:#223f70; }
    .cert-tab.activo { color:#223f70; border-bottom-color:#223f70; }
    .cert-cards { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:14px; margin-bottom:16px; }
    .cert-cards-2 { grid-template-columns:repeat(2, minmax(0, 1fr)); }
    .cert-card { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:14px 18px; box-shadow:0 2px 6px rgba(0,0,0,.06); }
    .cert-card-label { display:flex; align-items:center; gap:8px; font-size:.85rem; font-weight:700; }
    .cert-card-value { display:block; font-size:1.8rem; color:#1e293b; margin-top:4px; }
    .cert-filtros { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:12px; }
    .cert-buscar { flex:1 1 260px; display:flex; align-items:center; gap:8px; border:1px solid #cfd8e6; border-radius:8px; padding:0 10px; background:#fff; }
    .cert-buscar i { color:#94a3b8; }
    .cert-buscar input { border:0; outline:0; padding:9px 0; width:100%; background:transparent; }
    .cert-select { border:1px solid #cfd8e6; border-radius:8px; padding:8px 10px; background:#fff; min-width:190px; }
    .cert-table-wrap { overflow:auto; border:1px solid #e2e8f0; border-radius:10px; background:#fff; }
    .cert-table { width:100%; border-collapse:collapse; font-size:.9rem; }
    .cert-table > thead th { background:#2f4b7c; color:#fff; padding:10px 12px; font-weight:600; white-space:nowrap; }
    .cert-table td { padding:10px 12px; border-top:1px solid #eef2f7; vertical-align:middle; color:#334155; }
    .cert-table th, .cert-table td { text-align:left !important; }
    .cert-table th.cert-c, .cert-table td.cert-c { text-align:center !important; }
    /* Filas que se despliegan */
    .cert-fila { cursor:pointer; }
    .cert-fila:hover { background:#f8fafc; }
    .cert-fila:focus-visible { outline:2px solid #223f70; outline-offset:-2px; }
    .cert-flecha { color:#64748b; transition:transform .15s; }
    .cert-grupo.abierto .cert-flecha { transform:rotate(90deg); color:#223f70; }
    .cert-grupo.abierto .cert-fila { background:#f1f5fb; }
    .cert-detalle > td { background:#f8fafc; padding:10px 16px 14px 54px !important; }
    .cert-sub-tabla { width:100%; border-collapse:collapse; background:#fff; border:1px solid #e2e8f0; border-radius:8px; overflow:hidden; }
    .cert-sub-tabla th { background:#eef2f8; color:#223f70; padding:8px 10px; font-size:.8rem; font-weight:700; white-space:nowrap; }
    .cert-sub-tabla td { padding:8px 10px; border-top:1px solid #eef2f7; }
    .cert-cuenta { display:inline-block; min-width:28px; padding:2px 8px; border-radius:99px; background:#dcfce7; color:#166534; font-weight:700; }
    .cert-nombre, .cert-curso { font-weight:600; color:#1e293b; }
    .cert-link { text-decoration:none; display:block; }
    .cert-link:hover { color:#223f70; text-decoration:underline; }
    .cert-mod { display:inline-flex; align-items:center; gap:5px; margin-top:3px; font-size:.75rem; font-weight:700; color:#fff; background:rgba(13,34,64,.85); padding:2px 8px; border-radius:99px; }
    .cert-prog { min-width:150px; }
    .cert-prog span { font-size:.82rem; color:#334155; white-space:nowrap; }
    .cert-bar { height:6px; background:#edf2f7; border-radius:99px; overflow:hidden; margin-top:4px; }
    .cert-bar > div { height:100%; background:#2f4b7c; border-radius:99px; }
    .cert-estado { display:inline-block; padding:2px 10px; border-radius:99px; font-size:.75rem; font-weight:700; white-space:nowrap; }
    .cert-estado.is-ok { background:#dcfce7; color:#166534; }
    .cert-estado.is-prog { background:#fef3c7; color:#92400e; }
    .cert-estado.is-ini { background:#f1f5f9; color:#64748b; }
    .cert-estado.is-mal { background:#fee2e2; color:#b91c1c; }
    .cert-btn { display:inline-flex; align-items:center; gap:7px; padding:6px 14px; border-radius:8px; background:#2f4b7c; color:#fff !important; font-weight:700; font-size:.85rem; text-decoration:none; white-space:nowrap; }
    .cert-btn:hover { background:#0d2240; }
    .cert-pend { color:#94a3b8; font-size:.82rem; }
    .cert-empty { padding:30px !important; text-align:center !important; color:#94a3b8; }
    .cert-vacio { background:#fff; border:1px dashed #cbd5e1; border-radius:12px; padding:36px; text-align:center; color:#64748b; }
    .cert-vacio > i { font-size:2.4rem; color:#2f4b7c; margin-bottom:10px; }
    .cert-vacio h3 { color:#1e293b; margin:6px 0; }
    /* Celular: recuadros compactos lado a lado y la tabla del anfitrión como tarjetas */
    @media (max-width: 800px) {
        .cert-cards { gap:8px; }
        .cert-card { padding:10px 12px; }
        .cert-card { min-width:0; }
        .cert-card-label { flex-direction:column; align-items:flex-start; gap:4px; font-size:.72rem; overflow-wrap:anywhere; }
        .cert-card-value { font-size:1.4rem; }
        .cert-title { font-size:22px; }
        .cert-tab { padding:10px 8px; font-size:.92rem; }
        .cert-select { min-width:0; flex:1 1 140px; }
        .cert-mob thead { display:none; }
        .cert-mob, .cert-mob tbody, .cert-mob tr, .cert-mob td { display:block; width:100%; box-sizing:border-box; }
        .cert-mob tbody tr { padding:12px 14px; border-top:1px solid #e2e8f0; }
        .cert-mob tbody tr:first-child { border-top:0; }
        .cert-mob td { border:0; padding:4px 0; }
        .cert-mob td[data-label] { display:flex; justify-content:space-between; align-items:center; gap:10px; }
        .cert-mob td[data-label]::before { content:attr(data-label); color:#64748b; font-size:.8rem; font-weight:600; }
        .cert-mob .cert-prog { min-width:0; }
    }
    /* Celular angosto: cada recuadro en una línea delgada (texto a la izquierda, número a la derecha) */
    @media (max-width: 480px) {
        .cert-cards, .cert-cards-2 { grid-template-columns:1fr; gap:6px; }
        .cert-card { display:flex; justify-content:space-between; align-items:center; padding:8px 14px; }
        .cert-card-label { flex-direction:row; align-items:center; font-size:.85rem; }
        .cert-card-value { margin-top:0; font-size:1.25rem; }
    }
</style>

<script>
(function () {
    // Pestañas: cambio inmediato, sin recargar
    const tabs = document.querySelectorAll('.cert-tab[data-tab]');
    tabs.forEach((t) => t.addEventListener('click', () => {
        tabs.forEach((x) => x.classList.toggle('activo', x === t));
        document.querySelectorAll('.cert-panel').forEach((p) => { p.hidden = p.dataset.panel !== t.dataset.tab; });
        try { history.replaceState(null, '', t.dataset.tab === 'cursos' ? '?tab=cursos' : location.pathname); } catch (e) {}
    }));

    // Clic en la fila: despliega u oculta el detalle de abajo
    function alternar(grupo) {
        const det = grupo.querySelector('.cert-detalle');
        const abrir = det.hidden;
        det.hidden = !abrir;
        grupo.classList.toggle('abierto', abrir);
        grupo.querySelector('.cert-fila').setAttribute('aria-expanded', abrir ? 'true' : 'false');
    }
    document.querySelectorAll('.cert-fila').forEach((fila) => {
        fila.addEventListener('click', () => alternar(fila.closest('.cert-grupo')));
        fila.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); alternar(fila.closest('.cert-grupo')); }
        });
    });

    // Filtros de "Reconocimientos emitidos": persona visible si alguno de sus cursos cumple
    const rB = document.getElementById('recBuscar');
    if (rB) {
        const rC = document.getElementById('recCurso');
        const rM = document.getElementById('recMod');
        const sin = document.getElementById('recSinRes');
        const filtrar = () => {
            const q = rB.value.trim().toLowerCase();
            let n = 0;
            document.querySelectorAll('#tablaRec .cert-grupo').forEach((g) => {
                let cursosOk = 0;
                g.querySelectorAll('.cert-sub-tabla tbody tr').forEach((tr) => {
                    const ok = (!rC.value || tr.dataset.curso === rC.value) && (!rM.value || tr.dataset.mod === rM.value);
                    tr.hidden = !ok;
                    if (ok) cursosOk++;
                });
                const ok = cursosOk > 0 && (!q || g.dataset.q.includes(q));
                g.hidden = !ok;
                if (ok) n++;
            });
            if (sin) sin.hidden = n > 0;
        };
        [rB, rC, rM].forEach((el) => el.addEventListener('input', filtrar));
    }

    // Filtros de "Cursos"
    const cB = document.getElementById('curBuscar');
    if (cB) {
        const cM = document.getElementById('curMod');
        const sin = document.getElementById('curSinRes');
        const filtrar = () => {
            const q = cB.value.trim().toLowerCase();
            let n = 0;
            document.querySelectorAll('#tablaCur .cert-grupo').forEach((g) => {
                const ok = (!q || g.dataset.q.includes(q)) && (!cM.value || g.dataset.mod === cM.value);
                g.hidden = !ok;
                if (ok) n++;
            });
            if (sin) sin.hidden = n > 0;
        };
        [cB, cM].forEach((el) => el.addEventListener('input', filtrar));
    }
})();
</script>
@endsection
