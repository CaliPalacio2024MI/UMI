{{--
    TORTUGUITAS (Toby y Mely): animación con voz — versión 3
    ------------------------------------------------------------------
    Cómo funciona:
    - Cada tortuga se arma con imágenes fijas del mismo dibujo (public/videos/tortugas/{toby|mely}/):
        pose0..N.png   cuerpo completo en distintas posturas de brazos (la cara es idéntica en todas)
        boca1, boca2   boca entreabierta y abierta (solo el pedacito que cambia; la boca cerrada es la pose)
        ojos_medio / ojos_cerrados   para parpadear
      Como la cara nunca cambia de lugar, las piezas encajan sin que se note el recorte.
    - Todo el movimiento es suave (resortes, no saltos): respira, se balancea un poco, al hablar
      asiente con la voz y cambia de postura cada pocos segundos con una transición corta.
    - La boca sigue la voz con 3 posiciones (cerrada, entreabierta, abierta), mínimo ~110 ms cada una
      y con fundido entre ellas:
        * con audio (mp3 de bienvenida o voz del servidor): según el volumen en tiempo real
        * con la voz del navegador: sílaba por sílaba de cada palabra
    - Parpadea cada 3.5 a 7.5 segundos.
    - Voz: si hay ELEVENLABS_API_KEY en el .env la pide al servidor; si no, usa la voz del navegador.
    Se incluye al final de show.blade.php y reemplaza showTurtle / showTurtleWithVoice /
    hideTurtle / speakWithElevenLabs, así el resto del código del curso no cambia.
--}}
<style>
    @keyframes tortuga-entra {
        from { transform: translateY(105%); opacity: 0; }
        60%  { opacity: 1; }
        to   { transform: translateY(0); opacity: 1; }
    }
    .turtle-container .turtle-wrapper.tortuga-canvas {
        width: 240px !important;
        height: 288px !important;
        overflow: visible !important;
    }
    .tortuga-canvas canvas {
        display: block;
        width: 100%;
        height: 100%;
        transform-origin: 50% 96%;
        will-change: transform;
    }
    .turtle-container.active .turtle-wrapper.tortuga-canvas {
        animation: tortuga-entra .65s cubic-bezier(.22,.8,.3,1) both;
    }
    .welcome-turtle-wrapper.tortuga-canvas > img,
    .welcome-turtle-wrapper.tortuga-canvas > video { display: none !important; }
    .welcome-turtle-wrapper.tortuga-canvas canvas { object-fit: contain; }
    @media (max-width: 768px) {
        .turtle-container .turtle-wrapper.tortuga-canvas { width: 170px !important; height: 204px !important; }
    }
</style>

