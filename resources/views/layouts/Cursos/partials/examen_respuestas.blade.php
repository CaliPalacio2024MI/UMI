{{-- Respuestas del examen final: botón "Ver mis respuestas" que muestra/oculta el detalle --}}
@php
    $preguntas = $examen->content['questions'] ?? [];
    $misRespuestas = is_array($resultado->answers ?? null) ? $resultado->answers : [];
@endphp
<details class="vr-detalles">
    <summary class="vr-boton"><span class="vr-ver">Ver mis respuestas</span><span class="vr-ocultar">Ocultar mis respuestas</span></summary>
    <div class="vr-contenido">
    @if(empty($misRespuestas))
        {{-- Exámenes hechos antes de guardar respuestas: solo hay calificación --}}
        <div class="vr-nota">Las respuestas de este examen no se guardaron; solo se conserva tu calificación.</div>
    @else
        <ol class="vr-preguntas">
            @foreach($preguntas as $i => $p)
                @php
                    $elegida = $misRespuestas[$i] ?? null;
                    $correcta = $p['correct_answer'] ?? null;
                    $bien = ! is_null($elegida) && (string) $elegida === (string) $correcta;
                @endphp
                <li class="vr-pregunta {{ $bien ? 'is-bien' : 'is-mal' }}">
                    <div class="vr-p-head">
                        <span>{{ $p['question'] ?? '' }}</span>
                        <span class="vr-marca">{!! $bien ? '<i class="fa-solid fa-check"></i> Correcta' : '<i class="fa-solid fa-xmark"></i> Incorrecta' !!}</span>
                    </div>
                    <ul class="vr-opciones">
                        @foreach($p['options'] ?? [] as $j => $opcion)
                            @php
                                $esElegida = ! is_null($elegida) && (string) $elegida === (string) $j;
                                $esCorrecta = (string) $correcta === (string) $j;
                            @endphp
                            <li class="{{ $esCorrecta ? 'es-correcta' : '' }} {{ $esElegida && ! $esCorrecta ? 'es-error' : '' }}">
                                {{ $opcion }}
                                @if($esElegida)<em>Tu respuesta</em>@endif
                                @if($esCorrecta && ! $esElegida)<em>Respuesta correcta</em>@endif
                            </li>
                        @endforeach
                    </ul>
                </li>
            @endforeach
        </ol>
    @endif
    </div>
</details>

@once
<style>
    .vr-detalles { margin-top: 14px; text-align: center; }
    .vr-boton { display: inline-block; list-style: none; cursor: pointer; padding: 9px 18px; border-radius: 8px; background: #155724; color: #fff; font-weight: 700; }
    .vr-boton::-webkit-details-marker { display: none; }
    .vr-detalles .vr-ocultar, .vr-detalles[open] .vr-ver { display: none; }
    .vr-detalles[open] .vr-ocultar { display: inline; }
    .vr-contenido { margin-top: 14px; text-align: left; }
    .vr-nota { padding:14px 16px; border-radius:10px; background:#f8fafc; border:1px dashed #cbd5e1; color:#64748b; }
    .vr-preguntas { list-style:decimal; padding-left:22px; margin:0; display:flex; flex-direction:column; gap:12px; }
    .vr-pregunta { background:#fff; border:1px solid #e2e8f0; border-left:4px solid #16a34a; border-radius:10px; padding:12px 16px; }
    .vr-pregunta.is-mal { border-left-color:#dc2626; }
    .vr-p-head { display:flex; justify-content:space-between; gap:12px; font-weight:600; color:#1e293b; margin-bottom:8px; }
    .vr-marca { font-size:.8rem; white-space:nowrap; color:#166534; }
    .is-mal .vr-marca { color:#b91c1c; }
    .vr-opciones { list-style:none; padding:0; margin:0; display:flex; flex-direction:column; gap:6px; }
    .vr-opciones li { padding:7px 12px; border-radius:8px; background:#f8fafc; color:#334155; display:flex; justify-content:space-between; gap:10px; }
    .vr-opciones li.es-correcta { background:#dcfce7; color:#166534; font-weight:600; }
    .vr-opciones li.es-error { background:#fee2e2; color:#991b1b; }
    .vr-opciones em { font-style:normal; font-size:.75rem; opacity:.85; white-space:nowrap; }
</style>
@endonce
