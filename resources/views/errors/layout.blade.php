<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code', __('errors.error')) - @yield('title', __('errors.500.title'))</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />
    <style>
        *, ::before, ::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #090a0f;
            color: #ffffff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            position: relative;
            overflow: hidden;
            user-select: none;
        }
        .bg-grid {
            position: absolute;
            inset: 0;
            background-image: radial-gradient(#27272a 1.2px, transparent 1.2px);
            background-size: 24px 24px;
            opacity: 0.45;
            pointer-events: none;
        }
        .ambient-glow {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 620px;
            height: 400px;
            background: radial-gradient(ellipse at center, rgba(99, 102, 241, 0.14) 0%, rgba(168, 85, 247, 0.06) 40%, transparent 70%);
            filter: blur(80px);
            pointer-events: none;
        }
        .container {
            position: relative;
            z-index: 10;
            max-width: 34rem;
            width: 100%;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .visual-assembly {
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 1.5rem 0 2rem;
        }
        .box-cursor {
            width: 3rem;
            height: 3rem;
            border-radius: 0.875rem;
            background-color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #090a0f;
            flex-shrink: 0;
            position: relative;
            z-index: 20;
        }
        .track-left {
            position: relative;
            width: 6rem;
            height: 7rem;
            overflow: hidden;
            display: flex;
            align-items: center;
            flex-shrink: 0;
        }
        .track-left-line {
            position: absolute;
            left: 0;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            height: 1px;
            background-color: rgba(39, 39, 42, 0.9);
            pointer-events: none;
        }
        .particle-dot {
            position: absolute;
            top: 50%;
            width: 0.375rem;
            height: 0.375rem;
            border-radius: 9999px;
            background-color: #818cf8;
            box-shadow: 0 0 6px #818cf8;
            pointer-events: none;
            animation: dotTravel 2.2s linear infinite;
        }
        .radar-ring {
            position: absolute;
            right: 0;
            top: 50%;
            transform: translate(50%, -50%);
            border-radius: 9999px;
            pointer-events: none;
        }
        .radar-ring-1 {
            border: 1px solid rgba(244, 63, 94, 0.4);
            animation: radarPulse1 2.2s cubic-bezier(0.1, 0.8, 0.3, 1) infinite;
        }
        .radar-ring-2 {
            border: 1px solid rgba(244, 63, 94, 0.35);
            animation: radarPulse2 2.2s cubic-bezier(0.1, 0.8, 0.3, 1) infinite;
        }
        .radar-ring-3 {
            border: 1px solid rgba(244, 63, 94, 0.25);
            animation: radarPulse3 2.2s cubic-bezier(0.1, 0.8, 0.3, 1) infinite;
        }
        .laser-barrier {
            width: 1px;
            height: 4.5rem;
            background: linear-gradient(to bottom, transparent, rgba(244, 63, 94, 0.85), transparent);
            flex-shrink: 0;
            animation: barrierPulse 2.2s ease-out infinite;
        }
        .error-code {
            padding: 0 1rem 0 0.85rem;
            font-size: 3.75rem;
            font-weight: 700;
            line-height: 1;
            letter-spacing: -0.04em;
            color: #ffffff;
            flex-shrink: 0;
        }
        .track-right {
            position: relative;
            width: 4.5rem;
            height: 1.5rem;
            display: flex;
            align-items: center;
            flex-shrink: 0;
        }
        .track-right-line {
            width: 100%;
            height: 0;
            border-top: 1px dashed rgba(63, 63, 70, 0.6);
        }
        .box-doc {
            width: 3rem;
            height: 3rem;
            border-radius: 0.875rem;
            border: 1px dashed rgba(63, 63, 70, 0.8);
            background-color: rgba(24, 24, 27, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #71717a;
            flex-shrink: 0;
            position: relative;
            z-index: 20;
        }
        .title {
            font-size: 1.75rem;
            font-weight: 700;
            letter-spacing: -0.025em;
            color: #ffffff;
            margin-bottom: 0.65rem;
        }
        .description {
            font-size: 0.925rem;
            line-height: 1.6;
            color: #a1a1aa;
            margin-bottom: 2rem;
            max-width: 28rem;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            justify-content: center;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.65rem 1.35rem;
            font-size: 0.875rem;
            font-weight: 600;
            border-radius: 0.75rem;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
            border: none;
        }
        .btn-primary {
            background-color: #ffffff;
            color: #090a0f;
        }
        .btn-primary:hover {
            background-color: #f4f4f5;
        }
        .btn-secondary {
            background-color: #14151a;
            color: #f4f4f5;
            border: 1px solid #27272a;
        }
        .btn-secondary:hover {
            background-color: #27272a;
        }
        .btn svg {
            margin-right: 0.5rem;
            width: 1rem;
            height: 1rem;
        }

        @keyframes dotTravel {
            0% { left: 0%; opacity: 0; transform: translateY(-50%) scale(0.6); }
            6% { opacity: 1; transform: translateY(-50%) scale(1); }
            58% { left: calc(100% - 3px); opacity: 1; transform: translateY(-50%) scale(1); }
            59% { left: calc(100% - 3px); opacity: 1; transform: translateY(-50%) scale(1.3); filter: drop-shadow(0 0 6px rgba(244, 63, 94, 0.9)); }
            61% { left: calc(100% - 3px); opacity: 0; transform: translateY(-50%) scale(0.2); }
            100% { left: calc(100% - 3px); opacity: 0; transform: translateY(-50%) scale(0); }
        }
        @keyframes barrierPulse {
            0%, 57% { opacity: 0.25; filter: drop-shadow(0 0 0px transparent); }
            59%, 63% { opacity: 1; filter: drop-shadow(0 0 8px rgba(244, 63, 94, 0.85)); }
            80% { opacity: 0.35; }
            100% { opacity: 0.25; }
        }
        @keyframes radarPulse1 {
            0%, 58% { width: 6px; height: 6px; transform: translate(50%, -50%); opacity: 0; }
            59% { width: 14px; height: 14px; transform: translate(50%, -50%); opacity: 0.85; }
            85% { width: 65px; height: 65px; transform: translate(50%, -50%); opacity: 0; }
            100% { width: 70px; height: 70px; transform: translate(50%, -50%); opacity: 0; }
        }
        @keyframes radarPulse2 {
            0%, 61% { width: 6px; height: 6px; transform: translate(50%, -50%); opacity: 0; }
            62% { width: 16px; height: 16px; transform: translate(50%, -50%); opacity: 0.7; }
            88% { width: 90px; height: 90px; transform: translate(50%, -50%); opacity: 0; }
            100% { width: 95px; height: 95px; transform: translate(50%, -50%); opacity: 0; }
        }
        @keyframes radarPulse3 {
            0%, 64% { width: 6px; height: 6px; transform: translate(50%, -50%); opacity: 0; }
            65% { width: 18px; height: 18px; transform: translate(50%, -50%); opacity: 0.55; }
            92% { width: 115px; height: 115px; transform: translate(50%, -50%); opacity: 0; }
            100% { width: 120px; height: 120px; transform: translate(50%, -50%); opacity: 0; }
        }
    </style>
</head>
<body>
    <div class="bg-grid"></div>
    <div class="ambient-glow"></div>

    <div class="container">
        <!-- Visual Assembly -->
        <div class="visual-assembly">
            <div class="box-cursor">
                <!-- Sparkle Cursor SVG -->
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 4l7 16 3-6 6-3L4 4z" />
                    <path d="M18 4l1 2 2 1-2 1-1 2-1-2-2-1 2-1 1-2z" />
                </svg>
            </div>

            <!-- Left Track with Semicircular Radar Arcs (Clipped at barrier edge so it NEVER crosses) -->
            <div class="track-left">
                <div class="radar-ring radar-ring-1"></div>
                <div class="radar-ring radar-ring-2"></div>
                <div class="radar-ring radar-ring-3"></div>
                <div class="track-left-line">
                    <div class="particle-dot"></div>
                </div>
            </div>

            <!-- Vertical Laser Line Barrier -->
            <div class="laser-barrier"></div>

            <div class="error-code">@yield('code')</div>

            <div class="track-right">
                <div class="track-right-line"></div>
            </div>

            <div class="box-doc">
                <!-- File Question Mark SVG -->
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                    <polyline points="14 2 14 8 20 8" />
                    <path d="M9.09 13.5a2 2 0 0 1 3.82.5c0 1.25-1.91 1.75-1.91 3" />
                    <line x1="12" y1="19" x2="12.01" y2="19" />
                </svg>
            </div>
        </div>

        <h1 class="title">@yield('title')</h1>
        <p class="description">@yield('message')</p>

        <div class="actions">
            <a href="/" class="btn btn-primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7" /></svg>
                {{ __('errors.back_to_home') }}
            </a>
            <a href="/{{ \Frnkln\Support\Helpers::adminPrefix() }}" class="btn btn-secondary">
                {{ __('errors.back_to_dashboard') }}
            </a>
        </div>
    </div>
</body>
</html>
