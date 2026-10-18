<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Banana Classification - Sistem Klasifikasi Varietas Pisang')</title>
    
    <!-- Google Fonts: Plus Jakarta Sans -->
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
                        electric: {
                            300: '#fdf4c7',
                            400: '#F5DB69',
                            500: '#F5DB69',
                            600: '#e5c64a',
                        },
                        skybrand: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            400: '#38bdf8',
                            500: '#0ea5e9',
                            600: '#0284c7',
                            700: '#0369a1',
                            900: '#0c4a6e',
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
        .sky-hero-bg {
            background-color: #0284c7;
            background-image: 
                radial-gradient(ellipse at 20% 15%, rgba(255, 255, 255, 0.4) 0%, transparent 45%),
                radial-gradient(ellipse at 85% 30%, rgba(255, 255, 255, 0.45) 0%, transparent 50%),
                radial-gradient(ellipse at 40% 70%, rgba(255, 255, 255, 0.35) 0%, transparent 55%),
                linear-gradient(180deg, #0369a1 0%, #0284c7 25%, #0ea5e9 55%, #38bdf8 80%, #f8fafc 100%) !important;
        }
        .no-scrollbar::-webkit-scrollbar {
            display: none;
            width: 0;
            height: 0;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        @keyframes float-banana-slow {
            0%, 100% {
                transform: translateY(0px) rotate(var(--rot, 0deg));
            }
            50% {
                transform: translateY(-16px) rotate(calc(var(--rot, 0deg) + 6deg));
            }
        }
        @keyframes float-banana-reverse {
            0%, 100% {
                transform: translateY(0px) rotate(var(--rot, 0deg));
            }
            50% {
                transform: translateY(14px) rotate(calc(var(--rot, 0deg) - 6deg));
            }
        }
        @keyframes float-banana-sway {
            0%, 100% {
                transform: translate(0px, 0px) rotate(var(--rot, 0deg));
            }
            50% {
                transform: translate(8px, -12px) rotate(calc(var(--rot, 0deg) + 8deg));
            }
        }

        .banana-float-1 {
            --rot: -20deg;
            animation: float-banana-slow 4s ease-in-out infinite;
        }
        .banana-float-2 {
            --rot: 30deg;
            animation: float-banana-reverse 4.8s ease-in-out infinite 0.5s;
        }
        .banana-float-3 {
            --rot: 15deg;
            animation: float-banana-sway 5.2s ease-in-out infinite 1s;
        }
        .banana-float-4 {
            --rot: -25deg;
            animation: float-banana-slow 4.5s ease-in-out infinite 1.5s;
        }
        .banana-float-5 {
            --rot: 40deg;
            animation: float-banana-sway 4.6s ease-in-out infinite 0.8s;
        }
        .banana-float-6 {
            --rot: -35deg;
            animation: float-banana-reverse 5.4s ease-in-out infinite 1.2s;
        }
    </style>

    @stack('styles')
</head>
<body class="flex flex-col min-h-full bg-slate-50 text-slate-800 antialiased selection:bg-electric-500 selection:text-slate-950">

    <!-- Header Navigation -->
    <header class="w-full z-40 transition-all duration-200 {{ request()->routeIs('home', 'classify.index') ? 'absolute top-0 left-0 text-white' : 'sticky top-0 bg-white/90 backdrop-blur-md border-b border-slate-200/80 text-slate-900 shadow-xs' }}">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                
                <!-- Logo & Brand -->
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 group">
                    <div class="w-9 h-9 rounded-full bg-electric-500 text-slate-950 flex items-center justify-center font-black text-lg shadow-sm group-hover:scale-105 transition-transform">
                        🍌
                    </div>
                    <span class="text-xl font-extrabold tracking-tight {{ request()->routeIs('home', 'classify.index') ? 'text-white' : 'text-slate-900' }}">
                        Banana <span class="{{ request()->routeIs('home', 'classify.index') ? 'text-electric-400' : 'text-skybrand-600' }}">Classification</span>
                    </span>
                </a>

                <!-- Centered Navigation Links -->
                <nav class="hidden md:flex items-center gap-8 text-xs font-semibold tracking-wider uppercase">
                    <a href="{{ route('home') }}" 
                       class="{{ request()->routeIs('home', 'classify.index') ? 'text-white hover:text-electric-300' : 'text-slate-600 hover:text-skybrand-600' }} transition-colors">
                        Uji Sampel
                    </a>
                    <a href="{{ route('history') }}" 
                       class="{{ request()->routeIs('history', 'classification.show') ? (request()->routeIs('home') ? 'text-white' : 'text-skybrand-600 font-bold') : (request()->routeIs('home') ? 'text-white/80 hover:text-white' : 'text-slate-600 hover:text-skybrand-600') }} transition-colors">
                        Riwayat
                    </a>
                    <button type="button" onclick="openCatalogModal()" 
                            class="{{ request()->routeIs('home', 'classify.index') ? 'text-white/80 hover:text-white' : 'text-slate-600 hover:text-skybrand-600' }} transition-colors">
                        12 Varietas
                    </button>
                </nav>

                <!-- Right Action Button: Signature Electric Lime Pill -->
                <div class="flex items-center gap-3">
                    <a href="{{ route('home') }}" 
                       class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full text-xs font-extrabold bg-electric-500 hover:bg-electric-400 text-slate-950 transition-all hover:scale-105 shadow-sm active:scale-95 uppercase tracking-wider">
                        <span>Uji Sekarang</span>
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M17 7H7M17 7V17"/>
                        </svg>
                    </a>
                </div>

            </div>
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
                <span>Achmad Apanza (G1A024007)</span>
                <span class="hidden sm:inline text-slate-300">|</span>
                <span>Atikah Putri Utami (G1A024027)</span>
                <span class="hidden sm:inline text-slate-300">|</span>
                <span>Agief Vemas a (G1A024037)</span>
            </div>
            <p class="text-[11px] text-slate-400">© {{ date('Y') }} Banana Classification — Proyek Capstone.</p>
        </div>
    </footer>

    <!-- Modal 12 Varietas Pisang (Modern Bento Style) -->
    <div id="catalogModal" class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-3xl max-w-4xl w-full max-h-[88vh] overflow-hidden shadow-2xl border border-slate-100 flex flex-col animate-in fade-in zoom-in duration-200">
            
            <div class="p-6 sm:p-8 bg-gradient-to-r from-skybrand-600 to-skybrand-500 text-white flex items-center justify-between">
                <div>
                    <span class="inline-block px-3 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-widest bg-white/20 backdrop-blur-xs mb-2">
                        Dataset Resmi 12 Kultivar
                    </span>
                    <h3 class="text-2xl font-extrabold tracking-tight">Katalog 12 Varietas Pisang Nasional</h3>
                    <p class="text-xs text-skybrand-100 mt-1">Spesies budidaya unggulan Indonesia berbasis taksonomi genom Musa</p>
                </div>
                <button type="button" onclick="closeCatalogModal()" class="w-9 h-9 rounded-full bg-white/20 hover:bg-white/30 text-white flex items-center justify-center transition">
                    ✕
                </button>
            </div>

            <div class="p-6 sm:p-8 overflow-y-auto space-y-4">
                @php
                    $cultivarsList = [
                        ['name' => 'Pisang Ambon', 'tag' => 'Musa acuminata (AAA)', 'desc' => 'Buah memanjang melengkung, kulit mulus hijau-kuning saat matang dengan aroma wangi semerbak. Primadona pisang meja.'],
                        ['name' => 'Pisang Barangan', 'tag' => 'Musa acuminata (AAA)', 'desc' => 'Kulit kuning bertutul cokelat halus khas, daging buah pulen bertekstur kering dengan rasa manis gurih.'],
                        ['name' => 'Pisang Cavendish', 'tag' => 'Musa acuminata (AAA)', 'desc' => 'Kultivar ekspor internasional. Bentuk rapi seragam, kulit mulus tebal, rasa manis lembut digemari pasar modern.'],
                        ['name' => 'Pisang Genderuwo', 'tag' => 'Musa acuminata (AA)', 'desc' => 'Kultivar endemik langka berpigmen antosianin tinggi sehingga kulit buah berwarna merah marun kehitaman.'],
                        ['name' => 'Pisang Java Ice Cream', 'tag' => 'M. acuminata × balbisiana (ABB)', 'desc' => 'Dikenal sebagai Blue Java. Berselimut lilin keperakan saat muda dengan sensasi rasa manis creamy mirip vanila.'],
                        ['name' => 'Pisang Kepok', 'tag' => 'Musa balbisiana (BBB / ABB)', 'desc' => 'Penampang buah bersegi empat pipih, kulit tebal kuning cerah. Sangat tahan panas, primadona pisang goreng dan kukus.'],
                        ['name' => 'Pisang Mas', 'tag' => 'Musa acuminata (AA)', 'desc' => 'Ukuran mungil imut dengan kulit sangat tipis kuning emas berkilau. Rasa manis legit dengan aroma harum khas.'],
                        ['name' => 'Pisang Nangka', 'tag' => 'M. acuminata × balbisiana (AAB)', 'desc' => 'Kulit buah tetap hijau tebal meski sudah matang. Memiliki aroma harum tajam seperti buah nangka dengan rasa manis-asam segar.'],
                        ['name' => 'Pisang Raja', 'tag' => 'M. acuminata × balbisiana (AAB)', 'desc' => 'Bentuk buah gemuk melengkung, kulit tebal kuning kejinggaan. Daging oranye manis pekat, primadona sajian adat.'],
                        ['name' => 'Pisang Susu', 'tag' => 'Musa acuminata (AAA)', 'desc' => 'Ukuran kecil-sedang berkulit tipis dengan bintik halus cokelat. Tekstur sangat lembut dan rasa manis gurih ramah anak.'],
                        ['name' => 'Pisang Tanduk', 'tag' => 'M. acuminata × balbisiana (AAB)', 'desc' => 'Ukuran jumbo melengkung panjang seperti tanduk (hingga 35 cm). Khusus untuk olahan goreng, rebus, atau keripik.'],
                        ['name' => 'Pisang Uli', 'tag' => 'Musa acuminata (AAB)', 'desc' => 'Ukuran sedang lurus dengan rasa manis legit pulen. Sangat disukai pedagang pisang goreng dan olahan tepung.'],
                    ];
                @endphp

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                    @foreach($cultivarsList as $c)
                        <div class="p-4 rounded-2xl border border-slate-200/90 bg-slate-50/60 hover:bg-white hover:shadow-md hover:border-skybrand-400 transition-all space-y-1.5">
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
        function openCatalogModal() {
            document.getElementById('catalogModal').classList.remove('hidden');
        }
        function closeCatalogModal() {
            document.getElementById('catalogModal').classList.add('hidden');
        }
    </script>
    @stack('scripts')
</body>
</html>
