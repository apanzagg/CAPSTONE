<?php

namespace App\Http\Controllers;

use App\Models\BananaClassification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

class BananaController extends Controller
{
    public function index()
    {
        return view('classify');
    }

    public function classify(Request $request)
    {
        // Berikan batas waktu eksekusi yang cukup untuk inferensi Deep Learning
        $timeout = config('services.python.timeout', 180);
        set_time_limit($timeout);
        ini_set('max_execution_time', (string) $timeout);

        // 1. Validasi input citra (pesan ditampilkan di kartu unggah pada halaman uji)
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
        ], [
            'image.required' => 'Pilih foto pisang atau ambil foto dengan kamera terlebih dahulu.',
            'image.uploaded' => 'Foto gagal diunggah. Pastikan ukurannya tidak lebih dari 5 MB.',
            'image.image' => 'Berkas yang dipilih bukan gambar. Gunakan foto berformat JPG, PNG, atau WEBP.',
            'image.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran foto melebihi batas 5 MB. Perkecil foto atau ambil ulang dengan resolusi lebih rendah.',
        ]);

        // 2. Simpan gambar di storage/app/public/bananas
        $path = $request->file('image')->store('bananas', 'public');
        $fullPath = Storage::disk('public')->path($path);

        // 3. Jalankan inferensi AI: utamakan server lokal persisten (cepat, model sudah di memori),
        //    lalu fallback otomatis ke skrip Python via Process Facade bila server belum aktif atau saat unit test.
        $aiOutput = null;
        $serverUrl = config('services.python.server_url');
        if (! app()->runningUnitTests() && is_string($serverUrl) && $serverUrl !== '') {
            try {
                $response = Http::connectTimeout(1)->timeout($timeout)->post($serverUrl, [
                    'image_path' => $fullPath,
                ]);
                if ($response->successful()) {
                    $aiOutput = $response->json();
                }
            } catch (\Throwable $e) {
                $aiOutput = null;
            }
        }

        if (! is_array($aiOutput)) {
            // Perintah berbentuk array agar path yang mengandung spasi tetap aman di Windows maupun Linux.
            $pythonPath = config('services.python.path', 'python');
            $scriptPath = base_path('ai_services/predict.py');

            $env = ['PYTHONHASHSEED' => '0', 'PYTHONIOENCODING' => 'utf-8'];
            if (PHP_OS_FAMILY === 'Windows') {
                $env += [
                    'SYSTEMROOT' => getenv('SYSTEMROOT') ?: 'C:\\Windows',
                    'WINDIR' => getenv('WINDIR') ?: 'C:\\Windows',
                ];
            }

            $result = Process::timeout($timeout)->env($env)->run([$pythonPath, $scriptPath, $fullPath]);

            if ($result->failed()) {
                return back()->with('error', 'Gagal memproses gambar: '.($result->errorOutput() ?: $result->output()));
            }

            // 4. Decode JSON output dari Python
            $aiOutput = json_decode(trim($result->output()), true);
        }

        if (! $aiOutput || isset($aiOutput['error'])) {
            return back()->with('error', $aiOutput['error'] ?? 'Gagal membaca respon inferensi AI');
        }

        // 5. Kemas data CIE L*a*b*, tahapan citra, dan profil kultivar
        $cieData = array_merge($aiOutput['cie_lab'] ?? [], [
            'top3_cultivars' => $aiOutput['top3_cultivars'] ?? [],
            'rejection_reason' => $aiOutput['rejection_reason'] ?? null,
            'image_warning' => $aiOutput['image_warning'] ?? null,
            'is_edge_clipped' => $aiOutput['is_edge_clipped'] ?? false,
            'preprocessing_info' => $aiOutput['preprocessing_info'] ?? null,
            'pipeline_stages' => $aiOutput['pipeline_stages'] ?? [],
            'cultivar_info' => $aiOutput['cultivar_info'] ?? [],
        ]);

        $classification = BananaClassification::create([
            'image_path' => $path,
            'cultivar_name' => $aiOutput['cultivar_name'] ?? 'Unknown',
            'confidence_score' => $aiOutput['confidence_score'] ?? 0,
            'cie_lab_data' => json_encode($cieData),
            'recommendation' => $aiOutput['recommendation'] ?? '',
        ]);

        $top3_cultivars = $aiOutput['top3_cultivars'] ?? [];
        $rejection_reason = $aiOutput['rejection_reason'] ?? null;
        $image_warning = $aiOutput['image_warning'] ?? null;
        $is_banana = $aiOutput['is_banana'] ?? ($aiOutput['cultivar_name'] !== 'Bukan Buah Pisang');
        $pipeline_stages = $aiOutput['pipeline_stages'] ?? [];
        $cultivar_info = $aiOutput['cultivar_info'] ?? [];

        return view('result', compact('classification', 'top3_cultivars', 'rejection_reason', 'image_warning', 'is_banana', 'pipeline_stages', 'cultivar_info'));
    }

    public function history(Request $request)
    {
        $query = BananaClassification::query();

        // Filter berdasarkan Kultivar / Varietas
        if ($request->filled('cultivar')) {
            $query->where('cultivar_name', 'like', '%'.$request->cultivar.'%');
        }

        // Filter berdasarkan status validasi objek
        if ($request->filled('status')) {
            if ($request->status === 'rejected') {
                $query->where('cultivar_name', 'Bukan Buah Pisang');
            } elseif ($request->status === 'valid') {
                $query->where('cultivar_name', '!=', 'Bukan Buah Pisang');
            }
        }

        // Filter berdasarkan Rentang Tanggal
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $classifications = $query->latest()->paginate(10)->withQueryString();

        // Statistik Keseluruhan (rekaman "Bukan Buah Pisang" tidak dihitung sebagai varietas)
        $totalTests = BananaClassification::count();
        $uniqueCultivars = BananaClassification::where('cultivar_name', '!=', 'Bukan Buah Pisang')
            ->distinct('cultivar_name')->count('cultivar_name');
        $totalCultivars = $this->cultivarCount();
        $avgConfidence = BananaClassification::avg('confidence_score') ?? 0;

        return view('history', compact('classifications', 'totalTests', 'uniqueCultivars', 'totalCultivars', 'avgConfidence'));
    }

    /**
     * Jumlah varietas yang dikenali model, dibaca dari ai_services/classes_varietas.json.
     */
    private function cultivarCount(): int
    {
        $path = base_path('ai_services/classes_varietas.json');
        $classes = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return is_array($classes) && $classes !== [] ? count($classes) : 5;
    }

    public function show(BananaClassification $classification)
    {
        $cieData = is_array($classification->cie_lab_data)
            ? $classification->cie_lab_data
            : (json_decode($classification->cie_lab_data ?? '[]', true) ?: []);

        $top3_cultivars = $cieData['top3_cultivars'] ?? [
            [
                'name' => $classification->cultivar_name,
                'confidence' => round(($classification->confidence_score ?? 0) * 100, 1),
            ],
        ];
        $rejection_reason = $cieData['rejection_reason'] ?? $classification->recommendation;
        $image_warning = $cieData['image_warning'] ?? null;
        $is_banana = $classification->cultivar_name !== 'Bukan Buah Pisang';
        $pipeline_stages = $cieData['pipeline_stages'] ?? [];
        $cultivar_info = $cieData['cultivar_info'] ?? [];

        // Rekonstruksi tahapan citra jika ada pada storage
        if (empty($pipeline_stages) && $classification->image_path) {
            $baseName = pathinfo($classification->image_path, PATHINFO_FILENAME);
            $stageFiles = [
                1 => ['file' => "bananas/{$baseName}_stage1_prep.jpg", 'title' => 'Tahap 1: Praperlakuan Citra (Image Preprocessing)', 'subtitle' => 'Letterbox 224×224 (Rasio Aspek Terjaga)', 'desc' => 'Penskalaan proporsional ke dalam kanvas 224×224 piksel dengan padding netral tanpa memotong bagian pisang.'],
                2 => ['file' => "bananas/{$baseName}_stage2_cielab.jpg", 'title' => 'Tahap 2: Transformasi Ruang Warna CIE L*a*b*', 'subtitle' => 'Pemisahan Kanal Kecerahan & Kromatisitas', 'desc' => 'Konversi dari model RGB ke ruang warna seragam perseptual CIE L*a*b* untuk analisis pigmen.'],
                3 => ['file' => "bananas/{$baseName}_stage3_seg.jpg", 'title' => 'Tahap 3: Segmentasi Masking Warna Buah', 'subtitle' => 'Isolasi Foreground Buah dari Latar Belakang', 'desc' => 'Penerapan ambang batas warna dan morfologi OpenCV untuk memisahkan objek pisang secara utuh.'],
                4 => ['file' => "bananas/{$baseName}_stage4_contour.jpg", 'title' => 'Tahap 4: Ekstraksi Kontur & Rusuk Buah', 'subtitle' => 'Delineasi Fitur Geometris Morfologi', 'desc' => 'Deteksi kontur luar dan analisis kurvatura sudut rusuk pisang untuk evaluasi varietas.'],
            ];
            foreach ($stageFiles as $step => $stg) {
                if (Storage::disk('public')->exists($stg['file'])) {
                    $pipeline_stages[] = [
                        'step' => $step,
                        'title' => $stg['title'],
                        'subtitle' => $stg['subtitle'],
                        'desc' => $stg['desc'],
                        'image' => $stg['file'],
                    ];
                }
            }
        }

        return view('result', compact('classification', 'top3_cultivars', 'rejection_reason', 'image_warning', 'is_banana', 'pipeline_stages', 'cultivar_info'));
    }
}
