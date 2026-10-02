<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'BanaScan AI - Sistem Klasifikasi Mutu & Varietas Pisang')</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        banana: {
                            50: '#fefce8',
                            100: '#fef9c3',
                            200: '#fef08a',
                            300: '#fde047',
                            400: '#facc15',
                            500: '#eab308',
                            600: '#ca8a04',
                            700: '#a16207',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .mesh-bg {
            background-image: radial-gradient(at 0% 0%, rgba(16, 185, 129, 0.12) 0px, transparent 50%),
                              radial-gradient(at 100% 0%, rgba(234, 179, 8, 0.15) 0px, transparent 50%),
                              radial-gradient(at 50% 100%, rgba(16, 185, 129, 0.08) 0px, transparent 50%);
        }
    </style>
    @stack('styles')
</head>
<body class="flex flex-col min-h-full mesh-bg text-slate-800 antialiased selection:bg-emerald-500 selection:text-white">

    <!-- Navbar Modern -->
    <header class="sticky top-0 z-40 backdrop-blur-md bg-white/80 border-b border-slate-200/80 shadow-xs transition-all">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 sm:h-20">
                
                <!-- Logo & Brand -->
                <a href="{{ route('home') }}" class="flex items-center gap-3 group">
                    <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-gradient-to-tr from-emerald-600 via-emerald-500 to-banana-400 p-0.5 shadow-md shadow-emerald-500/20 group-hover:scale-105 transition-transform">
                        <div class="w-full h-full bg-white rounded-[10px] flex items-center justify-center">
                            <span class="text-xl sm:text-2xl">🍌</span>
                        </div>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-extrabold text-lg sm:text-xl tracking-tight bg-gradient-to-r from-emerald-800 via-emerald-700 to-emerald-600 bg-clip-text text-transparent">
                                BanaScan <span class="text-banana-500">AI</span>
                            </span>
                            <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                Pro v1.0
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 font-medium hidden sm:block">Klasifikasi Mutu & Varietas Pisang Cerdas</p>
                    </div>
                </a>

                <!-- Navigation Links -->
                <nav class="flex items-center gap-2 sm:gap-4">
                    <a href="{{ route('home') }}" 
                       class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all {{ request()->routeIs('home', 'classify.index') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/25' : 'text-slate-600 hover:text-emerald-700 hover:bg-slate-100/80' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                        <span>Uji Sampel</span>
                    </a>

                    <a href="{{ route('history') }}" 
                       class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all {{ request()->routeIs('history') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/25' : 'text-slate-600 hover:text-emerald-700 hover:bg-slate-100/80' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                        </svg>
                        <span>Riwayat</span>
                    </a>

                    <!-- Button Panduan Modal -->
                    <button type="button" onclick="openGuideModal()" 
                            class="hidden md:inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100/80 transition-all border border-slate-200">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>Panduan Mutu</span>
                    </button>
                </nav>

            </div>
        </div>
    </header>

    <!-- Main Content Body -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        @if(session('error'))
            <div class="mb-6 rounded-2xl bg-red-50/90 border border-red-200 p-4 shadow-sm flex items-start gap-3 text-red-800 animate-fade-in">
                <svg class="w-5 h-5 text-red-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <div class="text-sm font-medium">
                    <strong class="font-bold">Terjadi Kendala:</strong> {{ session('error') }}
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer Modern -->
    <footer class="mt-auto border-t border-slate-200/80 bg-white/70 backdrop-blur-sm py-6 text-center text-xs text-slate-500">
        <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="inline-block w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>Deep Learning AI Powered • MobileNetV2 Architecture</span>
            </div>
            <p>© {{ date('Y') }} BanaScan AI — Proyek Capstone Klasifikasi Mutu & Varietas Pisang.</p>
        </div>
    </footer>

    <!-- Modal Panduan Standar Kematangan -->
    <div id="guideModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-3xl max-w-2xl w-full max-h-[85vh] overflow-y-auto shadow-2xl border border-slate-100 p-6 sm:p-8 animate-scale-up">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-6">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-amber-100 text-amber-800 flex items-center justify-center font-bold text-lg">
                        📖
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-slate-800">Standar Skala Kematangan Pisang</h3>
                        <p class="text-xs text-slate-500">Klasifikasi visual berdasarkan parameter warna CIE L*a*b* & Standar FAO/USDA</p>
                    </div>
                </div>
                <button type="button" onclick="closeGuideModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition">
                    ✕
                </button>
            </div>

            <div class="space-y-3">
                <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-100 flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white font-extrabold flex items-center justify-center shrink-0">1</div>
                    <div>
                        <h4 class="text-sm font-bold text-emerald-950">Matang Hijau (Mature-Green)</h4>
                        <p class="text-xs text-emerald-700">Kulit hijau pekat. Daya simpan 2-3 minggu pada suhu 13-15°C. Sangat ideal untuk logistik ekspor.</p>
                    </div>
                </div>

                <div class="p-3.5 rounded-2xl bg-lime-50 border border-lime-100 flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-lime-600 text-white font-extrabold flex items-center justify-center shrink-0">3</div>
                    <div>
                        <h4 class="text-sm font-bold text-lime-950">Setengah Matang (Transisi Hijau-Kuning)</h4>
                        <p class="text-xs text-lime-700">Pematangan aktif dimulai. Daya simpan 5-7 hari. Siap didistribusikan ke pasar lokal atau agen grosir.</p>
                    </div>
                </div>

                <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-100 flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-amber-500 text-white font-extrabold flex items-center justify-center shrink-0">5</div>
                    <div>
                        <h4 class="text-sm font-bold text-amber-950">Kuning Matang Penuh (Ready to Eat)</h4>
                        <p class="text-xs text-amber-700">Kuning cerah merata, aroma harum dan rasa manis optimal. Siap dikonsumsi atau dipajang di etalase ritel.</p>
                    </div>
                </div>

                <div class="p-3.5 rounded-2xl bg-orange-50 border border-orange-100 flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-orange-600 text-white font-extrabold flex items-center justify-center shrink-0">7</div>
                    <div>
                        <h4 class="text-sm font-bold text-orange-950">Terlalu Matang / Senesens</h4>
                        <p class="text-xs text-orange-700">Bintik cokelat dominan, tekstur sangat lembut. Gula maksimal. Sangat cocok diolah jadi selai, cake, atau keripik.</p>
                    </div>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-100 text-center">
                <button type="button" onclick="closeGuideModal()" class="w-full bg-slate-800 hover:bg-slate-900 text-white py-2.5 rounded-xl text-sm font-semibold transition">
                    Tutup Panduan
                </button>
            </div>
        </div>
    </div>

    <!-- AI Processing Loading Modal -->
    <div id="loadingOverlay" class="fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-sm flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-3xl max-w-sm w-full p-8 text-center shadow-2xl border border-slate-100">
            <div class="relative w-20 h-20 mx-auto mb-6">
                <div class="absolute inset-0 rounded-full border-4 border-emerald-200 border-t-emerald-600 animate-spin"></div>
                <div class="absolute inset-2 rounded-full bg-emerald-50 flex items-center justify-center text-3xl">
                    🍌
                </div>
            </div>
            <h3 class="text-lg font-bold text-slate-800 mb-1">Menganalisis Sampel Pisang...</h3>
            <p class="text-xs text-slate-500 mb-4" id="loadingText">Mengekstraksi fitur warna CIE L*a*b* & inferensi MobileNetV2</p>
            <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                <div class="bg-gradient-to-r from-emerald-500 to-banana-400 h-full w-2/3 animate-pulse rounded-full"></div>
            </div>
        </div>
    </div>

    <script>
        function openGuideModal() {
            document.getElementById('guideModal').classList.remove('hidden');
        }
        function closeGuideModal() {
            document.getElementById('guideModal').classList.add('hidden');
        }
        function showLoading() {
            document.getElementById('loadingOverlay').classList.remove('hidden');
        }
    </script>
    @stack('scripts')
</body>
</html>
