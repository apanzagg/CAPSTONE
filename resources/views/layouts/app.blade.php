<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Banana Classification - Sistem Klasifikasi Varietas Pisang')</title>
    
    <link rel="stylesheet" href="{{ asset('css/compiled/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/field.css') }}?v={{ file_exists(public_path('css/field.css')) ? filemtime(public_path('css/field.css')) : '1' }}">
    @stack('styles')
</head>
<body class="flex flex-col min-h-full bg-slate-50 text-slate-800 antialiased selection:bg-electric-500 selection:text-slate-950">

    <header class="site-header">
        <div class="site-nav">
            <a href="{{ route('home') }}" class="wordmark"><span class="brand-mark" aria-hidden="true">B</span> Banana Classification</a>
            <nav aria-label="Navigasi utama">
                <a href="{{ route('home') }}" @if(request()->routeIs('home','classify.index','classify')) aria-current="page" @endif>Uji sampel</a>
                <a href="{{ route('history') }}" @if(request()->routeIs('history','classification.show')) aria-current="page" @endif>Riwayat</a>
                <button type="button" onclick="openCatalogModal()">Katalog</button>
            </nav>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="flex-1 w-full">
        @if(session('error'))
            <div class="max-w-4xl mx-auto px-4 mt-24 mb-4">
                <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 shadow-sm flex items-start gap-3 text-rose-900">
                    <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div class="text-xs sm:text-sm">
                        <strong class="font-bold">Terjadi Kendala:</strong> {{ session('error') }}
                    </div>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="mt-auto border-t border-slate-200/80 bg-white py-6 text-xs text-slate-600">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="flex flex-col sm:flex-row items-center gap-2 sm:gap-3 text-center sm:text-left font-medium">
                <span>Achmad Apanza (G1A024015)</span>
                <span class="hidden sm:inline text-slate-300">|</span>
                <span>Atikah Putri Utami (G1A024027)</span>
                <span class="hidden sm:inline text-slate-300">|</span>
                <span>Agief Vemas Afrivanzah (G1A024037)</span>
            </div>
            <p class="text-[11px] text-slate-400">© {{ date('Y') }} Banana Classification — Proyek Capstone.</p>
        </div>
    </footer>

    <!-- Modal 5 Varietas Pisang (Modern Bento Style) -->
    <div id="catalogModal" role="dialog" aria-modal="true" aria-labelledby="catalogTitle" class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-3xl max-w-4xl w-full max-h-[88vh] overflow-hidden shadow-2xl border border-slate-100 flex flex-col animate-in fade-in zoom-in duration-200">
            
            <div class="p-6 sm:p-8 bg-gradient-to-r from-skybrand-600 to-skybrand-500 text-white flex items-center justify-between">
                <div>
                    <span class="inline-block px-3 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-widest bg-white/20 backdrop-blur-xs mb-2">
                        Dataset BananaID · 5 Kultivar
                    </span>
                    <h3 id="catalogTitle" class="text-2xl font-extrabold tracking-tight">Katalog 5 Varietas Pisang</h3>
                    <p class="text-xs text-skybrand-100 mt-1">Foto dipotong dari <a class="underline" href="https://doi.org/10.17632/h6n5srjjyw.1">BananaID</a>, Mutrofin dkk. (2025), <a class="underline" href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>.</p>
                </div>
                <button type="button" aria-label="Tutup katalog" onclick="closeCatalogModal()" class="w-9 h-9 rounded-full bg-white/20 hover:bg-white/30 text-white flex items-center justify-center transition">
                    ✕
                </button>
            </div>

            <div class="p-6 sm:p-8 overflow-y-auto space-y-4">
                @php
                    $cultivarsList = [
                        ['photo' => 'ambon', 'name' => 'Pisang Ambon', 'tag' => 'Musa acuminata (AAA)', 'desc' => 'Varietas Ambon Lumut: buah memanjang melengkung dengan kulit hijau-kuning yang mulus walau sudah matang, aroma wangi semerbak. Primadona pisang meja.'],
                        ['photo' => 'cavendish', 'name' => 'Pisang Cavendish', 'tag' => 'Musa acuminata (AAA)', 'desc' => 'Kultivar ekspor internasional. Bentuk rapi seragam, kulit mulus tebal, rasa manis lembut digemari pasar modern.'],
                        ['photo' => 'saba', 'name' => 'Pisang Kepok', 'tag' => 'M. acuminata × balbisiana (ABB)', 'desc' => 'Tercatat sebagai Pisang Saba di BananaID. Penampang buah bersegi pipih, kulit tebal. Sangat tahan panas, primadona pisang goreng dan kukus.'],
                        ['photo' => 'mas', 'name' => 'Pisang Mas', 'tag' => 'Musa acuminata (AA)', 'desc' => 'Ukuran mungil imut dengan kulit sangat tipis kuning emas berkilau. Rasa manis legit dengan aroma harum khas.'],
                        ['photo' => 'raja', 'name' => 'Pisang Raja', 'tag' => 'M. acuminata × balbisiana (AAB)', 'desc' => 'Bentuk buah gemuk melengkung, kulit tebal kuning kejinggaan. Daging oranye manis pekat, primadona sajian adat.'],
                    ];
                @endphp

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                    @foreach($cultivarsList as $c)
                        <div class="p-4 rounded-2xl border border-slate-200/90 bg-slate-50/60 hover:bg-white hover:shadow-md hover:border-skybrand-400 transition-all space-y-1.5">
                            <img class="catalog-photo" src="{{ asset('images/bananaid/'.$c['photo'].'.webp') }}" alt="" width="384" height="171">
                            <div class="flex items-center justify-between">
                                <h4 class="font-extrabold text-sm text-slate-900">{{ $c['name'] }}</h4>
                                <span class="w-2 h-2 rounded-full bg-electric-500"></span>
                            </div>
                            <span class="inline-block text-[10px] font-bold text-skybrand-600 bg-skybrand-50 px-2 py-0.5 rounded-full border border-skybrand-100">{{ $c['tag'] }}</span>
                            <p class="text-xs text-slate-600 leading-relaxed">{{ $c['desc'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="p-4 sm:p-6 bg-slate-50 border-t border-slate-100 flex items-center justify-end">
                <button type="button" onclick="closeCatalogModal()" class="px-6 py-2.5 rounded-full bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition">
                    Tutup Katalog
                </button>
            </div>
        </div>
    </div>

    <!-- Loading Modal Overlay -->
    <div id="loadingOverlay" class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-md flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-3xl p-8 max-w-sm w-full shadow-2xl border border-slate-100 text-center space-y-5 animate-in fade-in zoom-in duration-200">
            <div class="relative w-20 h-20 mx-auto">
                <div class="absolute inset-0 rounded-full border-4 border-skybrand-200 animate-ping opacity-30"></div>
                <div class="w-20 h-20 rounded-full border-4 border-skybrand-600 border-t-electric-500 animate-spin"></div>
                <div class="absolute inset-0 flex items-center justify-center text-2xl font-bold text-skybrand-600">
                    🍌
                </div>
            </div>

            <div class="space-y-1.5">
                <h3 class="text-lg font-black text-slate-900 tracking-tight">Menganalisis Sampel...</h3>
                <p id="loadingStatusText" class="text-xs text-slate-500 h-5 transition-all">
                    Tahap 1: Praperlakuan Citra Digital...
                </p>
            </div>

            <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                <div id="loadingProgressBar" class="h-full bg-gradient-to-r from-skybrand-500 to-electric-500 rounded-full transition-all duration-300 w-1/4"></div>
            </div>
        </div>
    </div>

    <script>
        const catalog = document.getElementById('catalogModal');
        let opener;
        function openCatalogModal() {
            opener = document.activeElement;
            catalog.classList.remove('hidden');
            document.body.classList.add('catalog-open');
            catalog.querySelector('button').focus();
        }
        function closeCatalogModal() {
            catalog.classList.add('hidden');
            document.body.classList.remove('catalog-open');
            opener?.focus();
        }
        catalog.addEventListener('click', event => {
            if (event.target === catalog) closeCatalogModal();
        });
        catalog.addEventListener('keydown', event => {
            if (event.key === 'Escape') closeCatalogModal();
            if (event.key !== 'Tab') return;
            const controls = catalog.querySelectorAll('button, a[href]');
            const first = controls[0], last = controls[controls.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
