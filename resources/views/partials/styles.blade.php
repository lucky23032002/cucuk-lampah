<link rel="icon" type="image/png" href="{{ asset('images/logo-ij-art.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                serif: ['"Cormorant Garamond"', 'Georgia', 'serif'],
            },
            colors: {
                kraton: {
                    950: '#120E0C',
                    900: '#1B1512',
                    800: '#2A211C',
                    700: '#3D3028',
                    100: '#F5EFE6',
                    50: '#FAF7F2',
                },
                gold: {
                    50: '#FDF8EC',
                    100: '#F9ECCD',
                    200: '#F2D696',
                    400: '#DFB153',
                    500: '#C9932C',
                    600: '#B07A1C',
                    700: '#8E5E14',
                }
            }
        }
    }
}
</script>
<style type="text/tailwindcss">
@layer base {
  body { @apply bg-kraton-50 text-stone-800 antialiased selection:bg-amber-200/70 selection:text-stone-900; }
}
@layer components {
  .btn { @apply inline-flex items-center justify-center gap-2 rounded-xl bg-kraton-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:bg-kraton-800 hover:shadow-md active:translate-y-0 active:scale-[0.99] disabled:pointer-events-none disabled:opacity-50; }
  .btn-gold { @apply bg-gradient-to-r from-amber-600 via-amber-500 to-amber-600 text-white shadow-md shadow-amber-900/20 ring-1 ring-amber-300/30 hover:from-amber-700 hover:via-amber-600 hover:to-amber-600 hover:shadow-lg hover:shadow-amber-700/25; }
  .btn-ghost { @apply border border-stone-200 bg-white text-stone-700 shadow-sm hover:border-amber-300 hover:bg-amber-50/40 hover:text-stone-900; }
  .btn-danger { @apply bg-red-600 text-white hover:bg-red-700; }
  .btn-sm { @apply rounded-lg px-3 py-1.5 text-xs; }
  .input, .field { @apply mt-1 block w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-900 shadow-sm transition duration-150 placeholder:text-stone-400 hover:border-stone-300 focus:border-amber-500 focus:outline-none focus:ring-4 focus:ring-amber-500/15; }
  .label { @apply block text-[11px] font-bold uppercase tracking-wider text-stone-600; }
  .card { @apply rounded-2xl border border-stone-200/90 bg-white shadow-[0_6px_24px_-8px_rgba(27,21,18,0.08)] transition-shadow duration-200; }
  .th { @apply whitespace-nowrap px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-stone-500; }
  .td { @apply px-4 py-3 text-sm text-stone-700; }
  .badge { @apply inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold; }
  .h2 { @apply text-xs font-bold uppercase tracking-[0.14em] text-stone-700; }
}
.bg-kawung {
  background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%23dfb153' stroke-opacity='0.09' stroke-width='1'%3E%3Ccircle cx='30' cy='30' r='14'/%3E%3Ccircle cx='0' cy='0' r='14'/%3E%3Ccircle cx='60' cy='0' r='14'/%3E%3Ccircle cx='0' cy='60' r='14'/%3E%3Ccircle cx='60' cy='60' r='14'/%3E%3Ccircle cx='30' cy='30' r='3'/%3E%3C/g%3E%3C/svg%3E");
}
@keyframes floatSlow {
  0%, 100% { transform: translateY(0px); }
  50% { transform: translateY(-6px); }
}
.animate-float-slow {
  animation: floatSlow 6s ease-in-out infinite;
}
::-webkit-scrollbar { width: 8px; height: 8px; }
::-webkit-scrollbar-track { background: #FAF7F2; }
::-webkit-scrollbar-thumb { background: #D6CBB8; border-radius: 9999px; }
::-webkit-scrollbar-thumb:hover { background: #B07A1C; }
[x-cloak] { display: none !important; }
</style>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
