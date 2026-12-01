@extends('layouts.app')

@section('title', 'Hasil Analisis - ' . $classification->cultivar_name . ' - Banana Classification')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-8">

    <!-- Top Action Bar & Breadcrumbs -->
    <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-slate-200">
        <div>
            <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-skybrand-600 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Uji Sampel</span>
            </a>
            <div class="flex items-center gap-3 mt-1.5">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Laporan Hasil Klasifikasi Pisang
                </h1>
                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                    ID #{{ str_pad($classification->id, 4, '0', STR_PAD_LEFT) }}
                </span>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" onclick="window.print()" 
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold border border-slate-200 shadow-xs transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                <span>Cetak / PDF</span>
            </button>
            <a href="{{ route('history') }}" 
               class="inline-flex items-center gap-1.5 px-5 py-2 rounded-full bg-slate-950 text-white text-xs font-bold hover:bg-slate-800 transition shadow-xs">
                <span>Rekap Riwayat</span>
            </a>
        </div>
    </div>

    @php
        $isNonBanana = $classification->cultivar_name === 'Bukan Buah Pisang';
        $lab = is_array($classification->cie_lab_data) ? $classification->cie_lab_data : (json_decode($classification->cie_lab_data ?? '[]', true) ?: []);
        $stages = $pipeline_stages ?? ($lab['pipeline_stages'] ?? []);
        $info = $cultivar_info ?? ($lab['cultivar_info'] ?? []);
        $imageWarning = $image_warning ?? ($lab['image_warning'] ?? null);
        $prepStage = collect($stages)->firstWhere('step', 1);
        $lVal = floatval($lab['L'] ?? 0);
        $aVal = floatval($lab['a'] ?? 0);
        $bVal = floatval($lab['b'] ?? 0);
        
        // Approximate Lab to RGB
        $y = ($lVal + 16) / 116;
        $x = $aVal / 500 + $y;
        $z = $y - $bVal / 200;
        $x = 0.95047 * (($x ** 3 > 0.008856) ? $x ** 3 : ($x - 16/116) / 7.787);
        $y = 1.00000 * (($y ** 3 > 0.008856) ? $y ** 3 : ($y - 16/116) / 7.787);
        $z = 1.08883 * (($z ** 3 > 0.008856) ? $z ** 3 : ($z - 16/116) / 7.787);
        $r = max(0, min(255, round((3.2406 * $x - 1.5372 * $y - 0.4986 * $z) * 255)));
        $g = max(0, min(255, round((-0.9689 * $x + 1.8758 * $y + 0.0415 * $z) * 255)));
        $b = max(0, min(255, round((0.0557 * $x - 0.2040 * $y + 1.0570 * $z) * 255)));
        $swatchHex = sprintf("#%02x%02x%02x", $r, $g, $b);
    @endphp

    @if(!empty($imageWarning))
        <div id="edgeClippingWarning" role="alert" class="rounded-2xl bg-amber-50 border border-amber-300 p-4 shadow-sm flex items-start gap-3 text-amber-950">
            <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <div class="text-xs sm:text-sm space-y-0.5">
                <strong class="font-bold text-amber-900 block">Peringatan Framing Gambar</strong>
                <p>{{ $imageWarning }}</p>
            </div>
        </div>
    @endif

    @if($isNonBanana)
        <!-- ================= NON-BANANA DETECTED VIEW ================= -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-5 bg-white rounded-3xl p-6 shadow-sm border border-rose-200 space-y-4">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Citra Sampel Diuji</span>
                <div class="banana-square-frame-light relative rounded-2xl border border-rose-200 max-w-xs mx-auto">
                    <img src="{{ asset('storage/' . $classification->image_path) }}" alt="Sampel Non-Pisang" class="w-full h-full object-contain">
                    <div class="absolute inset-0 bg-rose-950/20 flex items-center justify-center pointer-events-none">
                        <span class="px-4 py-2 rounded-full bg-rose-600 text-white font-bold text-xs uppercase tracking-wider shadow-lg">
                            🚫 Objek Ditolak (Non-Banana)
                        </span>
                    </div>
                </div>
                <div class="text-xs text-slate-500 flex items-center justify-between pt-2 border-t border-slate-100">
                    <span>Waktu Pengujian:</span>
                    <strong class="font-semibold">{{ $classification->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? 'Baru Saja' }} WIB</strong>
                </div>
            </div>

            <div class="lg:col-span-7 bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-rose-200 space-y-5">
                <div class="space-y-1">
                    <span class="inline-block px-3 py-1 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800">
                        Out-of-Distribution (OOD)
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                        Bukan Buah Pisang
                    </h2>
                    <p class="text-xs text-slate-500">Citra tidak sesuai dengan distribusi spektrum dan morfologi 5 varietas pisang.</p>
                </div>

                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-100 space-y-1.5">
                    <strong class="text-xs font-bold text-rose-900 uppercase block">Alasan Penolakan Sistem:</strong>
                    <p class="text-xs text-rose-800 leading-relaxed">
                        {{ $rejection_reason ?? $classification->recommendation ?? 'Citra tidak memenuhi kriteria bentuk memanjang atau spektrum pigmen klorofil/karotenoid khas buah pisang.' }}
                    </p>
                </div>

                <div class="space-y-2 pt-2 border-t border-slate-100">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Kuantisasi Spektrum Terukur (CIE L*a*b*)</span>
                    <div class="grid grid-cols-3 gap-3">
                        <div class="p-3.5 rounded-2xl bg-slate-50 text-center border border-slate-200/80">
                            <span class="text-[10px] text-slate-400 font-semibold block uppercase">Lightness (L*)</span>
                            <span class="text-lg font-black text-slate-800 font-mono">{{ $lab['L'] ?? '-' }}</span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-50 text-center border border-slate-200/80">
                            <span class="text-[10px] text-slate-400 font-semibold block uppercase">a* (Hijau/Merah)</span>
                            <span class="text-lg font-black text-slate-800 font-mono">{{ $lab['a'] ?? '-' }}</span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-50 text-center border border-slate-200/80">
                            <span class="text-[10px] text-slate-400 font-semibold block uppercase">b* (Kuning)</span>
                            <span class="text-lg font-black text-slate-800 font-mono">{{ $lab['b'] ?? '-' }}</span>
                        </div>
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-slate-50 text-xs text-slate-600 space-y-1.5">
                    <strong class="text-slate-800 block font-bold">Panduan Pengambilan Gambar:</strong>
                    <ul class="list-disc list-inside space-y-1 text-xs text-slate-500">
                        <li>Pastikan objek foto adalah 1-2 buah pisang tunggal atau sisir pisang utuh.</li>
                        <li>Gunakan latar belakang bersih dan pencahayaan yang cukup.</li>
                        <li>Hindari sudut yang terlalu jauh atau terpotong.</li>
                    </ul>
                </div>
            </div>
        </div>

    @else
        <!-- ================= VALID BANANA IDENTIFICATION VIEW ================= -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- Left: Specimen Photo Card (5 Cols) -->
            <div class="lg:col-span-5 bg-white rounded-3xl p-6 shadow-sm border border-slate-200/80 flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Citra Sampel & Hasil Preprocessing</span>

                    @if($prepStage && !empty($prepStage['image']))
                        <div class="specimen-thumb-pair">
                            <div class="space-y-1.5">
                                <div class="banana-square-frame-light rounded-2xl border border-slate-200">
                                    <img src="{{ asset('storage/' . $classification->image_path) }}"
                                         alt="Citra Asli Spesimen"
                                         class="w-full h-full object-contain">
                                </div>
                                <span class="text-[11px] font-semibold text-slate-500 block text-center">Citra Asli</span>
                            </div>
                            <div class="space-y-1.5">
                                <div class="banana-square-frame rounded-2xl border border-slate-200">
                                    <img src="{{ asset('storage/' . $prepStage['image']) }}"
                                         alt="Hasil Preprocessing 224×224"
                                         class="w-full h-full object-contain">
                                </div>
                                <span class="text-[11px] font-semibold text-skybrand-700 block text-center">Preprocessing 224×224</span>
                            </div>
                        </div>
                    @else
                        <div class="banana-square-frame-light rounded-2xl border border-slate-200 max-w-xs mx-auto">
                            <img src="{{ asset('storage/' . $classification->image_path) }}" 
                                 alt="Citra Spesimen" 
                                 class="w-full h-full object-contain">
                        </div>
                    @endif

                    <div class="bg-slate-50 border border-slate-200/80 px-3 py-2 rounded-xl text-xs flex items-center justify-between text-slate-600">
                        <span>Waktu Uji:</span>
                        <strong class="font-semibold text-slate-900">{{ $classification->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? 'Baru Saja' }} WIB</strong>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <span>Arsitektur: <strong class="text-slate-800">ResNet-50</strong></span>
                    <span>Spektrometri: <strong class="text-slate-800">CIE L*a*b*</strong></span>
                </div>
            </div>

            <!-- Right: Identification Dossier (7 Cols) -->
            <div class="lg:col-span-7 bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-slate-200/80 space-y-5">
                
                @php
                    $topConf = !empty($top3_cultivars) ? ($top3_cultivars[0]['confidence'] ?? 0) : (($classification->confidence_score ?? 0) * 100);
                    $isHighConf = $topConf >= 60;
                    $isModerateConf = $topConf >= 40 && $topConf < 60;
                    $isLowConf = $topConf < 40;
                @endphp

                <div class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Hasil Klasifikasi Varietas</span>
                        
                        @if($isHighConf)
                            <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-black bg-electric-500 text-slate-950 shadow-xs">
                                <span class="w-2 h-2 rounded-full bg-slate-950 animate-pulse"></span>
                                <span>TERIDENTIFIKASI TINGGI ({{ number_format($topConf, 1) }}%)</span>
                            </span>
                        @elseif($isModerateConf)
                            <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-bold bg-sky-100 text-sky-800">
                                <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                                <span>TERIDENTIFIKASI ({{ number_format($topConf, 1) }}%)</span>
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                                <span class="w-2 h-2 rounded-full bg-amber-500 animate-ping"></span>
                                <span>KEYAKINAN AMBIGU ({{ number_format($topConf, 1) }}%)</span>
                            </span>
                        @endif
                    </div>

                    <div>
                        <span class="text-xs font-semibold {{ $isLowConf ? 'text-amber-700' : 'text-skybrand-600' }} block">
                            {{ $isLowConf ? 'Kandidat Teratas (Saran: Ambil foto 1-2 buah pisang lebih dekat):' : 'Prediksi varietas' }}
                        </span>
                        <h2 class="text-3xl sm:text-4xl font-black text-slate-900 tracking-tight mt-0.5">
                            {{ $classification->cultivar_name }}
                        </h2>
                    </div>

                    <!-- Dynamic Scientific Assessment -->
                    @if($isHighConf)
                        <div class="p-3.5 rounded-2xl bg-skybrand-50 border border-skybrand-100 text-xs text-skybrand-900 leading-relaxed flex items-start gap-2.5">
                            <span class="text-base leading-none mt-0.5">🔬</span>
                            <p>
                                <strong>Hasil Valid:</strong> Karakteristik morfologi dan kromatografi citra cocok secara dominan dengan profil <strong>{{ $classification->cultivar_name }}</strong>.
                            </p>
                        </div>
                    @elseif($isModerateConf)
                        <div class="p-3.5 rounded-2xl bg-sky-50 border border-sky-100 text-xs text-sky-900 leading-relaxed flex items-start gap-2.5">
                            <span class="text-base leading-none mt-0.5">ℹ️</span>
                            <p>
                                <strong>Kesesuaian Cukup:</strong> Fitur morfologi paling mendekati varietas <strong>{{ $classification->cultivar_name }}</strong>.
                            </p>
                        </div>
                    @else
                        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-950 space-y-1">
                            <strong class="font-bold text-amber-900 block">⚠️ Keyakinan Ambigu ({{ number_format($topConf, 1) }}%):</strong>
                            <p class="leading-relaxed">
                                Probabilitas kandidat terbagi tipis karena foto menampilkan satu tandan penuh atau jarak terlalu jauh. Disarankan memfoto <strong>1–2 buah pisang dari jarak lebih dekat (close-up)</strong> agar kontur rusuk buah terdeteksi optimal.
                            </p>
                        </div>
                    @endif
                </div>

                <!-- Probability Distribution -->
                @if(!empty($top3_cultivars) && count($top3_cultivars) > 1)
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2.5">
                    <span class="text-xs font-bold text-slate-600 uppercase tracking-wider block">Distribusi Probabilitas Kandidat</span>
                    <div class="space-y-2">
                        @foreach($top3_cultivars as $candidate)
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-800 w-36 truncate">{{ $candidate['name'] }}</span>
                                <div class="flex-1 mx-3 bg-slate-200 h-2 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full {{ $loop->first ? 'bg-electric-500' : 'bg-skybrand-500' }}" style="width: {{ $candidate['confidence'] }}%"></div>
                                </div>
                                <span class="font-bold text-slate-900 font-mono w-14 text-right">{{ $candidate['confidence'] }}%</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- CIE L*a*b* Color Metrics Grid with Swatch -->
                <div class="space-y-2 pt-3 border-t border-slate-100">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Ruang Warna CIE L*a*b*</span>
                        <span class="text-[10px] font-bold text-skybrand-600 bg-skybrand-50 px-2 py-0.5 rounded-full">Standar ISO</span>
                    </div>

                    <div class="grid grid-cols-4 gap-2.5">
                        <div class="p-2.5 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col items-center justify-center text-center">
                            <span class="text-[9px] text-slate-400 font-semibold block mb-1">Swatch</span>
                            <div class="w-8 h-8 rounded-xl border border-slate-300 shadow-inner" style="background-color: {{ $swatchHex }}"></div>
                            <span class="text-[9px] text-slate-500 mt-1 uppercase font-mono">{{ $swatchHex }}</span>
                        </div>

                        <div class="p-2.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-center">
                            <span class="text-[10px] text-slate-400 font-semibold block">Lightness (L*)</span>
                            <span class="text-base font-black text-slate-900 font-mono">{{ $lab['L'] ?? '-' }}</span>
                            <span class="text-[9px] text-slate-400 block mt-0.5">Kecerahan</span>
                        </div>

                        <div class="p-2.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-center">
                            <span class="text-[10px] text-slate-400 font-semibold block">a* (Hijau/Merah)</span>
                            <span class="text-base font-black text-emerald-600 font-mono">{{ $lab['a'] ?? '-' }}</span>
                            <span class="text-[9px] text-slate-400 block mt-0.5">{{ ($lab['a'] ?? 0) < 0 ? 'Indeks Hijau' : 'Indeks Merah' }}</span>
                        </div>

                        <div class="p-2.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-center">
                            <span class="text-[10px] text-slate-400 font-semibold block">b* (Kuning)</span>
                            <span class="text-base font-black text-amber-600 font-mono">{{ $lab['b'] ?? '-' }}</span>
                            <span class="text-[9px] text-slate-400 block mt-0.5">Pigmen Kuning</span>
                        </div>
                    </div>
                </div>

            </div>

        </div>

        <!-- ================= 4 TAHAPAN CITRA DIGITAL (PCD) ================= -->
        @if(!empty($stages) && count($stages) > 0)
        <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-slate-200/80 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <span class="inline-block px-3 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-widest bg-skybrand-100 text-skybrand-700 mb-1">
                        PIPELINE OPENCV
                    </span>
                    <h3 class="text-xl font-extrabold text-slate-900 tracking-tight">
                        Visualisasi 4 Tahapan Pengolahan Citra Digital
                    </h3>
                    <p class="text-xs text-slate-500">Transformasi matriks citra proporsional 224×224 hingga inferensi ResNet-50</p>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700">
                    4 Tahap Selesai
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($stages as $stageItem)
                    <div class="rounded-2xl border border-slate-200/90 bg-slate-50/50 overflow-hidden flex flex-col justify-between hover:shadow-md hover:border-skybrand-400 transition-all group">
                        <div>
                            <div class="banana-square-frame relative border-b border-slate-200">
                                <img src="{{ asset('storage/' . $stageItem['image']) }}" 
                                     alt="{{ $stageItem['title'] }}" 
                                     class="w-full h-full object-contain">
                                <div class="absolute top-2 left-2 px-2.5 py-1 rounded-full bg-slate-950/80 backdrop-blur-xs text-white text-[10px] font-bold">
                                    Tahap {{ $stageItem['step'] ?? $loop->iteration }}/4
                                </div>
                            </div>

                            <div class="p-4 space-y-1">
                                <h4 class="font-extrabold text-xs text-slate-900 leading-snug">
                                    {{ $stageItem['title'] }}
                                </h4>
                                <span class="text-[10px] font-bold text-skybrand-600 block">
                                    {{ $stageItem['subtitle'] ?? '' }}
                                </span>
                                <p class="text-[11px] text-slate-500 leading-relaxed">
                                    {{ $stageItem['desc'] ?? '' }}
                                </p>
                            </div>
                        </div>

                        <div class="px-4 py-2 bg-white border-t border-slate-100 text-[10px] font-medium text-slate-400 flex items-center justify-between">
                            <span>OpenCV</span>
                            <span class="text-emerald-600 font-bold">✓ Selesai</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        <!-- ================= KARAKTERISTIK KULTIVAR BENTO CARDS ================= -->
        <div class="space-y-4">
            <h3 class="text-xl font-extrabold text-slate-900 tracking-tight">Profil & Spesifikasi: {{ $classification->cultivar_name }}</h3>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs space-y-2">
                    <span class="text-lg">🏷️</span>
                    <h4 class="font-extrabold text-xs text-slate-900 uppercase">Kategori Komoditas</h4>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        {{ $info['kategori'] ?? 'Varietas Kultivar Pisang Budidaya Nasional' }}
                    </p>
                </div>

                <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs space-y-2">
                    <span class="text-lg">🔍</span>
                    <h4 class="font-extrabold text-xs text-slate-900 uppercase">Morfologi & Rusuk</h4>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        {{ $info['ciri'] ?? 'Morfologi buah memiliki sudut rusuk, kelengkungan khas, serta ketebalan kulit spesifik lokal.' }}
                    </p>
                </div>

                <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs space-y-2">
                    <span class="text-lg">🍳</span>
                    <h4 class="font-extrabold text-xs text-slate-900 uppercase">Pemanfaatan Kuliner</h4>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        {{ $info['kuliner'] ?? 'Sangat cocok untuk buah meja segar maupun aneka bahan baku olahan pangan bernilai tinggi.' }}
                    </p>
                </div>

                <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs space-y-2">
                    <span class="text-lg">💪</span>
                    <h4 class="font-extrabold text-xs text-slate-900 uppercase">Kandungan Nutrisi</h4>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        {{ $info['nutrisi'] ?? 'Mengandung kalium elektrolit tinggi, vitamin B kompleks, serta serat pangan alami yang ramah pencernaan.' }}
                    </p>
                </div>
            </div>
        </div>

    @endif

    <!-- Bottom Actions Strip -->
    <div class="text-center pt-4 pb-8">
        <a href="{{ route('home') }}" 
           class="inline-flex items-center gap-2 px-8 py-3.5 rounded-full bg-electric-500 hover:bg-electric-400 text-slate-950 font-extrabold text-xs sm:text-sm tracking-wider uppercase shadow-md hover:shadow-lg hover:scale-105 active:scale-95 transition-all">
            <span>+ Uji Sampel Pisang Lainnya</span>
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M17 7H7M17 7V17"/>
            </svg>
        </a>
    </div>

</div>
@endsection
