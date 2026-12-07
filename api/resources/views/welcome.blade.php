<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Email Routing Service</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=fraunces:600,700|source-sans-3:400,500,600" rel="stylesheet" />
    <style>
        :root {
            --bg-1: #0f2a2e;
            --bg-2: #163a40;
            --bg-3: #1f4d45;
            --ink: #f4f7f6;
            --muted: #b7c9c5;
            --accent: #3ecf9a;
            --line: rgba(244, 247, 246, 0.14);
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Source Sans 3", system-ui, sans-serif;
            color: var(--ink);
            background:
                radial-gradient(1200px 600px at 10% -10%, rgba(62, 207, 154, 0.22), transparent 55%),
                radial-gradient(900px 500px at 100% 0%, rgba(88, 160, 180, 0.18), transparent 50%),
                linear-gradient(160deg, var(--bg-1), var(--bg-2) 45%, var(--bg-3));
            display: grid;
            place-items: center;
            padding: 2rem;
        }

        main {
            width: min(920px, 100%);
            text-align: center;
            animation: rise 700ms ease-out both;
        }

        h1 {
            margin: 0;
            font-family: Fraunces, Georgia, serif;
            font-size: clamp(2.4rem, 6vw, 4.4rem);
            font-weight: 700;
            line-height: 1.08;
            letter-spacing: -0.02em;
            animation: rise 850ms ease-out both;
        }

        p {
            margin: 1.25rem auto 0;
            max-width: 38rem;
            color: var(--muted);
            font-size: 1.125rem;
            line-height: 1.6;
            animation: rise 1s ease-out both;
        }

        .links {
            margin-top: 2.25rem;
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            justify-content: center;
            animation: rise 1.1s ease-out both;
        }

        a {
            text-decoration: none;
            color: var(--ink);
            border: 1px solid var(--line);
            border-radius: 0.7rem;
            padding: 0.85rem 1.2rem;
            font-weight: 600;
            transition: transform 180ms ease, background 180ms ease, border-color 180ms ease;
            background: rgba(255, 255, 255, 0.04);
        }

        a:hover {
            transform: translateY(-2px);
            border-color: rgba(62, 207, 154, 0.55);
            background: rgba(62, 207, 154, 0.12);
        }

        a.primary {
            background: var(--accent);
            color: #073328;
            border-color: transparent;
        }

        a.primary:hover {
            background: #63dbad;
        }

        @keyframes rise {
            from { opacity: 0; transform: translateY(18px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <main>
        <h1>Welcome in Email Routing Service</h1>
        <p>Inteligentny router wiadomości</p>
        <div class="links">
            <a class="primary" href="{{ url('/api/v1/docs') }}">API Docs</a>
            <a href="http://localhost:8025" target="_blank" rel="noopener">Mailpit</a>
        </div>
    </main>
</body>
</html>
