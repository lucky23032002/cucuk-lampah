<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                        serif: ['"Cormorant Garamond"', 'Georgia', 'serif'],
                    }
                }
            }
        }
    </script>
    <style>
        @page { size: A4; margin: 12mm; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .sheet { box-shadow: none !important; margin: 0 !important; max-width: none !important; padding: 0 !important; border: none !important; }
        }
    </style>
</head>
<body class="bg-stone-200 font-sans text-sm text-stone-800 antialiased">
<div class="no-print sticky top-0 z-20 flex items-center justify-center gap-2.5 border-b border-amber-500/20 bg-stone-950/95 px-4 py-3 shadow-lg backdrop-blur-md">
    <button onclick="window.print()" class="inline-flex items-center gap-2 rounded-full bg-gradient-to-r from-amber-600 to-amber-500 px-5 py-2 text-xs font-bold text-white shadow-md shadow-amber-950/40 transition hover:from-amber-700 hover:to-amber-600">
        🖨️ Cetak / Simpan PDF
    </button>
    @if(empty($isPublic))
        <button onclick="history.back()" class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/5 px-4 py-2 text-xs font-semibold text-stone-200 transition hover:bg-white/15">
            ← Kembali
        </button>
    @endif
</div>
<div class="sheet mx-auto my-6 max-w-3xl rounded-2xl border border-stone-200 bg-white p-8 shadow-xl sm:p-12">@yield('content')</div>
</body>
</html>
