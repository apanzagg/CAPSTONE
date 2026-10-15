@extends('layouts.app')

@section('title', 'Hasil Analisis - ' . $classification->cultivar_name . ' - BanaScan AI')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <!-- Top Action Bar & Breadcrumbs -->
    <div class="flex flex-wrap items-center justify-between gap-4 pb-2">
        <div>
            <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-emerald-700 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Pengujian</span>
            </a>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">
                Laporan Hasil Klasifikasi Mutu
            </h1>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" onclick="window.print()" 
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold border border-slate-200/80 shadow-xs transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                <span>Cetak / PDF</span>
            </button>
            <a href="{{ route('history') }}" 
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-bold border border-emerald-200 transition">
                📋 Rekap Riwayat
            </a>
        </div>
    </div>

    @php
        $isNonBanana = ($classification->cultivar_name === 'Bukan Buah Pisang') || ($classification->ripeness_stage == 0);
        $lab = is_array($classification->cie_lab_data) ? $classification->cie_lab_data : (json_decode($classification->cie_lab_data ?? '[]', true) ?: []);
    @endphp

    @if($isNonBanana)
        <!-- ================= NON-BANANA / OOD DETECTED VIEW ================= -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Left Column: Image Sample Card (5 Cols) -->
            <div class="lg:col-span-5 bg-white rounded-3xl p-6 shadow-xl shadow-slate-200/60 border border-rose-100 flex flex-col justify-between space-y-4">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Citra Sampel Diuji</span>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200">
                            ID: #{{ str_pad($classification->id, 4, '0', STR_PAD_LEFT) }}
                        </span>
                    </div>
                    
                    <div class="relative rounded-2xl overflow-hidden border border-rose-200 group bg-slate-900 aspect-square">
                        <img src="{{ asset('storage/' . $classification->image_path) }}" 
                             alt="Citra Non-Pisang" 
                             class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-rose-950/20 flex items-center justify-center">
                            <div class="bg-rose-600/90 backdrop-blur-xs text-white px-3.5 py-1.5 rounded-full text-xs font-bold flex items-center gap-1.5 shadow-lg">
                                <span>🚫</span>
                                <span>Bukan Pisang</span>
                            </div>
                        </div>
                        <div class="absolute bottom-3 left-3 right-3 bg-slate-900/80 backdrop-blur-xs px-3 py-2 rounded-xl text-white text-[11px] flex items-center justify-between">
                            <span>Waktu Uji:</span>
                            <strong class="font-semibold">{{ $classification->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? 'Baru Saja' }} WIB</strong>
                        </div>
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <span>Filter: <strong>Morfologi & Gamut OOD</strong></span>
                    <span>Status: <strong class="text-rose-600">Ditolak Otomatis</strong></span>
                </div>
            </div>

            <!-- Right Column: Rejection & Explanation Card (7 Cols) -->
            <div class="lg:col-span-7 bg-white rounded-3xl p-6 sm:p-8 shadow-xl shadow-slate-200/60 border border-rose-100 space-y-5">
                
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold text-rose-500 uppercase tracking-wider">Hasil Verifikasi Objek AI</span>
                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-extrabold bg-rose-100 text-rose-800 border border-rose-200">
                            <span>Status: Non-Banana (OOD)</span>
                        </span>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="text-4xl">🚫</div>
                        <div>
                            <h2 class="text-2xl sm:text-3xl font-black text-rose-950 tracking-tight">
                                Bukan Buah Pisang
                            </h2>
                            <p class="text-xs text-slate-500 mt-0.5">Objek teridentifikasi di luar cakupan dataset 12 varietas pisang</p>
                        </div>
                    </div>
                </div>

                <!-- Rejection Explanation Alert Box -->
                <div class="p-4 rounded-2xl bg-rose-50/80 border border-rose-200/80 space-y-2">
                    <div class="flex items-center gap-2 text-rose-900 font-extrabold text-xs">
                        <span>⚠️</span>
                        <span>Alasan Penolakan Sistem:</span>
                    </div>
                    <p class="text-xs text-rose-900/90 leading-relaxed">
                        {{ $rejection_reason ?? $classification->recommendation ?? 'Citra tidak memenuhi kriteria bentuk memanjang, sudut kelengkungan, atau spektrum warna pigmen klorofil/karotenoid khas buah pisang.' }}
                    </p>
                </div>

                <!-- Evaluated Computer Vision Metrics -->
                <div class="space-y-3 pt-2 border-t border-slate-100">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Kuantisasi Ruang Warna Citra (CIE L*a*b*)</span>
                    <div class="grid grid-cols-3 gap-3">
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-center">
                            <span class="text-[11px] text-slate-400 block font-semibold">Lightness (L*)</span>
                            <span class="text-base font-extrabold text-slate-800 font-mono">{{ $lab['L'] ?? '-' }}</span>
                            <span class="text-[10px] text-slate-400 block mt-0.5">Kecerahan</span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-center">
                            <span class="text-[11px] text-slate-400 block font-semibold">a* (Green/Red)</span>
                            <span class="text-base font-extrabold text-slate-800 font-mono">{{ $lab['a'] ?? '-' }}</span>
                            <span class="text-[10px] text-slate-400 block mt-0.5">Kromatisitas Merah/Hijau</span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-center">
                            <span class="text-[11px] text-slate-400 block font-semibold">b* (Yellow)</span>
                            <span class="text-base font-extrabold text-slate-800 font-mono">{{ $lab['b'] ?? '-' }}</span>
                            <span class="text-[10px] text-slate-400 block mt-0.5">Kromatisitas Kuning/Biru</span>
                        </div>
                    </div>
                </div>

                <!-- Tips / Guidance for User -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs text-slate-600">
                    <strong class="text-slate-800 flex items-center gap-1.5">
                        <span>💡</span>
                        <span>Panduan Pengambilan Gambar yang Tepat:</span>
                    </strong>
                    <ul class="list-disc list-inside space-y-1 text-[11px] text-slate-600">
                        <li>Pastikan objek di dalam foto adalah buah pisang tunggal atau sisir pisang utuh.</li>
                        <li>Gunakan pencahayaan yang cukup dan hindari pantulan cahaya berlebih (glare).</li>
                        <li>Posisikan buah pisang di tengah frame agar kontur dan kelengkungannya terlihat jelas.</li>
                    </ul>
                </div>

            </div>
        </div>

    @else
        <!-- ================= VALID BANANA RESULTS VIEW ================= -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- Left Column: Image Sample Card (5 Cols) -->
            <div class="lg:col-span-5 bg-white rounded-3xl p-6 shadow-xl shadow-slate-200/60 border border-slate-100 flex flex-col justify-between space-y-4">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Citra Sampel Diuji</span>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-700 border border-slate-200">
                            ID: #{{ str_pad($classification->id, 4, '0', STR_PAD_LEFT) }}
                        </span>
                    </div>
                    
                    <div class="relative rounded-2xl overflow-hidden border border-slate-200 group bg-slate-900 aspect-square">
                        <img src="{{ asset('storage/' . $classification->image_path) }}" 
                             alt="Citra Sampel Pisang" 
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        <div class="absolute bottom-3 left-3 right-3 bg-slate-900/75 backdrop-blur-xs px-3 py-2 rounded-xl text-white text-[11px] flex items-center justify-between">
                            <span>Waktu Uji:</span>
                            <strong class="font-semibold">{{ $classification->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? 'Baru Saja' }} WIB</strong>
                        </div>
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <span>Ekstraksi: <strong>CIE L*a*b* Standard</strong></span>
                    <span>Arsitektur: <strong>ResNet50 Deep Learning</strong></span>
                </div>
            </div>

            <!-- Right Column: AI Analysis Card (7 Cols) -->
            <div class="lg:col-span-7 bg-white rounded-3xl p-6 sm:p-8 shadow-xl shadow-slate-200/60 border border-slate-100 space-y-5">
                
                <!-- Cultivar & Confidence Section -->
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Hasil Identifikasi Varietas</span>
                        
                        @php
                            $conf = ($classification->confidence_score ?? 0) * 100;
                            $confBadge = $conf >= 70 ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : ($conf >= 40 ? 'bg-amber-100 text-amber-800 border-amber-200' : 'bg-slate-100 text-slate-700 border-slate-200');
                        @endphp
                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-extrabold border {{ $confBadge }}">
                            <span>Akurasi: {{ number_format($conf, 1) }}%</span>
                        </span>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="text-3xl">🍌</div>
                        <div>
                            <h2 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                                {{ $classification->cultivar_name }}
                            </h2>
                        </div>
                    </div>

                    <!-- Confidence Progress Bar -->
                    <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden mt-2">
                        <div class="h-full rounded-full transition-all duration-500 {{ $conf >= 70 ? 'bg-emerald-500' : ($conf >= 40 ? 'bg-amber-500' : 'bg-slate-400') }}" 
                             style="width: {{ max(10, min(100, $conf)) }}%"></div>
                    </div>
                </div>

                <!-- Top-3 Alternative Probability Distribution (If available) -->
                @if(!empty($top3_cultivars) && count($top3_cultivars) > 1)
                <div class="p-3.5 rounded-2xl bg-slate-50/80 border border-slate-200/80 space-y-2">
                    <div class="flex items-center justify-between text-xs text-slate-500">
                        <span class="font-bold text-slate-700">Distribusi Probabilitas AI (Top-3):</span>
                        <span class="text-[10px]">Peringkat Kemungkinan</span>
                    </div>
                    <div class="space-y-1.5">
                        @foreach($top3_cultivars as $candidate)
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-700">{{ $candidate['name'] }}</span>
                                <div class="flex items-center gap-2">
                                    <div class="w-24 sm:w-32 bg-slate-200 h-2 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full bg-emerald-500" style="width: {{ $candidate['confidence'] }}%"></div>
                                    </div>
                                    <span class="font-mono font-bold text-slate-800 w-12 text-right">{{ $candidate['confidence'] }}%</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- Ripeness Visual Stage Timeline -->
                @php
                    $stage = $classification->ripeness_stage ?? 1;
                @endphp
                <div class="space-y-3 pt-3 border-t border-slate-100">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Tahap Kematangan</span>
                        <span class="text-xs font-extrabold text-amber-600 bg-amber-50 px-2.5 py-1 rounded-lg border border-amber-200">
                            Tahap {{ $stage }} dari 7
                        </span>
                    </div>

                    <!-- 4 Milestones Progression -->
                    <div class="grid grid-cols-4 gap-2 text-center text-xs">
                        <!-- Stage 1 -->
                        <div class="p-2.5 rounded-2xl border transition-all {{ $stage <= 2 ? 'bg-emerald-500 text-white font-bold border-emerald-600 shadow-sm ring-2 ring-emerald-300' : 'bg-slate-50 text-slate-500 border-slate-200' }}">
                            <span class="block text-base mb-0.5">🟢</span>
                            <span class="text-[11px] leading-tight block">Mentah</span>
                        </div>

                        <!-- Stage 3 -->
                        <div class="p-2.5 rounded-2xl border transition-all {{ ($stage >= 3 && $stage <= 4) ? 'bg-lime-500 text-white font-bold border-lime-600 shadow-sm ring-2 ring-lime-300' : 'bg-slate-50 text-slate-500 border-slate-200' }}">
                            <span class="block text-base mb-0.5">🟡</span>
                            <span class="text-[11px] leading-tight block">½ Matang</span>
                        </div>

                        <!-- Stage 5 -->
                        <div class="p-2.5 rounded-2xl border transition-all {{ ($stage >= 5 && $stage <= 6) ? 'bg-amber-500 text-white font-bold border-amber-600 shadow-sm ring-2 ring-amber-300' : 'bg-slate-50 text-slate-500 border-slate-200' }}">
                            <span class="block text-base mb-0.5">🍌</span>
                            <span class="text-[11px] leading-tight block">Matang</span>
                        </div>

                        <!-- Stage 7 -->
                        <div class="p-2.5 rounded-2xl border transition-all {{ $stage >= 7 ? 'bg-orange-600 text-white font-bold border-orange-700 shadow-sm ring-2 ring-orange-300' : 'bg-slate-50 text-slate-500 border-slate-200' }}">
                            <span class="block text-base mb-0.5">🟤</span>
                            <span class="text-[11px] leading-tight block">Terlalu Matang</span>
                        </div>
                    </div>
                </div>

                <!-- CIE Lab Color Metrics Grid -->
                <div class="space-y-3 pt-3 border-t border-slate-100">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Kuantisasi Ruang Warna CIE L*a*b*</span>
                    <div class="grid grid-cols-3 gap-3">
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-center">
                            <span class="text-[11px] text-slate-400 block font-semibold">Lightness (L*)</span>
                            <span class="text-base font-extrabold text-slate-800 font-mono">{{ $lab['L'] ?? '-' }}</span>
                            <span class="text-[10px] text-slate-400 block mt-0.5">Kecerahan</span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-center">
                            <span class="text-[11px] text-slate-400 block font-semibold">a* (Green/Red)</span>
                            <span class="text-base font-extrabold text-emerald-700 font-mono">{{ $lab['a'] ?? '-' }}</span>
                            <span class="text-[10px] text-slate-400 block mt-0.5">{{ ($lab['a'] ?? 0) < 0 ? 'Dominan Hijau' : 'Kuning/Merah' }}</span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-center">
                            <span class="text-[11px] text-slate-400 block font-semibold">b* (Yellow)</span>
                            <span class="text-base font-extrabold text-amber-700 font-mono">{{ $lab['b'] ?? '-' }}</span>
                            <span class="text-[10px] text-slate-400 block mt-0.5">Pigmen Kuning</span>
                        </div>
                    </div>
                </div>

            </div>

        </div>

        <!-- Instant Quality Warning Alert (Bab 2.1 Proposal) -->
        @if($stage >= 7)
            <div class="bg-amber-500/10 border-2 border-amber-500/30 rounded-3xl p-5 flex items-start gap-4">
                <div class="w-10 h-10 rounded-2xl bg-amber-500 text-white flex items-center justify-center font-bold text-xl shrink-0 shadow-sm">
                    ⚠️
                </div>
                <div class="space-y-1">
                    <h4 class="text-sm font-extrabold text-amber-950">Peringatan Mutu Instan: Fase Senesens Terdeteksi</h4>
                    <p class="text-xs text-amber-900/80 leading-relaxed">
                        Sampel pisang telah memasuki fase kematangan lewat/senesens dengan akumulasi gula puncak. Disarankan untuk segera mendistribusikan ke konsumen akhir atau dialihkan ke industri olahan pangan (kue, keripik, selai) dalam kurun <strong>&lt; 24 - 48 jam</strong> guna mencegah kerugian finansial akibat <em>food loss</em>.
                    </p>
                </div>
            </div>
        @elseif($stage <= 2)
            <div class="bg-emerald-500/10 border-2 border-emerald-500/30 rounded-3xl p-5 flex items-start gap-4">
                <div class="w-10 h-10 rounded-2xl bg-emerald-600 text-white flex items-center justify-center font-bold text-xl shrink-0 shadow-sm">
                    🚢
                </div>
                <div class="space-y-1">
                    <h4 class="text-sm font-extrabold text-emerald-950">Grade Logistik: Layak Ekspor / Pengiriman Jarak Jauh</h4>
                    <p class="text-xs text-emerald-900/80 leading-relaxed">
                        Kondisi matang hijau (<em>mature-green</em>) dengan respirasi rendah. Sangat ideal untuk rantai pasok antarpulau atau ekspor dengan daya tahan simpan <strong>14 - 21 hari</strong> pada pengaturan suhu terkendali.
                    </p>
                </div>
            </div>
        @endif

        <!-- Recommendation Banner & Temperature Logistics Card -->
        <div class="bg-gradient-to-r from-emerald-900 via-teal-900 to-slate-900 rounded-3xl p-6 sm:p-8 text-white shadow-xl space-y-5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-emerald-500/20 text-emerald-300 flex items-center justify-center font-bold text-xl border border-emerald-400/30">
                    💡
                </div>
                <div>
                    <h3 class="text-base sm:text-lg font-bold">Rekomendasi Penanganan Pascapanen & Logistik Suhu</h3>
                    <p class="text-xs text-emerald-200/70">Panduan standar perlakuan buah berdasarkan tingkat kematangan terdeteksi (SOP Pascapanen)</p>
                </div>
            </div>

            <p class="text-sm sm:text-base text-emerald-100/90 leading-relaxed pl-0 sm:pl-13">
                {{ $classification->recommendation ?: 'Simpan pada suhu ruang optimal (13°C - 20°C) dan hindari paparan sinar matahari langsung.' }}
            </p>

            <!-- Temperature Threshold Guidelines (Bab 2.1 Proposal) -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
                <div class="p-3.5 rounded-2xl bg-white/10 backdrop-blur-xs border border-white/10 space-y-1">
                    <div class="flex items-center gap-2 text-sky-300 font-bold text-xs">
                        <span>❄️ Batas Chilling</span>
                        <span class="ml-auto font-mono text-white text-[11px]">&lt; 13°C</span>
                    </div>
                    <p class="text-[11px] text-slate-300 leading-tight">
                        Hindari suhu &lt;13°C untuk mencegah <em>chilling injury</em> (kulit menghitam dan gagal matang).
                    </p>
                </div>

                <div class="p-3.5 rounded-2xl bg-emerald-500/20 backdrop-blur-xs border border-emerald-400/30 space-y-1">
                    <div class="flex items-center gap-2 text-emerald-300 font-bold text-xs">
                        <span>✅ Suhu Optimal</span>
                        <span class="ml-auto font-mono text-emerald-200 text-[11px]">13.5° - 16°C</span>
                    </div>
                    <p class="text-[11px] text-emerald-100/90 leading-tight">
                        Suhu penyimpanan transit terbaik dengan kelembapan 85% - 90% RH.
                    </p>
                </div>

                <div class="p-3.5 rounded-2xl bg-white/10 backdrop-blur-xs border border-white/10 space-y-1">
                    <div class="flex items-center gap-2 text-rose-300 font-bold text-xs">
                        <span>🔥 Batas Overheating</span>
                        <span class="ml-auto font-mono text-white text-[11px]">&gt; 24°C</span>
                    </div>
                    <p class="text-[11px] text-slate-300 leading-tight">
                        Hindari suhu &gt;24°C untuk mencegah <em>green-ripe disorder</em> dan pembusukan dini.
                    </p>
                </div>
            </div>
        </div>
    @endif

    <!-- Bottom Actions -->
    <div class="text-center pt-2 pb-8">
        <a href="{{ route('home') }}" 
           class="inline-flex items-center gap-2 px-8 py-3.5 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-extrabold text-sm shadow-lg shadow-emerald-600/25 hover:scale-105 active:scale-95 transition-all">
            <span>+ Uji Sampel Pisang Lainnya</span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
            </svg>
        </a>
    </div>

</div>
@endsection
