@extends('layouts.app')

@section('title', 'Riwayat Pengujian - Banana Classification')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-8">

    <!-- Header & Action Controls -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div>
            <span class="inline-block text-[11px] font-extrabold uppercase tracking-widest text-skybrand-600 bg-skybrand-50 px-3 py-1 rounded-full border border-skybrand-100 mb-1">
                • DATA REKAPITULASI •
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                Logbook Riwayat Pengujian
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Rekaman komprehensif citra sampel, kuantisasi ruang warna CIE L*a*b*, dan determinasi varietas.
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <button type="button" onclick="window.print()" 
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold border border-slate-200 shadow-xs transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                <span>Cetak Rekap</span>
            </button>
            <a href="{{ route('home') }}" 
               class="inline-flex items-center gap-1.5 px-5 py-2 rounded-full bg-electric-500 hover:bg-electric-400 text-slate-950 text-xs font-extrabold uppercase tracking-wider transition shadow-sm hover:scale-105">
                <span>+ Uji Baru</span>
            </a>
        </div>
    </div>

    <!-- Bento Stats Cards (3 Columns) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        
        <!-- Card 1: Total Tests -->
        <div class="p-6 rounded-3xl bg-white border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Total Pengujian</span>
                <strong class="text-3xl font-black text-slate-900 block mt-1">
                    {{ $totalTests ?? $classifications->total() }}
                </strong>
                <span class="text-[11px] text-slate-400 block mt-0.5">Sampel Tercatat</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-skybrand-50 text-skybrand-600 flex items-center justify-center text-xl font-bold">
                📊
            </div>
        </div>

        <!-- Card 2: Electric Lime Bento Card (Unique Cultivars) -->
        <div class="p-6 rounded-3xl bg-electric-500 text-slate-950 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-extrabold uppercase tracking-wider text-slate-800 block">Kultivar Terdeteksi</span>
                <strong class="text-3xl font-black block mt-1">
                    {{ $uniqueCultivars ?? $classifications->pluck('cultivar_name')->unique()->count() }} / 12
                </strong>
                <span class="text-[11px] text-slate-900 font-semibold block mt-0.5">Varietas Unik Dataset</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-slate-950 text-electric-400 flex items-center justify-center text-xl font-bold">
                🍌
            </div>
        </div>

        <!-- Card 3: Avg Confidence -->
        <div class="p-6 rounded-3xl bg-white border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Rerata Keyakinan AI</span>
                <strong class="text-3xl font-black text-slate-900 block mt-1">
                    {{ number_format(($avgConfidence ?? ($classifications->avg('confidence_score') ?? 0)) * 100, 1) }}%
                </strong>
                <span class="text-[11px] text-slate-400 block mt-0.5">Indeks Akurasi Model</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center text-xl font-bold">
                🎯
            </div>
        </div>

    </div>

    <!-- Filter & Query Panel -->
    <form method="GET" action="{{ route('history') }}" class="p-6 rounded-3xl bg-white border border-slate-200/80 shadow-xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5 items-end">
            <div>
                <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Cari Varietas</label>
                <input type="text" name="cultivar" value="{{ request('cultivar') }}" placeholder="Contoh: Kepok, Raja..." 
                       class="w-full text-xs font-semibold px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-skybrand-500 focus:ring-1 focus:ring-skybrand-500 transition">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Status Validasi</label>
                <select name="stage" class="w-full text-xs font-semibold px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-skybrand-500 focus:ring-1 focus:ring-skybrand-500 transition">
                    <option value="">Semua Rekaman</option>
                    <option value="5" {{ request('stage') == '5' ? 'selected' : '' }}>Spesimen Pisang Valid</option>
                    <option value="0" {{ request('stage') === '0' ? 'selected' : '' }}>Ditolak (Non-Banana OOD)</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Mulai Tanggal</label>
                <input type="date" name="start_date" value="{{ request('start_date') }}" 
                       class="w-full text-xs font-semibold px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-skybrand-500 focus:ring-1 focus:ring-skybrand-500 transition">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ request('end_date') }}" 
                       class="w-full text-xs font-semibold px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-skybrand-500 focus:ring-1 focus:ring-skybrand-500 transition">
            </div>

            <div class="flex gap-2">
                <button type="submit" class="flex-1 py-2.5 px-4 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition shadow-xs">
                    Filter Log
                </button>
                @if(request()->hasAny(['cultivar', 'stage', 'start_date', 'end_date']))
                    <a href="{{ route('history') }}" class="py-2.5 px-3.5 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold rounded-xl transition" title="Reset Filter">
                        ✕
                    </a>
                @endif
            </div>
        </div>
    </form>

    <!-- Table Container Card -->
    <div class="bg-white rounded-3xl shadow-xs border border-slate-200/80 overflow-hidden">
        
        @if($classifications->isEmpty())
            <div class="text-center py-16 px-4 space-y-3">
                <div class="w-14 h-14 mx-auto rounded-full bg-slate-100 flex items-center justify-center text-2xl text-slate-400">
                    📋
                </div>
                <div>
                    <h3 class="font-extrabold text-base text-slate-900">Tidak Ditemukan Rekaman Spesimen</h3>
                    <p class="text-xs text-slate-500 max-w-sm mx-auto mt-1">
                        Belum ada rekaman yang sesuai dengan filter pencarian Anda.
                    </p>
                </div>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-electric-500 hover:bg-electric-400 text-slate-950 text-xs font-extrabold transition shadow-xs">
                    Uji Sampel Pertama
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-extrabold text-slate-400 uppercase tracking-wider">
                            <th class="py-4 px-5">ID & WAKTU UJI</th>
                            <th class="py-4 px-5">SAMPEL</th>
                            <th class="py-4 px-5">VARIETAS PISANG</th>
                            <th class="py-4 px-5">KEYAKINAN MODEL</th>
                            <th class="py-4 px-5">CIE L*a*b*</th>
                            <th class="py-4 px-5 text-right">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($classifications as $item)
                            @php
                                $cie = is_array($item->cie_lab_data) ? $item->cie_lab_data : (json_decode($item->cie_lab_data ?? '[]', true) ?: []);
                                $conf = ($item->confidence_score ?? 0) * 100;
                                $isOOD = ($item->cultivar_name === 'Bukan Buah Pisang') || ($item->ripeness_stage == 0);
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <!-- ID & Timestamp -->
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <a href="{{ route('classification.show', $item) }}" class="font-black text-slate-900 hover:text-skybrand-600 transition block">
                                        #{{ str_pad($item->id, 4, '0', STR_PAD_LEFT) }}
                                    </a>
                                    <span class="text-[11px] text-slate-400">
                                        {{ $item->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '-' }} WIB
                                    </span>
                                </td>

                                <!-- Thumbnail -->
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    @if($item->image_path)
                                        <a href="{{ route('classification.show', $item) }}" class="block w-12 h-12 rounded-xl overflow-hidden border border-slate-200 bg-slate-950 hover:scale-105 transition-transform shadow-xs">
                                            <img src="{{ asset('storage/' . $item->image_path) }}" alt="Sampel" class="w-full h-full object-cover">
                                        </a>
                                    @else
                                        <div class="w-12 h-12 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center text-xs">
                                            N/A
                                        </div>
                                    @endif
                                </td>

                                <!-- Cultivar Name -->
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    @if($isOOD)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800">
                                            🚫 Bukan Pisang (OOD)
                                        </span>
                                    @else
                                        <a href="{{ route('classification.show', $item) }}" class="font-black text-slate-900 hover:text-skybrand-600 transition block text-sm">
                                            {{ $item->cultivar_name }}
                                        </a>
                                        <span class="text-[11px] text-slate-400">Taksonomi Nasional</span>
                                    @endif
                                </td>

                                <!-- Confidence Progress -->
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    @if($isOOD)
                                        <span class="text-xs text-slate-400">-</span>
                                    @else
                                        <div class="flex items-center gap-2">
                                            <div class="w-16 bg-slate-200 h-2 rounded-full overflow-hidden">
                                                <div class="h-full rounded-full {{ $conf >= 60 ? 'bg-electric-500' : ($conf >= 40 ? 'bg-skybrand-500' : 'bg-amber-500') }}" 
                                                     style="width: {{ $conf }}%"></div>
                                            </div>
                                            <span class="text-xs font-black text-slate-800 font-mono">{{ number_format($conf, 1) }}%</span>
                                        </div>
                                    @endif
                                </td>

                                <!-- CIE Lab -->
                                <td class="py-3.5 px-5 whitespace-nowrap font-mono text-xs">
                                    @if(!empty($cie))
                                        <span class="text-slate-700">L:<strong>{{ $cie['L'] ?? '-' }}</strong></span>
                                        <span class="text-emerald-600 ml-1.5">a:<strong>{{ $cie['a'] ?? '-' }}</strong></span>
                                        <span class="text-amber-600 ml-1.5">b:<strong>{{ $cie['b'] ?? '-' }}</strong></span>
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endif
                                </td>

                                <!-- Action Button -->
                                <td class="py-3.5 px-5 whitespace-nowrap text-right">
                                    <a href="{{ route('classification.show', $item) }}" 
                                       class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full bg-slate-100 hover:bg-electric-500 hover:text-slate-950 text-slate-700 text-xs font-bold transition">
                                        <span>Buka Laporan</span>
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M17 7H7M17 7V17"/>
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination Bar -->
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $classifications->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
