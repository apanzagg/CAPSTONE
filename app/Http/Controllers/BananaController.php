<?php

namespace App\Http\Controllers;

use App\Models\BananaClassification;
use Illuminate\Http\Request;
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
        set_time_limit(180);
        ini_set('max_execution_time', '180');

        // 1. Validasi input citra
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        // 2. Simpan gambar di storage/app/public/bananas
        $path = $request->file('image')->store('bananas', 'public');
        $fullPath = Storage::disk('public')->path($path);

        // 3. Jalankan script Python via Process Facade
        $pythonPath = env('PYTHON_PATH', 'python');
        $scriptPath = base_path('ai_services/predict.py');

        $result = Process::timeout(180)->env([
            'SYSTEMROOT' => getenv('SYSTEMROOT') ?: 'C:\\Windows',
            'WINDIR' => getenv('WINDIR') ?: 'C:\\Windows',
            'PATH' => getenv('PATH') ?: '',
            'PYTHONHASHSEED' => '0',
            'PYTHONIOENCODING' => 'utf-8',
        ])->run("{$pythonPath} \"{$scriptPath}\" \"{$fullPath}\"");

        if ($result->failed()) {
            return back()->with('error', 'Gagal memproses gambar: '.($result->errorOutput() ?: $result->output()));
        }

        // 4. Decode JSON output dari Python
        $aiOutput = json_decode(trim($result->output()), true);

        if (! $aiOutput || isset($aiOutput['error'])) {
            return back()->with('error', $aiOutput['error'] ?? 'Gagal membaca respon inferensi AI');
        }

        // 5. Simpan hasil ke Database
        $classification = BananaClassification::create([
            'image_path' => $path,
            'cultivar_name' => $aiOutput['cultivar_name'] ?? 'Unknown',
            'ripeness_stage' => $aiOutput['ripeness_stage'] ?? 0,
            'confidence_score' => $aiOutput['confidence_score'] ?? 0,
            'cie_lab_data' => json_encode($aiOutput['cie_lab'] ?? []),
            'recommendation' => $aiOutput['recommendation'] ?? '',
        ]);

        $top3_cultivars = $aiOutput['top3_cultivars'] ?? [];
        $rejection_reason = $aiOutput['rejection_reason'] ?? null;
        $is_banana = $aiOutput['is_banana'] ?? ($aiOutput['cultivar_name'] !== 'Bukan Buah Pisang');

        return view('result', compact('classification', 'top3_cultivars', 'rejection_reason', 'is_banana'));
    }

    public function history(Request $request)
    {
        $query = BananaClassification::query();

        // Filter berdasarkan Kultivar / Varietas
        if ($request->filled('cultivar')) {
            $query->where('cultivar_name', 'like', '%'.$request->cultivar.'%');
        }

        // Filter berdasarkan Tingkat Kematangan (Stage)
        if ($request->filled('stage')) {
            $stage = (int) $request->stage;
            if ($stage === 0) {
                $query->where(function ($q) {
                    $q->where('ripeness_stage', 0)
                        ->orWhere('cultivar_name', 'Bukan Buah Pisang');
                });
            } elseif ($stage == 1) {
                $query->whereIn('ripeness_stage', [1, 2]);
            } elseif ($stage == 3) {
                $query->whereIn('ripeness_stage', [3, 4]);
            } elseif ($stage == 5) {
                $query->whereIn('ripeness_stage', [5, 6]);
            } elseif ($stage >= 7) {
                $query->where('ripeness_stage', '>=', 7);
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

        // Statistik Keseluruhan
        $totalTests = BananaClassification::count();
        $uniqueCultivars = BananaClassification::distinct('cultivar_name')->count('cultivar_name');
        $avgConfidence = BananaClassification::avg('confidence_score') ?? 0;

        return view('history', compact('classifications', 'totalTests', 'uniqueCultivars', 'avgConfidence'));
    }
}
