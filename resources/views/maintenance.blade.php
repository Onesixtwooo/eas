<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Excuse &amp; Admission Slip Management System</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        html, body { min-height: 100%; }
        body { margin: 0; background: #eef3f6; color: #20242b; font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        .maintenance-shell { min-height: 100vh; display: grid; place-items: center; padding: 32px; }
        .maintenance-card { width: min(100%, 920px); min-height: 620px; display: flex; flex-direction: column; align-items: flex-start; justify-content: center; overflow: hidden; background: #fff; padding: clamp(32px, 7vw, 76px); text-align: left; }
        .brand-lockup { display: flex; align-items: center; gap: 12px; margin-bottom: 64px; }
        .maintenance-logo { width: 48px; height: 48px; border-radius: 999px; object-fit: cover; box-shadow: 0 8px 22px rgba(8, 119, 193, .14); }
        .system-title { margin: 0; color: #0877c1; font-size: 14px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
        .maintenance-card h1 { max-width: 680px; margin: 0; font-size: clamp(2.8rem, 7vw, 5.4rem); line-height: .95; letter-spacing: -.055em; font-weight: 750; }
        .maintenance-card p { margin: 24px 0 0; color: #72767d; font-size: 16px; line-height: 1.5; }
        .maintenance-card .system-title { margin: 0; color: #0877c1; }
        .plug-art { width: 100%; height: auto; margin-top: 52px; }
        .plug-left, .plug-right { transform-box: fill-box; }
        .plug-left { transform-origin: right center; animation: unplug-left 3.2s ease-in-out infinite; }
        .plug-right { transform-origin: left center; animation: unplug-right 3.2s ease-in-out infinite; }
        .plug-spark { transform-box: fill-box; transform-origin: center; animation: spark-pulse 3.2s ease-in-out infinite; }
        @keyframes unplug-left { 0%, 12%, 88%, 100% { transform: translateX(0); } 42%, 64% { transform: translateX(-17px); } }
        @keyframes unplug-right { 0%, 12%, 88%, 100% { transform: translateX(0); } 42%, 64% { transform: translateX(17px); } }
        @keyframes spark-pulse { 0%, 28%, 72%, 100% { opacity: .35; transform: scale(.7); } 42%, 58% { opacity: 1; transform: scale(1); } }
        @media (prefers-reduced-motion: reduce) { .plug-left, .plug-right, .plug-spark { animation: none; } }
        @media (max-width: 640px) { .maintenance-shell { padding: 0; } .maintenance-card { min-height: 100vh; padding: 32px 24px; } .brand-lockup { margin-bottom: 48px; } .plug-art { margin-top: 34px; } }
    </style>
</head>
<body>
    <div class="maintenance-shell">
        <main class="maintenance-card" role="status">
            <div class="brand-lockup"><img src="{{ asset('images.jpg') }}" alt="OLSHCO logo" class="maintenance-logo"><p class="system-title">Excuse &amp; Admission Slip Management System</p></div>
            <h1>We&rsquo;re offline!</h1>
            <p>Unfortunately the website is down for a bit of maintenance right now. We will be online as soon as possible.<br>Please check again in a little while. Thank you!</p>
            <svg class="plug-art" viewBox="0 0 800 190" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 81H188C201 81 210 90 210 103V123C210 136 219 145 232 145H315" stroke="#A9E7F8" stroke-width="13"/>
                <path d="M0 81H188C201 81 210 90 210 103V123C210 136 219 145 232 145H315" stroke="#10A8D9" stroke-width="13" stroke-linecap="round"/>
                <g class="plug-left">
                <path d="M315 57V133" stroke="#0877C1" stroke-width="28" stroke-linecap="round"/>
                <rect x="285" y="49" width="52" height="92" rx="18" fill="#0877C1"/>
                <rect x="260" y="62" width="46" height="66" rx="16" fill="#0E93D2"/>
                <path d="M337 78H368M337 112H368" stroke="#07579B" stroke-width="12" stroke-linecap="round"/>
                </g>
                <path class="plug-spark" d="M369 37V53M369 137V153" stroke="#A9E7F8" stroke-width="10" stroke-linecap="round"/>
                <path d="M800 81H612C599 81 590 90 590 103V123C590 136 581 145 568 145H485" stroke="#20E65A" stroke-width="13" stroke-linecap="round"/>
                <g class="plug-right">
                <path d="M485 57V133" stroke="#00B92D" stroke-width="28" stroke-linecap="round"/>
                <rect x="463" y="49" width="52" height="92" rx="18" fill="#00B92D"/>
                <rect x="508" y="62" width="46" height="66" rx="16" fill="#009C23"/>
                <path d="M463 78H432M463 112H432" stroke="#087A20" stroke-width="12" stroke-linecap="round"/>
                </g>
                <path class="plug-spark" d="M431 37V53M431 137V153" stroke="#20E65A" stroke-width="10" stroke-linecap="round"/>
                <path class="plug-spark" d="M393 48C404 48 411 56 411 67C411 78 404 85 393 85C393 70 393 61 393 48Z" fill="#14E951"/>
                <path class="plug-spark" d="M408 138C397 138 390 130 390 119C390 108 397 101 408 101C408 116 408 125 408 138Z" fill="#0ACD43"/>
                <path class="plug-spark" d="M369 34C369 24 376 17 386 17C386 27 379 34 369 34Z" fill="#0BA9D8"/>
            </svg>
        </main>
    </div>
</body>
</html>

