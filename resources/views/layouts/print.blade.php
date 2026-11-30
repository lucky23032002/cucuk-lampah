<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>tailwind.config = { theme: { extend: { fontFamily: { sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'] } } } }</script>
    <style>@page{size:A4;margin:14mm}@media print{.no-print{display:none!important}body{background:#fff!important}.sheet{box-shadow:none!important;margin:0!important;max-width:none!important}}</style>
</head>
<body class="bg-stone-200 font-sans text-sm text-stone-800">
<div class="no-print sticky top-0 z-10 flex justify-center gap-2 bg-stone-900 p-3">
    <button onclick="window.print()" class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white">🖨️ Cetak / Simpan PDF</button>
    <button onclick="history.back()" class="rounded-lg bg-white/10 px-4 py-2 text-sm font-semibold text-white">← Kembali</button>
</div>
<div class="sheet mx-auto my-6 max-w-3xl bg-white p-8 shadow-lg sm:p-12">@yield('content')</div>
</body>
</html>
