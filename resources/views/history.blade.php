@extends('layouts.app')

@section('title', 'Riwayat Rekapitulasi Klasifikasi Pisang - BanaScan AI')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">

    <!-- Header & Statistics Cards -->
    <div class="space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Riwayat Rekapitulasi Mutu Pisang
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Daftar seluruh rekaman citra dan hasil analisis model AI secara komprehensif
                </p>
            </div>

            <div class="flex items-center gap-3">
                <button type="button" onclick="window.print()" 
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-bold border border-slate-200/80 shadow-xs transition-all">
                    <span>🖨️ Cetak Rekapitulasi</span>
                </button>
                <a href="{{ route('home') }}" 
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold shadow-md shadow-emerald-600/20 transition-all hover:scale-105">
                    <span>+ Uji Sampel Baru</span>
                </a>
            </div>
        </div>

        <!-- Quick Summary Stats Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white/80 backdrop-blur-xs p-5 rounded-3xl border border-slate-200/80 shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl font-bold">
                    📊
                </div>
                <div>
                    <span class="text-xs font-semibold text-slate-400 block">Total Pengujian</span>
                    <strong class="text-2xl font-black text-slate-900">{{ $totalTests ?? $classifications->total() }}</strong>
                    <span class="text-[11px] text-slate-400 block">Sampel Tercatat</span>
                </div>
            </div>

            <div class="bg-white/80 backdrop-blur-xs p-5 rounded-3xl border border-slate-200/80 shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-xl font-bold">
                    🍌
                </div>
                <div>
                    <span class="text-xs font-semibold text-slate-400 block">Kultivar Terdeteksi</span>
                    <strong class="text-2xl font-black text-slate-900">{{ $uniqueCultivars ?? $classifications->pluck('cultivar_name')->unique()->count() }}</strong>
                    <span class="text-[11px] text-slate-400 block">Varietas Berbeda</span>
                </div>
            </div>

            <div class="bg-white/80 backdrop-blur-xs p-5 rounded-3xl border border-slate-200/80 shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-teal-100 text-teal-700 flex items-center justify-center text-xl font-bold">
                    🎯
                </div>
                <div>
                    <span class="text-xs font-semibold text-slate-400 block">Rata-rata Keyakinan AI</span>
                    <strong class="text-2xl font-black text-slate-900">
                        {{ number_format(($avgConfidence ?? ($classifications->avg('confidence_score') ?? 0)) * 100, 1) }}%
                    </strong>
                    <span class="text-[11px] text-slate-400 block">Tingkat Akurasi</span>
                </div>
            </div>
        </div>

        <!-- Filter & Search Panel -->
        <form method="GET" action="{{ route('history') }}" class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Cari Varietas</label>
                    <input type="text" name="cultivar" value="{{ request('cultivar') }}" placeholder="Contoh: Kepok, Ambon..." 
                           class="w-full text-xs font-semibold px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Kematangan</label>
                    <select name="stage" class="w-full text-xs font-semibold px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                        <option value="">Semua Tahapan</option>
                        <option value="0" {{ request('stage') === '0' ? 'selected' : '' }}>🚫 Bukan Pisang (Non-Banana)</option>
                        <option value="1" {{ request('stage') == '1' ? 'selected' : '' }}>🟢 Mentah (Tahap 1-2)</option>
                        <option value="3" {{ request('stage') == '3' ? 'selected' : '' }}>🟡 ½ Matang (Tahap 3-4)</option>
                        <option value="5" {{ request('stage') == '5' ? 'selected' : '' }}>🍌 Matang (Tahap 5-6)</option>
                        <option value="7" {{ request('stage') == '7' ? 'selected' : '' }}>🟤 Terlalu Matang (Tahap 7)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Mulai Tanggal</label>
                    <input type="date" name="start_date" value="{{ request('start_date') }}" 
                           class="w-full text-xs font-semibold px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Sampai Tanggal</label>
                    <input type="date" name="end_date" value="{{ request('end_date') }}" 
                           class="w-full text-xs font-semibold px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="flex-1 py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition shadow-xs">
                        Filter
                    </button>
                    @if(request()->hasAny(['cultivar', 'stage', 'start_date', 'end_date']))
                        <a href="{{ route('history') }}" class="py-2.5 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold rounded-xl transition" title="Reset Filter">
                            ✕
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- Table Container Card -->
    <div class="bg-white rounded-3xl shadow-xl shadow-slate-200/60 border border-slate-100 overflow-hidden">
        
        @if($classifications->isEmpty())
            <div class="text-center py-16 px-4 space-y-4">
                <div class="w-20 h-20 mx-auto rounded-3xl bg-slate-100 text-slate-400 flex items-center justify-center text-4xl">
                    📋
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-800">Belum Ada Data Riwayat</h3>
                    <p class="text-xs text-slate-500 max-w-sm mx-auto mt-1">
                        Belum ada sampel pisang yang diuji. Silakan unggah foto pertama Anda untuk melihat rekapitulasi.
                    </p>
                </div>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-md">
                    Mulai Uji Sampel Pertama
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-extrabold text-slate-500 uppercase tracking-wider">
                            <th class="py-3.5 px-4">Waktu Uji</th>
                            <th class="py-3.5 px-4">Citra</th>
                            <th class="py-3.5 px-4">Varietas Pisang</th>
                            <th class="py-3.5 px-4">Kematangan</th>
                            <th class="py-3.5 px-4">Keyakinan</th>
                            <th class="py-3.5 px-4">CIE L*a*b*</th>
                            <th class="py-3.5 px-4">Rekomendasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($classifications as $item)
                            @php
                                $cie = is_array($item->cie_lab_data) ? $item->cie_lab_data : (json_decode($item->cie_lab_data ?? '[]', true) ?: []);
                                $conf = ($item->confidence_score ?? 0) * 100;
                                $stg = $item->ripeness_stage ?? 1;

                                if ($item->cultivar_name === 'Bukan Buah Pisang' || $stg == 0) {
                                    $stgBadge = 'bg-rose-50 text-rose-800 border-rose-200';
                                    $stgIcon = '🚫 Non-Banana';
                                } elseif ($stg <= 2) {
                                    $stgBadge = 'bg-emerald-50 text-emerald-800 border-emerald-200';
                                    $stgIcon = '🟢 Mentah';
                                } elseif ($stg <= 4) {
                                    $stgBadge = 'bg-lime-50 text-lime-800 border-lime-200';
                                    $stgIcon = '🟡 ½ Matang';
                                } elseif ($stg <= 6) {
                                    $stgBadge = 'bg-amber-50 text-amber-800 border-amber-200';
                                    $stgIcon = '🍌 Matang';
                                } else {
                                    $stgBadge = 'bg-orange-50 text-orange-800 border-orange-200';
                                    $stgIcon = '🟤 Terlalu Matang';
                                }
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors group">
                                <td class="py-3.5 px-4 whitespace-nowrap text-slate-500 text-xs">
                                    <span class="font-bold text-slate-700 block">{{ $item->created_at?->timezone('Asia/Jakarta')->format('d M Y') ?? '-' }}</span>
                                    <span class="text-[11px] text-slate-400">{{ $item->created_at?->timezone('Asia/Jakarta')->format('H:i') ?? '' }} WIB</span>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    @if($item->image_path)
                                        <div class="w-12 h-12 rounded-xl overflow-hidden border border-slate-200 bg-slate-100 shadow-xs group-hover:scale-110 transition-transform">
                                            <img src="{{ asset('storage/' . $item->image_path) }}" alt="Sampel" class="w-full h-full object-cover">
                                        </div>
                                    @else
                                        <div class="w-12 h-12 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center text-xs">
                                            N/A
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="font-extrabold text-slate-900 block">{{ $item->cultivar_name }}</span>
                                    <span class="text-[10px] text-slate-400">ID: #{{ str_pad($item->id, 4, '0', STR_PAD_LEFT) }}</span>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border {{ $stgBadge }}">
                                        {{ $stgIcon }} (Tk. {{ $stg }})
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <div class="w-12 bg-slate-100 h-2 rounded-full overflow-hidden">
                                            <div class="h-full rounded-full {{ $conf >= 70 ? 'bg-emerald-500' : ($conf >= 40 ? 'bg-amber-500' : 'bg-slate-400') }}" 
                                                 style="width: {{ $conf }}%"></div>
                                        </div>
                                        <span class="text-xs font-extrabold text-slate-700 font-mono">{{ number_format($conf, 1) }}%</span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap font-mono text-[11px] text-slate-600">
                                    @if(!empty($cie))
                                        <span class="text-slate-700">L:<strong>{{ $cie['L'] ?? '-' }}</strong></span>
                                        <span class="text-emerald-700 ml-1">a:<strong>{{ $cie['a'] ?? '-' }}</strong></span>
                                        <span class="text-amber-700 ml-1">b:<strong>{{ $cie['b'] ?? '-' }}</strong></span>
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-xs text-slate-600 max-w-xs truncate" title="{{ $item->recommendation }}">
                                    {{ $item->recommendation ?: '-' }}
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
