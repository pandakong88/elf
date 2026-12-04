<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#0b1220">
    <title>Sedang Maintenance - Elvith</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0b1220;
            --card: rgba(15, 23, 42, .62);
            --line: rgba(148, 163, 184, .16);
            --text: #e2e8f0;
            --muted: #94a3b8;
            --emerald: #10b981;
            --lime: #d9f99d;
            --rose: #f43f5e;
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; }
        body {
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: clamp(12px, 3vw, 32px);
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
            color: var(--text);
            background:
                radial-gradient(1200px 600px at 15% -10%, rgba(16, 185, 129, .18), transparent 60%),
                radial-gradient(900px 500px at 110% 110%, rgba(99, 102, 241, .18), transparent 60%),
                var(--bg);
            overflow-x: hidden;
        }
        .card {
            width: min(1040px, 100%);
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 28px;
            overflow: hidden;
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            box-shadow: 0 30px 80px -20px rgba(0, 0, 0, .6);
            animation: rise .7s cubic-bezier(.2, .8, .2, 1) both;
        }
        @keyframes rise { from { opacity: 0; transform: translateY(18px) scale(.98); } }

        /* ---------- Scene ---------- */
        .scene {
            position: relative;
            background: linear-gradient(180deg, #0a1022 0%, #0f1b33 55%, #0d2a24 100%);
            border-bottom: 1px solid var(--line);
        }
        .scene svg { display: block; width: 100%; height: auto; }
        .hint {
            position: absolute;
            right: 14px;
            top: 12px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .04em;
            color: rgba(226, 232, 240, .55);
            background: rgba(15, 23, 42, .55);
            border: 1px solid var(--line);
            padding: 6px 10px;
            border-radius: 999px;
            pointer-events: none;
        }

        .bob { animation: bob 1.1s ease-in-out infinite; }
        .bob-bug { animation: bob 0.9s ease-in-out infinite reverse; }
        @keyframes bob { 50% { transform: translateY(-4px); } }

        .arm.swing { animation: swing .46s cubic-bezier(.3, .7, .3, 1); }
        @keyframes swing {
            0% { transform: rotate(0deg); }
            45% { transform: rotate(-58deg); }
            70% { transform: rotate(42deg); }
            100% { transform: rotate(0deg); }
        }

        .twinkle { animation: twinkle 3s ease-in-out infinite; }
        @keyframes twinkle { 50% { opacity: .2; } }
        .blink { animation: blink 1.4s steps(2, start) infinite; }
        @keyframes blink { to { visibility: hidden; } }
        .antenna-tip { animation: glow 1.2s ease-in-out infinite alternate; }
        @keyframes glow { to { opacity: .45; } }
        .code-line { transform-box: fill-box; transform-origin: left center; animation: typing 2.4s ease-in-out infinite; }
        .code-line:nth-of-type(2) { animation-delay: .4s; }
        .code-line:nth-of-type(3) { animation-delay: .8s; }
        .code-line:nth-of-type(4) { animation-delay: 1.2s; }
        @keyframes typing { 0% { transform: scaleX(0); } 50%, 100% { transform: scaleX(1); } }

        .pop {
            font: 800 17px 'Plus Jakarta Sans', system-ui, sans-serif;
            paint-order: stroke;
            stroke: rgba(2, 6, 23, .85);
            stroke-width: 5px;
            stroke-linejoin: round;
            animation: pop 1.1s ease-out forwards;
        }
        @keyframes pop {
            0% { opacity: 0; transform: translateY(8px) scale(.6); }
            20% { opacity: 1; transform: translateY(0) scale(1.08); }
            100% { opacity: 0; transform: translateY(-34px) scale(1); }
        }
        .pop { transform-box: fill-box; transform-origin: center; }

        /* ---------- Content ---------- */
        .content {
            display: grid;
            grid-template-columns: 1.35fr 1fr;
            gap: clamp(18px, 3vw, 36px);
            padding: clamp(20px, 3.4vw, 36px);
            align-items: center;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 700;
            color: #fbbf24;
            background: rgba(251, 191, 36, .1);
            border: 1px solid rgba(251, 191, 36, .28);
            padding: 6px 12px;
            border-radius: 999px;
        }
        .badge .dot {
            width: 8px; height: 8px; border-radius: 50%;
            background: #fbbf24;
            box-shadow: 0 0 0 0 rgba(251, 191, 36, .7);
            animation: ping 1.6s infinite;
        }
        @keyframes ping { 70% { box-shadow: 0 0 0 9px rgba(251, 191, 36, 0); } 100% { box-shadow: 0 0 0 0 rgba(251, 191, 36, 0); } }
        h1 {
            margin: 14px 0 10px;
            font-size: clamp(24px, 3.6vw, 38px);
            line-height: 1.15;
            font-weight: 800;
            letter-spacing: -.02em;
            color: #f8fafc;
        }
        .hl {
            background: linear-gradient(90deg, #a3e635, #10b981);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .lead { margin: 0; color: var(--muted); font-size: clamp(14px, 1.6vw, 15.5px); line-height: 1.7; }
        .lead b { color: var(--text); }

        .status {
            background: rgba(2, 6, 23, .45);
            border: 1px solid var(--line);
            border-radius: 22px;
            padding: 18px;
            display: grid;
            gap: 16px;
        }
        .score {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            align-items: center;
            text-align: center;
            font-family: 'JetBrains Mono', ui-monospace, monospace;
        }
        .score .who { font-size: 11px; font-weight: 700; letter-spacing: .12em; color: var(--muted); }
        .score .pts { font-size: 26px; font-weight: 700; color: #f8fafc; }
        .score .dev .pts { color: #34d399; }
        .score .bug .pts { color: #fb7185; }
        .score .mid {
            font-size: 11px; color: var(--muted); padding: 6px 12px;
            border: 1px dashed var(--line); border-radius: 12px;
        }
        .score .mid b { display: block; font-size: 18px; color: var(--lime); }

        .progress-label { display: flex; justify-content: space-between; font-size: 12px; color: var(--muted); margin-bottom: 8px; }
        .progress-label span:last-child { font-family: 'JetBrains Mono', monospace; color: #34d399; }
        .bar { height: 8px; background: rgba(148, 163, 184, .15); border-radius: 999px; overflow: hidden; position: relative; }
        .bar::after {
            content: ""; position: absolute; inset: 0; width: 40%;
            border-radius: inherit;
            background: linear-gradient(90deg, transparent, #10b981, #a3e635, transparent);
            animation: slide 1.6s ease-in-out infinite;
        }
        @keyframes slide { from { transform: translateX(-100%); } to { transform: translateX(260%); } }

        .retry { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .retry small { color: var(--muted); font-size: 12.5px; }
        .retry small b { color: var(--text); font-family: 'JetBrains Mono', monospace; }
        .btn {
            appearance: none; border: 0; cursor: pointer;
            font: 700 13px 'Plus Jakarta Sans', system-ui, sans-serif;
            color: #052e2b;
            background: linear-gradient(135deg, #34d399, #a3e635);
            padding: 11px 18px;
            border-radius: 14px;
            box-shadow: 0 10px 24px -10px rgba(52, 211, 153, .8);
            transition: transform .15s ease, filter .15s ease;
        }
        .btn:hover { filter: brightness(1.08); transform: translateY(-1px); }
        .btn:active { transform: translateY(1px); }
        .btn:focus-visible { outline: 3px solid rgba(163, 230, 53, .55); outline-offset: 2px; }

        footer {
            display: flex; align-items: center; justify-content: center; gap: 10px;
            padding: 14px 20px 18px;
            border-top: 1px solid var(--line);
            color: var(--muted);
            font-size: 12px;
        }
        footer img { width: 22px; height: 22px; object-fit: contain; }

        @media (max-width: 760px) {
            .content { grid-template-columns: 1fr; }
            .hint { display: none; }
            .card { border-radius: 22px; }
        }
        @media (max-width: 380px) {
            .retry { flex-direction: column; align-items: stretch; text-align: center; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; }
        }
    </style>
</head>
<body>
<main class="card" role="main">
    <section class="scene" aria-hidden="true">
        <span class="hint">Tap layar = semangatin dev 💪</span>
        <svg id="court" viewBox="0 0 800 400" preserveAspectRatio="xMidYMid meet">
            <defs>
                <linearGradient id="courtGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#15803d"/>
                    <stop offset="1" stop-color="#14532d"/>
                </linearGradient>
                <linearGradient id="hoodie" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#818cf8"/>
                    <stop offset="1" stop-color="#4f46e5"/>
                </linearGradient>
                <linearGradient id="bugBody" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#fb7185"/>
                    <stop offset="1" stop-color="#be123c"/>
                </linearGradient>
                <linearGradient id="beam" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#fef9c3" stop-opacity=".28"/>
                    <stop offset="1" stop-color="#fef9c3" stop-opacity="0"/>
                </linearGradient>
                <radialGradient id="lampGlow">
                    <stop offset="0" stop-color="#fef9c3" stop-opacity=".9"/>
                    <stop offset="1" stop-color="#fef9c3" stop-opacity="0"/>
                </radialGradient>
                <pattern id="mesh" width="14" height="14" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
                    <path d="M0 0 V14 M0 0 H14" stroke="rgba(255,255,255,.07)" stroke-width="1.2"/>
                </pattern>
                <pattern id="netMesh" width="6" height="6" patternUnits="userSpaceOnUse">
                    <path d="M0 0 V6 M0 0 H6" stroke="rgba(241,245,249,.55)" stroke-width="1"/>
                </pattern>
                <pattern id="strings" width="5" height="5" patternUnits="userSpaceOnUse">
                    <rect width="5" height="5" fill="rgba(255,255,255,.06)"/>
                    <path d="M0 0 V5 M0 0 H5" stroke="rgba(255,255,255,.7)" stroke-width=".8"/>
                </pattern>
            </defs>

            <!-- stars -->
            <g fill="#e2e8f0">
                <circle class="twinkle" cx="120" cy="40" r="1.4"/>
                <circle class="twinkle" cx="260" cy="70" r="1" style="animation-delay:.6s"/>
                <circle class="twinkle" cx="340" cy="30" r="1.6" style="animation-delay:1.2s"/>
                <circle class="twinkle" cx="470" cy="60" r="1.1" style="animation-delay:.3s"/>
                <circle class="twinkle" cx="560" cy="24" r="1.5" style="animation-delay:1.8s"/>
                <circle class="twinkle" cx="690" cy="52" r="1.2" style="animation-delay:.9s"/>
                <circle class="twinkle" cx="420" cy="100" r="1" style="animation-delay:2.1s"/>
            </g>
            <!-- moon -->
            <circle cx="400" cy="58" r="20" fill="#fef3c7" opacity=".9"/>
            <circle cx="410" cy="52" r="18" fill="#0d1730"/>

            <!-- fence -->
            <rect x="0" y="170" width="800" height="162" fill="url(#mesh)"/>
            <line x1="0" y1="170" x2="800" y2="170" stroke="rgba(255,255,255,.12)" stroke-width="3"/>

            <!-- floodlights -->
            <polygon points="34,70 0,332 210,332" fill="url(#beam)"/>
            <polygon points="766,70 590,332 800,332" fill="url(#beam)"/>
            <rect x="30" y="70" width="6" height="262" fill="#334155"/>
            <rect x="764" y="70" width="6" height="262" fill="#334155"/>
            <rect x="20" y="62" width="28" height="12" rx="3" fill="#475569"/>
            <rect x="752" y="62" width="28" height="12" rx="3" fill="#475569"/>
            <circle cx="34" cy="72" r="30" fill="url(#lampGlow)"/>
            <circle cx="766" cy="72" r="30" fill="url(#lampGlow)"/>

            <!-- court -->
            <rect x="0" y="330" width="800" height="70" fill="url(#courtGrad)"/>
            <line x1="0" y1="333" x2="800" y2="333" stroke="#f8fafc" stroke-opacity=".75" stroke-width="3"/>
            <line x1="0" y1="372" x2="800" y2="372" stroke="#f8fafc" stroke-opacity=".35" stroke-width="2"/>
            <line x1="400" y1="333" x2="400" y2="400" stroke="#f8fafc" stroke-opacity=".35" stroke-width="2"/>

            <!-- bench + laptop -->
            <g>
                <rect x="50" y="300" width="70" height="6" rx="2" fill="#78350f"/>
                <rect x="56" y="306" width="5" height="26" fill="#451a03"/>
                <rect x="109" y="306" width="5" height="26" fill="#451a03"/>
                <rect x="62" y="296" width="46" height="4" rx="1.5" fill="#94a3b8"/>
                <rect x="66" y="270" width="38" height="27" rx="3" fill="#020617" stroke="#475569" stroke-width="2"/>
                <g>
                    <rect class="code-line" x="70" y="275" width="22" height="2.4" rx="1" fill="#34d399"/>
                    <rect class="code-line" x="70" y="280" width="28" height="2.4" rx="1" fill="#818cf8"/>
                    <rect class="code-line" x="70" y="285" width="16" height="2.4" rx="1" fill="#fbbf24"/>
                    <rect class="code-line" x="70" y="290" width="25" height="2.4" rx="1" fill="#34d399"/>
                </g>
            </g>

            <!-- net -->
            <rect x="384" y="256" width="32" height="76" fill="url(#netMesh)"/>
            <rect x="380" y="251" width="40" height="6" rx="2" fill="#f8fafc"/>
            <rect x="378" y="250" width="5" height="84" rx="2" fill="#cbd5e1"/>
            <rect x="417" y="250" width="5" height="84" rx="2" fill="#cbd5e1"/>

            <!-- ===== Developer ===== -->
            <ellipse cx="150" cy="334" rx="42" ry="6" fill="#000" opacity=".35"/>
            <g class="bob">
                <path d="M140 272 L134 324" stroke="#1e293b" stroke-width="14" stroke-linecap="round"/>
                <path d="M162 272 L172 324" stroke="#1e293b" stroke-width="14" stroke-linecap="round"/>
                <ellipse cx="130" cy="327" rx="13" ry="6" fill="#f8fafc"/>
                <ellipse cx="178" cy="327" rx="13" ry="6" fill="#f8fafc"/>
                <path d="M132 218 Q112 244 120 262" stroke="#4f46e5" stroke-width="12" stroke-linecap="round" fill="none"/>
                <circle cx="120" cy="264" r="6" fill="#f2c18d"/>
                <rect x="124" y="198" width="54" height="84" rx="22" fill="url(#hoodie)"/>
                <path d="M136 252 h30 v12 a6 6 0 0 1 -6 6 h-18 a6 6 0 0 1 -6 -6z" fill="rgba(0,0,0,.15)"/>
                <text x="151" y="238" text-anchor="middle" font-family="JetBrains Mono, monospace" font-size="13" font-weight="700" fill="#fff">&lt;/&gt;</text>
                <path d="M133 205 Q151 192 169 205" stroke="#4338ca" stroke-width="8" fill="none" stroke-linecap="round"/>
                <circle cx="152" cy="176" r="23" fill="#f2c18d"/>
                <path d="M129 172 Q128 148 152 147 Q177 147 176 168 Q165 158 150 160 Q138 162 129 172z" fill="#1f2937"/>
                <g stroke="#0f172a" stroke-width="2" fill="rgba(186,230,253,.35)">
                    <rect x="150" y="169" width="11" height="9" rx="3"/>
                    <rect x="164" y="169" width="11" height="9" rx="3"/>
                    <line x1="161" y1="173" x2="164" y2="173"/>
                </g>
                <path d="M160 186 Q166 191 172 186" stroke="#7c2d12" stroke-width="2" fill="none" stroke-linecap="round"/>
                <path d="M130 172 Q129 139 152 139 Q177 139 176 164" stroke="#0f172a" stroke-width="4" fill="none"/>
                <rect x="124" y="165" width="10" height="17" rx="4" fill="#10b981"/>
                <!-- racket arm -->
                <g transform="translate(172 214)">
                    <g id="devArm" class="arm">
                        <path d="M0 0 Q18 18 30 22" stroke="#6366f1" stroke-width="12" stroke-linecap="round" fill="none"/>
                        <line x1="30" y1="22" x2="51" y2="1" stroke="#0f172a" stroke-width="5" stroke-linecap="round"/>
                        <ellipse cx="63" cy="-11" rx="14" ry="20" transform="rotate(45 63 -11)" fill="url(#strings)" stroke="#10b981" stroke-width="4"/>
                        <circle cx="30" cy="22" r="6.5" fill="#f2c18d"/>
                    </g>
                </g>
            </g>

            <!-- ===== Bug (mirrored) ===== -->
            <g transform="translate(800 0) scale(-1 1)">
                <ellipse cx="150" cy="334" rx="46" ry="6" fill="#000" opacity=".35"/>
                <g class="bob-bug">
                    <g stroke="#111827" stroke-width="6" stroke-linecap="round" fill="none">
                        <path d="M128 296 Q112 312 108 328"/>
                        <path d="M150 306 L148 328"/>
                        <path d="M172 296 Q188 312 192 328"/>
                    </g>
                    <path d="M130 240 Q108 256 114 274" stroke="#111827" stroke-width="7" stroke-linecap="round" fill="none"/>
                    <ellipse cx="150" cy="262" rx="44" ry="52" fill="url(#bugBody)"/>
                    <path d="M150 214 L150 312" stroke="rgba(0,0,0,.35)" stroke-width="3"/>
                    <circle cx="132" cy="250" r="7" fill="rgba(0,0,0,.28)"/>
                    <circle cx="168" cy="276" r="8" fill="rgba(0,0,0,.28)"/>
                    <circle cx="134" cy="288" r="5" fill="rgba(0,0,0,.28)"/>
                    <circle cx="166" cy="240" r="5" fill="rgba(0,0,0,.28)"/>
                    <path d="M150 174 Q138 146 124 140" stroke="#1f2937" stroke-width="3" fill="none"/>
                    <path d="M166 172 Q172 144 188 136" stroke="#1f2937" stroke-width="3" fill="none"/>
                    <circle class="antenna-tip" cx="124" cy="140" r="5" fill="#fbbf24"/>
                    <circle class="antenna-tip" cx="188" cy="136" r="5" fill="#fbbf24" style="animation-delay:.4s"/>
                    <circle cx="160" cy="194" r="24" fill="#1f2937"/>
                    <circle cx="154" cy="188" r="6.5" fill="#fff"/>
                    <circle cx="169" cy="188" r="7.5" fill="#fff"/>
                    <circle cx="156" cy="189" r="3" fill="#0f172a"/>
                    <circle cx="171" cy="189" r="3.4" fill="#0f172a"/>
                    <path d="M147 179 L159 183 M176 179 L164 183" stroke="#f87171" stroke-width="2.5" stroke-linecap="round"/>
                    <path d="M154 204 Q163 210 172 203" stroke="#f87171" stroke-width="2.5" fill="none" stroke-linecap="round"/>
                    <g transform="translate(172 214)">
                        <g id="bugArm" class="arm">
                            <path d="M0 0 Q18 18 30 22" stroke="#be123c" stroke-width="10" stroke-linecap="round" fill="none"/>
                            <line x1="30" y1="22" x2="51" y2="1" stroke="#0f172a" stroke-width="5" stroke-linecap="round"/>
                            <ellipse cx="63" cy="-11" rx="14" ry="20" transform="rotate(45 63 -11)" fill="url(#strings)" stroke="#f43f5e" stroke-width="4"/>
                            <circle cx="30" cy="22" r="6" fill="#111827"/>
                        </g>
                    </g>
                </g>
            </g>

            <!-- name tags -->
            <g font-family="Plus Jakarta Sans, system-ui, sans-serif" font-size="12" font-weight="800" text-anchor="middle">
                <rect x="96" y="104" width="108" height="24" rx="12" fill="rgba(16,185,129,.18)" stroke="rgba(52,211,153,.5)"/>
                <text x="150" y="120" fill="#6ee7b7">👨‍💻 Developer</text>
                <rect x="590" y="104" width="120" height="24" rx="12" fill="rgba(244,63,94,.16)" stroke="rgba(251,113,133,.5)"/>
                <text x="650" y="120" fill="#fda4af">🐞 Bug Terakhir</text>
            </g>

            <!-- ball -->
            <ellipse id="ballShadow" cx="400" cy="334" rx="7" ry="2.5" fill="#000" opacity=".4"/>
            <g id="trail" fill="#d9f99d"></g>
            <g id="ball" transform="translate(400 160)">
                <circle r="7.5" fill="#d9f99d" stroke="#a3e635" stroke-width="1"/>
                <path d="M-6 -3 Q0 1 -2 7 M6 3 Q0 -1 2 -7" stroke="#fff" stroke-width="1.4" fill="none" stroke-linecap="round"/>
            </g>
            <g id="pops"></g>
        </svg>
    </section>

    <section class="content">
        <div>
            <span class="badge"><span class="dot"></span> Sedang Maintenance</span>
            <h1>Sebentar ya, developer kami lagi <span class="hl">main tenis</span> 🎾</h1>
            <p class="lead">
                Lawannya <b>bug terakhir</b> sebelum pembaruan sistem meluncur. Elvith akan kembali normal
                dalam beberapa menit, dan <b>data Anda tetap aman</b>. Terima kasih sudah sabar menunggu!
            </p>
        </div>

        <div class="status">
            <div class="score" aria-live="polite">
                <div class="dev"><div class="who">DEV</div><div class="pts" id="devScore">0</div></div>
                <div class="mid">RALLY<b id="rally">0</b></div>
                <div class="bug"><div class="who">BUG</div><div class="pts" id="bugScore">0</div></div>
            </div>
            <div>
                <div class="progress-label"><span>Menyiapkan pembaruan…</span><span id="phase">git pull</span></div>
                <div class="bar"></div>
            </div>
            <div class="retry">
                <small>Muat ulang otomatis dalam <b id="countdown">30</b> detik</small>
                <button class="btn" type="button" onclick="location.reload()">Coba Sekarang</button>
            </div>
        </div>
    </section>

    <footer>
        <img src="/images/logo-alfithroh.png" alt="" onerror="this.remove()">
        <span>Elvith · Pondok Pesantren Al-Fithroh</span>
    </footer>
</main>

<script>
(function () {
    // ---------- Auto reload ----------
    var left = 30, cd = document.getElementById('countdown');
    setInterval(function () {
        left--;
        if (left <= 0) { location.reload(); return; }
        cd.textContent = left;
    }, 1000);

    var phases = ['git pull', 'composer install', 'migrate', 'seeding', 'optimize', 'testing'];
    var pi = 0, phaseEl = document.getElementById('phase');
    setInterval(function () { pi = (pi + 1) % phases.length; phaseEl.textContent = phases[pi]; }, 2200);

    // ---------- Responsive camera ----------
    var svg = document.getElementById('court');
    var mq = window.matchMedia('(max-width: 560px)');
    function camera() { svg.setAttribute('viewBox', mq.matches ? '80 80 640 310' : '0 0 800 400'); }
    camera();
    mq.addEventListener ? mq.addEventListener('change', camera) : mq.addListener(camera);

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    // ---------- Rally animation ----------
    var NS = 'http://www.w3.org/2000/svg';
    var ball = document.getElementById('ball');
    var shadow = document.getElementById('ballShadow');
    var trailG = document.getElementById('trail');
    var popsG = document.getElementById('pops');
    var devArm = document.getElementById('devArm');
    var bugArm = document.getElementById('bugArm');
    var rallyEl = document.getElementById('rally');
    var devScoreEl = document.getElementById('devScore');
    var bugScoreEl = document.getElementById('bugScore');

    var GROUND = 332;
    var segs = [
        { p0: [240, 200], c: [390, 10],  p1: [515, GROUND], d: 900 },
        { p0: [515, GROUND], c: [545, 215], p1: [560, 200], d: 320, hit: 'bug' },
        { p0: [560, 200], c: [410, 10],  p1: [285, GROUND], d: 900 },
        { p0: [285, GROUND], c: [255, 215], p1: [240, 200], d: 320, hit: 'dev' }
    ];
    var devWords = ['Fix! 🔧', 'Deploy 🚀', 'Refactor!', 'git push!', 'Optimize ⚡', 'Clean code ✨', 'Patched!'];
    var bugWords = ['Error!', '404?!', 'NullPointer', 'Bzzt! ⚡', 'Timeout!', 'undefined', '500?!'];

    var trail = [];
    for (var k = 0; k < 6; k++) {
        var c = document.createElementNS(NS, 'circle');
        c.setAttribute('r', 6 - k * 0.8);
        c.setAttribute('opacity', 0.28 - k * 0.04);
        trailG.appendChild(c);
        trail.push(c);
    }
    var history = [];

    var i = 0, start = null, speed = 1, boost = 0, angle = 0, rally = 0, devScore = 0, bugScore = 0;

    function bez(s, t) {
        var u = 1 - t;
        return [
            u * u * s.p0[0] + 2 * u * t * s.c[0] + t * t * s.p1[0],
            u * u * s.p0[1] + 2 * u * t * s.c[1] + t * t * s.p1[1]
        ];
    }
    function swing(el) {
        el.classList.remove('swing');
        void el.getBoundingClientRect();
        el.classList.add('swing');
    }
    function pop(x, y, text, color) {
        var t = document.createElementNS(NS, 'text');
        t.setAttribute('x', x);
        t.setAttribute('y', y);
        t.setAttribute('text-anchor', 'middle');
        t.setAttribute('class', 'pop');
        t.setAttribute('fill', color);
        t.textContent = text;
        popsG.appendChild(t);
        setTimeout(function () { t.remove(); }, 1150);
    }
    function pick(arr) { return arr[Math.floor(Math.random() * arr.length)]; }

    function onStart(idx) {
        if (idx === 1) swing(bugArm);
        if (idx === 3) swing(devArm);
    }
    function onEnd(idx) {
        var s = segs[idx];
        if (!s.hit) return;
        rally++;
        rallyEl.textContent = rally;
        if (s.hit === 'dev') pop(235, 160, pick(devWords), '#6ee7b7');
        else pop(565, 160, pick(bugWords), '#fda4af');
        if (rally % 8 === 0) {
            devScore++;
            devScoreEl.textContent = devScore;
            pop(400, 215, 'POIN DEV! 🏆', '#fde68a');
        } else if (rally % 13 === 0) {
            bugScore++;
            bugScoreEl.textContent = bugScore;
        }
        speed = 0.9 + Math.random() * 0.25 + (boost > 0 ? 0.6 : 0);
    }

    function frame(ts) {
        if (start === null) start = ts;
        var s = segs[i];
        var dur = s.hit ? s.d : s.d / speed;
        var t = (ts - start) / dur;
        if (t >= 1) {
            onEnd(i);
            i = (i + 1) % segs.length;
            start = ts;
            onStart(i);
            s = segs[i];
            t = 0;
        }
        if (boost > 0) boost--;
        var p = bez(s, Math.min(t, 1));
        angle += (s.hit ? 6 : 14) * (i < 2 ? 1 : -1);
        ball.setAttribute('transform', 'translate(' + p[0].toFixed(1) + ' ' + p[1].toFixed(1) + ') rotate(' + (angle % 360) + ')');

        var h = Math.max(0, GROUND - p[1]);
        shadow.setAttribute('cx', p[0].toFixed(1));
        shadow.setAttribute('rx', Math.max(3, 8 - h / 30).toFixed(1));
        shadow.setAttribute('opacity', Math.max(0.12, 0.45 - h / 500).toFixed(2));

        history.unshift(p);
        if (history.length > 18) history.pop();
        for (var j = 0; j < trail.length; j++) {
            var hp = history[(j + 1) * 3] || p;
            trail[j].setAttribute('cx', hp[0]);
            trail[j].setAttribute('cy', hp[1]);
        }
        requestAnimationFrame(frame);
    }
    requestAnimationFrame(function (ts) { onStart(0); frame(ts); });

    // tap to cheer: faster rally for a moment
    document.querySelector('.scene').addEventListener('click', function () {
        boost = 180;
        pop(150, 95, 'Semangat! 💪', '#fde68a');
    });
})();
</script>
</body>
</html>
