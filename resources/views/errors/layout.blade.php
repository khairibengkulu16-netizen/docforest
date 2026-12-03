<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · SPATIO</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/spatio.css') }}">
</head>
<body class="app-bg forest-top">
<main class="min-h-[100dvh] flex items-center justify-center p-6 text-center">
    <div class="max-w-md stagger">
        <div class="text-[96px] font-extrabold leading-none tracking-[-0.06em] bg-gradient-to-b from-white to-[#5fd38a]/40 bg-clip-text text-transparent num">@yield('code')</div>
        <h1 class="text-2xl font-bold mt-3">@yield('title')</h1>
        <p class="muted mt-2 leading-relaxed">@yield('message')</p>
        <div class="flex gap-3 justify-center mt-7">
            <a href="{{ url('/home') }}" class="btn-green">Ke Dashboard</a>
            <a href="javascript:history.back()" class="btn-ghost">Kembali</a>
        </div>
    </div>
</main>
</body>
</html>