<script>
(function () {
    'use strict';

    const BASE = @json(asset('videos/tortugas'));
    const CONFIG = {
        servidor: @json((bool) config('services.elevenlabs.key')),
        urlVoz: @json(route('cursos.voz')),
        csrf: document.querySelector('meta[name="csrf-token"]')?.content || @json(csrf_token()),
        ancho: 250, alto: 300,           // tamaño de las imágenes de pose
        tortugas: [
            {   // 0: Toby
                carpeta: BASE + '/toby',
                poses: 4,
                bocas: [[110, 94], [104, 93]],                 // posición de boca1, boca2
                ojos: { cerrados: [65, 12] },
                voz: { pitch: 0.8, rate: 1.0, pista: /(male|hombre|jorge|diego|pablo|ra[uú]l|carlos|enrique|juan|andr[eé]s|miguel)/i },
            },
            {   // 1: Mely
                carpeta: BASE + '/mely',
                poses: 3,
                bocas: [[107, 99], [105, 97]],
                ojos: { medio: [75, 22], cerrados: [74, 26] },
                voz: { pitch: 1.3, rate: 1.05, pista: /(female|mujer|paulina|m[oó]nica|sabina|helena|laura|elvira|dalia|luc[ií]a)/i },
            },
        ],
    };

    const MOV = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches ? 0.25 : 1;

    // ===================== CARGA DE PIEZAS =====================
    const cacheImg = {};
    function img(src) {
        if (!cacheImg[src]) { const i = new Image(); i.decoding = 'async'; i.src = src; cacheImg[src] = i; }
        return cacheImg[src];
    }
    function piezas(t) {
        const p = { poses: [], bocas: [null], ojos: {} };
        for (let k = 0; k < t.poses; k++) p.poses.push(img(`${t.carpeta}/pose${k}.png`));
        t.bocas.forEach((pos, k) => p.bocas.push({ img: img(`${t.carpeta}/boca${k + 1}.png`), pos }));
        Object.keys(t.ojos).forEach((n) => { p.ojos[n] = { img: img(`${t.carpeta}/ojos_${n}.png`), pos: t.ojos[n] }; });
        return p;
    }
    CONFIG.tortugas.forEach(piezas);   // precarga

    const listo = (i) => i && i.complete && i.naturalWidth > 0;
    const azar = (a, b) => a + Math.random() * (b - a);
    const suave = (x) => x * x * (3 - 2 * x);   // smoothstep

    // Resorte amortiguado: da movimiento suave, sin saltos
    function resorte(rigidez, amortigua) {
        return { x: 0, v: 0, meta: 0, paso(dt) {
            const a = rigidez * (this.meta - this.x) - amortigua * this.v;
            this.v += a * dt; this.x += this.v * dt;
        } };
    }

    // ===================== PERSONAJE EN CANVAS =====================
    function crearTortuga(contenedor, indice) {
        const t = CONFIG.tortugas[indice] || CONFIG.tortugas[0];
        const p = piezas(t);
        const ESC = 2;
        const W = CONFIG.ancho, H = CONFIG.alto;

        const canvas = document.createElement('canvas');
        canvas.width = W * ESC;
        canvas.height = H * ESC;
        const ctx = canvas.getContext('2d');
        ctx.imageSmoothingQuality = 'high';
        contenedor.appendChild(canvas);

        const e = {
            vivo: true, raf: null, antes: performance.now(), reloj: azar(0, 10),
            hablando: false, ultimaVoz: 0,
            // postura
            pose: 0, poseAnterior: 0, poseMezcla: 1, siguientePose: 0,
            // boca
            objetivo: 0, boca: 0, bocaAnterior: 0, bocaMezcla: 1, cambioBoca: 0,
            // ojos
            parpado: 0, parpadeoInicio: -1, siguienteParpadeo: performance.now() + azar(1500, 4000), doble: false,
            // movimiento
            inclina: resorte(26, 9), sube: resorte(90, 15), energia: 0, siguienteInclina: 0,
        };

        function dibujarPieza(pieza, alfa) {
            if (!pieza || alfa <= 0.01 || !listo(pieza.img)) return;
            ctx.globalAlpha = Math.min(1, alfa);
            ctx.drawImage(pieza.img, pieza.pos[0] * ESC, pieza.pos[1] * ESC, pieza.img.naturalWidth * ESC, pieza.img.naturalHeight * ESC);
        }

        function cuadro(ahora) {
            if (!e.vivo) return;
            const dt = Math.min(0.05, (ahora - e.antes) / 1000);
            e.antes = ahora;
            e.reloj += dt;

            // ---- boca: mínimo 110 ms por forma y fundido de 60 ms ----
            if (e.objetivo !== e.boca && ahora - e.cambioBoca >= 110) {
                e.bocaAnterior = e.boca; e.boca = e.objetivo; e.bocaMezcla = 0; e.cambioBoca = ahora;
            }
            e.bocaMezcla = Math.min(1, e.bocaMezcla + dt / 0.06);

            // ---- postura: al hablar cambia cada 2.5–5 s; en silencio regresa a la de reposo ----
            if (e.hablando && ahora > e.siguientePose && p.poses.length > 1) {
                let nueva;
                do { nueva = Math.floor(Math.random() * p.poses.length); } while (nueva === e.pose);
                cambiarPose(nueva);
                e.siguientePose = ahora + azar(2500, 5000);
            }
            if (!e.hablando && e.pose !== 0 && ahora - e.ultimaVoz > 700) cambiarPose(0);
            e.poseMezcla = Math.min(1, e.poseMezcla + dt / 0.12);

            // ---- parpadeo ----
            if (e.parpadeoInicio < 0 && ahora > e.siguienteParpadeo) e.parpadeoInicio = ahora;
            if (e.parpadeoInicio >= 0) {
                const ms = ahora - e.parpadeoInicio;   // cierra 70 ms, cerrado 50 ms, abre 90 ms
                e.parpado = ms < 70 ? ms / 70 : ms < 120 ? 1 : ms < 210 ? 1 - (ms - 120) / 90 : 0;
                if (ms >= 210) {
                    e.parpadeoInicio = -1;
                    if (!e.doble && Math.random() < 0.1) { e.doble = true; e.siguienteParpadeo = ahora + 140; }
                    else { e.doble = false; e.siguienteParpadeo = ahora + azar(3500, 7500); }
                }
            }

            // ---- movimiento del cuerpo ----
            const nivel = e.boca / 2;
            e.energia += (nivel - e.energia) * Math.min(1, dt / 0.12);
            if (ahora > e.siguienteInclina) {
                e.inclina.meta = (e.hablando ? azar(-1.2, 1.2) : azar(-0.5, 0.5)) * MOV;
                e.siguienteInclina = ahora + (e.hablando ? azar(900, 2200) : azar(2500, 4500));
            }
            e.sube.meta = -e.energia * 3.2 * MOV;
            e.inclina.paso(dt); e.sube.paso(dt);
            const respira = Math.sin(e.reloj * 2 * Math.PI / 3.8);
            const balanceo = Math.sin(e.reloj * 2 * Math.PI / 6.3) * 0.5 * MOV;
            canvas.style.transform =
                `translateY(${(e.sube.x - respira * 1.2 * MOV).toFixed(2)}px) ` +
                `rotate(${(e.inclina.x + balanceo).toFixed(3)}deg) ` +
                `scaleY(${(1 + respira * 0.007 * MOV).toFixed(4)})`;

            // ---- dibujo ----
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            const actual = p.poses[e.pose], anterior = p.poses[e.poseAnterior];
            if (listo(actual)) {
                // la postura nueva aparece completa y la anterior se desvanece encima (sin "fantasmas")
                ctx.globalAlpha = 1;
                ctx.drawImage(actual, 0, 0, canvas.width, canvas.height);
                const m = suave(e.poseMezcla);
                if (m < 1 && listo(anterior) && anterior !== actual) {
                    ctx.globalAlpha = 1 - m;
                    ctx.drawImage(anterior, 0, 0, canvas.width, canvas.height);
                }

                const b = suave(e.bocaMezcla);
                if (b < 1) dibujarPieza(p.bocas[e.bocaAnterior], 1 - b);
                dibujarPieza(p.bocas[e.boca], b);

                if (e.parpado > 0) {
                    if (p.ojos.medio) {
                        dibujarPieza(p.ojos.medio, Math.min(1, e.parpado * 2));
                        dibujarPieza(p.ojos.cerrados, (e.parpado - 0.5) * 2);
                    } else dibujarPieza(p.ojos.cerrados, suave(e.parpado));
                }
                ctx.globalAlpha = 1;
            }
            e.raf = requestAnimationFrame(cuadro);
        }

        function cambiarPose(n) {
            if (n === e.pose) return;
            e.poseAnterior = e.pose; e.pose = n; e.poseMezcla = 0;
            e.sube.v += 22 * MOV;          // pequeño "rebote" al cambiar de postura
        }

        e.raf = requestAnimationFrame(cuadro);

        return {
            canvas, indice,
            set boca(n) {
                e.objetivo = Math.max(0, Math.min(2, n | 0));
                if (e.objetivo > 0) e.ultimaVoz = performance.now();
            },
            empezarAHablar() {
                if (!e.hablando) e.siguientePose = performance.now() + azar(900, 1800);
                e.hablando = true;
                e.ultimaVoz = performance.now();
            },
            dejarDeHablar() {
                e.hablando = false;
                e.objetivo = 0;
            },
            reposo() {
                e.hablando = false;
                e.objetivo = 0;
                cambiarPose(0);
            },
            destruir() {
                e.vivo = false;
                cancelAnimationFrame(e.raf);
                canvas.remove();
            },
        };
    }

    // ===================== BOCA CON AUDIO (volumen real) =====================
    let audioCtx = null;
    const analizadores = new WeakMap();

    function hablarConAudio(tortuga, audio) {
        let analizador = analizadores.get(audio);
        try {
            if (!analizador) {
                audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
                const src = audioCtx.createMediaElementSource(audio);
                analizador = audioCtx.createAnalyser();
                analizador.fftSize = 1024;
                analizador.smoothingTimeConstant = 0.6;
                src.connect(analizador);
                analizador.connect(audioCtx.destination);
                analizadores.set(audio, analizador);
            }
        } catch (err) { analizador = null; }

        const datos = analizador ? new Uint8Array(analizador.fftSize) : null;
        let nivel = 0, forma = 0, pico = 0.25;
        const medir = () => {
            if (audio.paused || audio.ended) return;
            let crudo = 0.3 + Math.random() * 0.2;
            if (analizador) {
                analizador.getByteTimeDomainData(datos);
                let suma = 0;
                for (let i = 0; i < datos.length; i++) { const x = (datos[i] - 128) / 128; suma += x * x; }
                crudo = Math.sqrt(suma / datos.length);
                pico = Math.max(pico * 0.997, crudo, 0.05);   // se adapta al volumen de cada audio
                crudo /= pico;
            }
            // abre rápido, cierra un poco más lento (como una boca real)
            nivel += (crudo - nivel) * (crudo > nivel ? 0.5 : 0.25);
            // con histéresis para que no tiemble entre dos formas
            if (forma === 0 && nivel > 0.2) forma = 1;
            else if (forma === 1 && nivel > 0.6) forma = 2;
            else if (forma === 2 && nivel < 0.45) forma = 1;
            else if (forma === 1 && nivel < 0.12) forma = 0;
            tortuga.boca = forma;
            requestAnimationFrame(medir);
        };
        audio.addEventListener('play', () => { audioCtx?.resume(); tortuga.empezarAHablar(); requestAnimationFrame(medir); });
        audio.addEventListener('ended', () => tortuga.dejarDeHablar());
        audio.addEventListener('pause', () => tortuga.dejarDeHablar());
    }

    // ===================== BOCA CON VOZ DEL NAVEGADOR (sílabas) =====================
    let colaSilabas = [];
    function cancelarSilabas() { colaSilabas.forEach(clearTimeout); colaSilabas = []; }

    function silabasDe(palabra) {
        const limpia = (palabra || '').toLowerCase().replace(/[^a-záéíóúüñ]/g, '');
        const vocales = limpia.match(/[aeiouáéíóúü]+/g) || [];
        return vocales.length ? vocales : (limpia ? ['a'] : []);
    }

    // Programa la boca de una palabra; devuelve cuánto dura (ms)
    function silabear(tortuga, palabra, rate) {
        cancelarSilabas();
        const silabas = silabasDe(palabra);
        const dur = 185 / (rate || 1);
        silabas.forEach((v, s) => {
            const abre = /[aáeéoó]/.test(v) ? 2 : 1;          // a, e, o abren más que i, u
            colaSilabas.push(setTimeout(() => { tortuga.boca = abre; }, s * dur));
            colaSilabas.push(setTimeout(() => { tortuga.boca = abre === 2 ? 1 : 0; }, s * dur + dur * 0.6));
        });
        const total = silabas.length * dur;
        colaSilabas.push(setTimeout(() => { tortuga.boca = 0; }, total));
        return total;
    }

    // ===================== TORTUGUITA DEL CURSO =====================
    let mascotaTortuga = null;

    function mascota(indice) {
        let cont = document.getElementById('turtle-mascot');
        if (!cont) {
            cont = document.createElement('div');
            cont.id = 'turtle-mascot';
            cont.className = 'turtle-container';
            cont.innerHTML = '<div class="turtle-wrapper tortuga-canvas"></div>';
            document.body.appendChild(cont);
        }
        const wrapper = cont.querySelector('.turtle-wrapper');
        if (!wrapper.classList.contains('tortuga-canvas')) {   // si quedó la versión anterior con <video>
            wrapper.innerHTML = '';
            wrapper.classList.add('tortuga-canvas');
        }
        if (!mascotaTortuga || mascotaTortuga.indice !== indice) {
            if (mascotaTortuga) mascotaTortuga.destruir();
            mascotaTortuga = crearTortuga(wrapper, indice);
        }
        return cont;
    }

    function mostrar(indice) {
        const cont = mascota(indice);
        if (cont.classList.contains('active')) return;   // ya está en pantalla: no repite la entrada
        cont.classList.add('active');
    }

    window.showTurtle = function () { mostrar(window.currentTurtleIndex || 0); };

    // Durante los videos del curso: aparece en reposo (parpadea y respira, sin hablar)
    window.showTurtleWithVoice = function (voiceIndex) {
        mostrar(Number(voiceIndex) || 0);
        mascotaTortuga?.reposo();
    };

    window.hideTurtle = function () {
        mascotaTortuga?.reposo();
        document.getElementById('turtle-mascot')?.classList.remove('active', 'is-talking');
    };

    // ===================== VOZ =====================
    let servidorFallo = false;
    let turnoVoz = 0;
    if (window.speechSynthesis) {
        const cancelarOriginal = speechSynthesis.cancel.bind(speechSynthesis);
        speechSynthesis.cancel = function () {
            turnoVoz++;
            cancelarSilabas();
            if (mascotaTortuga) { mascotaTortuga.boca = 0; mascotaTortuga.dejarDeHablar(); }
            cancelarOriginal();
        };
    }

    function vozNavegador(indice) {
        const todas = window.speechSynthesis ? speechSynthesis.getVoices() : [];
        const es = todas.filter((v) => /^es/i.test(v.lang));
        const pista = (CONFIG.tortugas[indice] || CONFIG.tortugas[0]).voz.pista;
        return es.find((v) => pista.test(v.name) && /MX|US|419/i.test(v.lang))
            || es.find((v) => pista.test(v.name))
            || es.find((v) => /MX/i.test(v.lang))
            || es[0] || null;
    }

    function enFrases(texto) {
        const frases = texto.replace(/\s+/g, ' ').match(/[^.!?¡¿;:]+[.!?;:]*/g) || [texto];
        const salida = [];
        frases.forEach((f) => {
            f = f.trim();
            while (f.length > 220) {
                const corte = f.lastIndexOf(' ', 220) > 80 ? f.lastIndexOf(' ', 220) : 220;
                salida.push(f.slice(0, corte));
                f = f.slice(corte).trim();
            }
            if (f) salida.push(f);
        });
        return salida;
    }

    function hablarNavegador(texto, onStart, onEnd) {
        if (!window.speechSynthesis) { if (onEnd) onEnd(); return; }
        speechSynthesis.cancel();
        const miTurno = turnoVoz;
        const indice = window.currentTurtleIndex || 0;
        const voz = (CONFIG.tortugas[indice] || CONFIG.tortugas[0]).voz;
        const elegida = vozNavegador(indice);
        const frases = enFrases(texto);
        let i = 0, empezo = false, conPalabras = false, respaldo = null;

        const siguiente = () => {
            if (miTurno !== turnoVoz) return;                                            // la detuvieron
            if (i >= frases.length) {                                                    // terminó
                mascotaTortuga?.dejarDeHablar();
                if (onEnd) onEnd();
                return;
            }
            const frase = frases[i++];
            const palabras = frase.split(/\s+/).filter(Boolean);
            const u = new SpeechSynthesisUtterance(frase);
            u.lang = elegida?.lang || 'es-MX';
            if (elegida) u.voice = elegida;
            u.pitch = voz.pitch;
            u.rate = voz.rate;
            u.onstart = () => {
                if (!empezo) { empezo = true; if (onStart) onStart(); }
                mascotaTortuga?.empezarAHablar();
                // Respaldo por si la voz no avisa palabra por palabra: recorre las palabras a ritmo de habla
                let w = 0;
                const paso = () => {
                    if (conPalabras || miTurno !== turnoVoz || w >= palabras.length || !mascotaTortuga) return;
                    const ms = silabear(mascotaTortuga, palabras[w++], voz.rate);
                    respaldo = setTimeout(paso, ms + 70 / voz.rate);
                };
                clearTimeout(respaldo);
                respaldo = setTimeout(paso, 120);
            };
            u.onboundary = (ev) => {
                if (ev.name && ev.name !== 'word') return;
                conPalabras = true;
                clearTimeout(respaldo);
                const palabra = frase.substr(ev.charIndex, ev.charLength || 12).split(/\s/)[0];
                if (mascotaTortuga && miTurno === turnoVoz) silabear(mascotaTortuga, palabra, voz.rate);
            };
            const fin = () => { clearTimeout(respaldo); cancelarSilabas(); if (mascotaTortuga) mascotaTortuga.boca = 0; siguiente(); };
            u.onend = fin;
            u.onerror = fin;
            speechSynthesis.speak(u);
        };

        if (!speechSynthesis.getVoices().length) {
            let arranco = false;
            const arrancar = () => { if (!arranco) { arranco = true; siguiente(); } };
            speechSynthesis.onvoiceschanged = () => { speechSynthesis.onvoiceschanged = null; arrancar(); };
            setTimeout(arrancar, 800);
            return;
        }
        siguiente();
    }

    async function hablarServidor(texto, onStart, onEnd) {
        const res = await fetch(CONFIG.urlVoz, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'audio/mpeg', 'X-CSRF-TOKEN': CONFIG.csrf },
            credentials: 'same-origin',
            body: JSON.stringify({ text: texto.substring(0, 5000), voice: window.currentTurtleIndex || 0 }),
        });
        if (!res.ok || res.status === 204) throw new Error('Voz del servidor no disponible (' + res.status + ')');
        const url = URL.createObjectURL(await res.blob());
        const audio = new Audio(url);
        window.currentAudio = audio;
        if (mascotaTortuga) hablarConAudio(mascotaTortuga, audio);
        audio.addEventListener('play', () => { if (onStart) onStart(); }, { once: true });
        audio.addEventListener('ended', () => { URL.revokeObjectURL(url); window.currentAudio = null; if (onEnd) onEnd(); }, { once: true });
        audio.addEventListener('error', () => {
            URL.revokeObjectURL(url);
            window.currentAudio = null;
            servidorFallo = true;
            hablarNavegador(texto, onStart, onEnd);
        }, { once: true });
        await audio.play();
    }

    // Mismo nombre que la función anterior: el resto del curso la sigue usando igual
    window.speakWithElevenLabs = async function (text, onStart, onEnd) {
        const texto = String(text || '').trim();
        if (!texto) { if (onEnd) onEnd(); return; }
        mascota(window.currentTurtleIndex || 0);
        if (CONFIG.servidor && !servidorFallo) {
            try { await hablarServidor(texto, onStart, onEnd); return; }
            catch (err) {
                console.warn('🐢 Voz del servidor no disponible, se usa la voz del navegador:', err.message);
                servidorFallo = true;
            }
        }
        hablarNavegador(texto, onStart, onEnd);
    };

    // ===================== BIENVENIDA (mp3 de Toby y Mely) =====================
    const bienvenida = {};
    function tortugaBienvenida(nombre) {
        if (bienvenida[nombre]) return bienvenida[nombre];
        const wrapper = document.getElementById(`welcome-${nombre}-video`)?.closest('.welcome-turtle-wrapper');
        if (!wrapper) return null;
        wrapper.classList.add('tortuga-canvas');
        bienvenida[nombre] = crearTortuga(wrapper, nombre === 'mely' ? 1 : 0);
        return bienvenida[nombre];
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (document.getElementById('welcome-toby-video')) { tortugaBienvenida('toby'); tortugaBienvenida('mely'); }
    });

    window.umiTortugas = {
        // Se llama desde playWelcomeStep: la tortuguita que habla mueve la boca con su audio
        sincronizarBienvenida(audio, video) {
            if (!audio || !video) return;
            const nombre = /mely/.test(video.id) ? 'mely' : 'toby';
            ['toby', 'mely'].forEach((n) => { const t = tortugaBienvenida(n); if (n !== nombre) t?.reposo(); });
            const t = tortugaBienvenida(nombre);
            if (t) hablarConAudio(t, audio);
        },
    };
})();
</script>
