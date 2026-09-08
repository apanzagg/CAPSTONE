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
        // 1. Validasi input citra
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        // 2. Simpan gambar di storage/app/public/bananas
        $path = $request->file('image')->store('bananas', 'public');
        $fullPath = Storage::disk('public')->path($path);

        // 3. Jalankan script Python via Process Facade
        $pythonPath = env('PYTHON_PATH', 'python');
        $scriptPath = base_path('ai_services/predict.py');

        $result = Process::run("{$pythonPath} \"{$scriptPath}\" \"{$fullPath}\"");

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

        return view('result', compact('classification'));
    }

    public function history()
    {
        $classifications = BananaClassification::latest()->paginate(10);

        return view('history', compact('classifications'));
    }
}
