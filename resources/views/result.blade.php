<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Analisis Pisang</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen p-6">
    <div class="max-w-2xl mx-auto bg-white rounded-xl shadow-md overflow-hidden p-6">
        <h1 class="text-2xl font-bold text-gray-800 mb-6 border-b pb-3">Hasil Klasifikasi Mutu Pisang</h1>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Output Gambar -->
            <div>
                <span class="block text-sm font-semibold text-gray-600 mb-2">Citra Sampel:</span>
                <img src="{{ asset('storage/' . $classification->image_path) }}" alt="Gambar Pisang" class="w-full h-64 object-cover rounded-lg border">
            </div>

            <!-- Detail Hasil AI -->
            <div class="space-y-4">
                <div>
                    <span class="text-xs text-gray-500 uppercase font-bold">Jenis / Kultivar</span>
                    <p class="text-xl font-bold text-green-700">{{ $classification->cultivar_name }}</p>
                </div>

                <div>
                    <span class="text-xs text-gray-500 uppercase font-bold">Tingkat Kematangan</span>
                    <p class="text-lg font-semibold text-amber-600">
                        Tahap {{ $classification->ripeness_stage }} dari 7
                    </p>
                </div>

                <div>
                    <span class="text-xs text-gray-500 uppercase font-bold">Tingkat Keyakinan (Confidence)</span>
                    <p class="text-sm font-medium text-gray-700">
                        {{ number_format($classification->confidence_score * 100, 1) }}%
                    </p>
                </div>

                <!-- Data Parameter Warna CIE Lab* -->
                @php
                    $lab = json_decode($classification->cie_lab_data, true);
                @endphp
                @if($lab)
                <div class="bg-gray-50 p-3 rounded-lg border">
                    <span class="text-xs text-gray-500 uppercase font-bold block mb-1">Parameter Warna CIE Lab*</span>
                    <div class="flex justify-between text-sm text-gray-700">
                        <span>L*: <strong>{{ $lab['L'] ?? '-' }}</strong></span>
                        <span>a*: <strong>{{ $lab['a'] ?? '-' }}</strong></span>
                        <span>b*: <strong>{{ $lab['b'] ?? '-' }}</strong></span>
                    </div>
                </div>
                @endif
            </div>
        </div>

        <!-- Rekomendasi Pascapanen -->
        <div class="mt-6 bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
            <h2 class="font-bold text-blue-800 mb-1">Rekomendasi Penanganan Logistik:</h2>
            <p class="text-sm text-blue-900">{{ $classification->recommendation }}</p>
        </div>

        <div class="mt-6 text-center">
            <a href="{{ route('home') }}" class="inline-block bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700 font-medium">
                Uji Sampel Lain
            </a>
        </div>
    </div>
</body>
</html>
