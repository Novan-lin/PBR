<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — OmniDesk Customer Service Hub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col justify-center items-center p-4 selection:bg-teal-500 selection:text-white">
    <div class="w-full max-w-md">
        <!-- Brand Mark Header -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-teal-500 text-white font-extrabold text-3xl shadow-lg shadow-teal-500/25 -rotate-6 mb-3">
                O
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight font-display">OmniDesk</h1>
            <p class="text-xs uppercase tracking-widest text-slate-400 font-semibold mt-0.5">Centralized Customer Service Hub</p>
        </div>

        @yield('content')

        <div class="text-center mt-8 text-xs text-slate-400">
            OmniDesk &bull; Multi-Branch Customer Service Platform &bull; MVP 2026
        </div>
    </div>
</body>
</html>
