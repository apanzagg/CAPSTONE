<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Klasifikasi Mutu Pisang</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen p-4 sm:p-8">
    <div class="max-w-6xl mx-auto bg-white rounded-xl shadow-md overflow-hidden p-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-4 border-b gap-4 mb-6">
            <div class="flex items-center space-x-3">
                <span class="text-3xl">📋</span>
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Riwayat Rekapitulasi Mutu Pisang</h1>
                    <p class="text-xs text-gray-500">Daftar rekaman pengujian mutu citra pisang secara real-time</p>
                </div>
            </div>
            <a href="{{ route('home') }}" class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-lg shadow transition">
                + Analisis Sampel Baru
            </a>
        </div>

        @if($classifications->isEmpty())
            <div class="text-center py-12">
                <p class="text-gray-400 text-base mb-4">Belum ada riwayat klasifikasi yang tersimpan.</p>
                <a href="{{ route('home') }}" class="inline-block bg-green-600 text-white text-sm px-4 py-2 rounded-lg font-medium hover:bg-green-700 transition">
                    Mulai Klasifikasi Sekarang
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                    <thead class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3">Waktu</th>
                            <th class="px-4 py-3">Citra</th>
                            <th class="px-4 py-3">Kultivar</th>
                            <th class="px-4 py-3">Kematangan</th>
                            <th class="px-4 py-3">Keyakinan</th>
                            <th class="px-4 py-3">CIE Lab*</th>
                            <th class="px-4 py-3">Rekomendasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @foreach($classifications as $item)
                            @php
                                $cie = is_array($item->cie_lab_data) ? $item->cie_lab_data : (json_decode($item->cie_lab_data ?? '[]', true) ?: []);
                            @endphp
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-gray-500">
                                    {{ $item->created_at?->format('d M Y, H:i') ?? '-' }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if($item->image_path)
                                        <img src="{{ asset('storage/' . $item->image_path) }}" alt="Sampel" class="w-12 h-12 object-cover rounded-lg border">
                                    @else
                                        <span class="text-xs text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap font-bold text-gray-800">
                                    {{ $item->cultivar_name }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-block px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-800">
                                        Tahap {{ $item->ripeness_stage }} / 7
                                    </span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-xs font-semibold text-gray-700">
                                    {{ number_format(($item->confidence_score ?? 0) * 100, 1) }}%
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-gray-600 font-mono">
                                    @if(!empty($cie))
                                        L:{{ $cie['L'] ?? '-' }} a:{{ $cie['a'] ?? '-' }} b:{{ $cie['b'] ?? '-' }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600 max-w-xs truncate" title="{{ $item->recommendation }}">
                                    {{ $item->recommendation }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="mt-6">
                {{ $classifications->links() }}
            </div>
        @endif
    </div>
</body>
</html>
