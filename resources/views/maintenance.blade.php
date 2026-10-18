<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Maintenance in progress | Asian Health Connect</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100svh; background: #f7faf9; color: #253c3a; font-family: "Nirmala UI", "Noto Sans Bengali", Arial, sans-serif; display: flex; flex-direction: column; }
        header, footer { width: min(100%, 1120px); margin-inline: auto; padding: 28px 32px; }
        header img { display: block; width: 210px; max-width: 100%; height: auto; }
        main { flex: 1; width: min(100%, 760px); margin-inline: auto; padding: 64px 32px 80px; align-content: center; }
        .symbol { width: 64px; height: 64px; color: #008b83; margin-bottom: 28px; }
        .symbol svg { width: 100%; height: 100%; }
        .status { display: flex; align-items: center; gap: 10px; font-size: 14px; color: #805711; margin: 0 0 16px; }
        .status::before { content: ""; width: 8px; height: 8px; background: #c48c2b; flex: 0 0 8px; }
        h1 { font-size: 40px; line-height: 1.2; margin: 0 0 24px; letter-spacing: 0; overflow-wrap: anywhere; }
        .message { font-size: 19px; line-height: 1.9; max-width: 610px; white-space: pre-line; overflow-wrap: anywhere; margin: 0; }
        footer { font-size: 13px; color: #5d726e; border-top: 1px solid #dbe6e1; }
        @media(max-width: 600px) { header, footer { padding: 24px; } main { padding: 48px 24px 64px; } h1 { font-size: 32px; } .message { font-size: 17px; } }
    </style>
</head>
<body>
    <header><img src="{{ asset('images/asian-health-connect-logo.png') }}" alt="Asian Health Connect" width="210" height="70"></header>
    <main>
        <div class="symbol" aria-hidden="true"><x-heroicon-o-wrench-screwdriver /></div>
        <p class="status" lang="en">Temporarily paused by admin</p>
        <h1 lang="en">Maintenance in progress</h1>
        <p class="message">{{ $message }}</p>
    </main>
    <footer>Asian Health Connect</footer>
</body>
</html>
