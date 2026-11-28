<?php

namespace Tests\Feature;

use App\Models\BananaClassification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BananaClassificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_classify_page_can_be_rendered(): void
    {
        $response = $this->get(route('classify.index'));

        $response->assertStatus(200);
        $response->assertSee('Klasifikasi Varietas Pisang');
    }

    public function test_catalog_lists_only_the_five_bananaid_varieties(): void
    {
        $response = $this->get(route('classify.index'));

        $response->assertSee('Katalog 5 Varietas Pisang');
        foreach (['Pisang Ambon', 'Pisang Cavendish', 'Pisang Kepok', 'Pisang Mas', 'Pisang Raja'] as $name) {
            $response->assertSee($name);
        }
        foreach (['Genderuwo', 'Barangan', 'Java Ice Cream', 'Nangka', 'Tanduk', '12 Varietas'] as $removed) {
            $response->assertDontSee($removed);
        }
    }

    public function test_upload_runs_predict_script_with_configured_python_and_saves_result(): void
    {
        Storage::fake('public');
        config(['services.python.path' => 'C:/Folder Dengan Spasi/.venv/Scripts/python.exe']);
        Process::fake([
            '*' => Process::result(output: json_encode([
                'status' => 'success',
                'is_banana' => true,
                'cultivar_name' => 'Pisang Raja',
                'confidence_score' => 0.91,
                'top3_cultivars' => [
                    ['name' => 'Pisang Raja', 'confidence' => 91.0],
                    ['name' => 'Pisang Ambon', 'confidence' => 5.2],
                    ['name' => 'Pisang Mas', 'confidence' => 3.8],
                ],
                'cie_lab' => ['L' => 70.1, 'a' => 5.2, 'b' => 48.3],
                'recommendation' => 'Pisang Ningrat',
                'cultivar_info' => ['kategori' => 'Pisang Ningrat'],
                'pipeline_stages' => [],
            ])),
        ]);

        $response = $this->post(route('classify'), [
            'image' => UploadedFile::fake()->image('pisang.jpg', 64, 64),
        ]);

        $response->assertStatus(200);
        $response->assertSee('Pisang Raja');
        $this->assertDatabaseHas('banana_classifications', ['cultivar_name' => 'Pisang Raja']);
        $this->get(route('classification.show', BananaClassification::firstOrFail()))
            ->assertViewHas('top3_cultivars', fn ($candidates) =>
                array_column($candidates, 'confidence') === [91, 5.2, 3.8]);

        Process::assertRan(fn ($process) => is_array($process->command)
            && $process->command[0] === 'C:/Folder Dengan Spasi/.venv/Scripts/python.exe'
            && str_ends_with(str_replace('\\', '/', $process->command[1]), 'ai_services/predict.py'));
    }

    public function test_history_page_can_be_rendered(): void
    {
        BananaClassification::create([
            'image_path' => 'bananas/sample.jpg',
            'cultivar_name' => 'Cavendish',
            'confidence_score' => 0.96,
            'cie_lab_data' => json_encode(['L' => 60.5, 'a' => -2.1, 'b' => 40.0]),
            'recommendation' => 'Uji rekomendasi',
        ]);

        $response = $this->get(route('history'));

        $response->assertStatus(200);
        $response->assertSee('Logbook Riwayat Pengujian');
        $response->assertSee('Cavendish');
    }

    public function test_history_counts_detected_varieties_out_of_model_classes(): void
    {
        foreach (['Pisang Raja', 'Pisang Raja', 'Pisang Mas', 'Bukan Buah Pisang'] as $name) {
            BananaClassification::create([
                'image_path' => 'bananas/sample.jpg',
                'cultivar_name' => $name,
                'confidence_score' => $name === 'Bukan Buah Pisang' ? 0 : 0.9,
                'cie_lab_data' => json_encode(['L' => 60.0, 'a' => 1.0, 'b' => 40.0]),
                'recommendation' => '-',
            ]);
        }

        $classes = json_decode(file_get_contents(base_path('ai_services/classes_varietas.json')), true);

        $this->get(route('history'))->assertSee('2 / '.count($classes));
    }

    public function test_individual_classification_dossier_can_be_rendered(): void
    {
        $item = BananaClassification::create([
            'image_path' => 'bananas/sample.jpg',
            'cultivar_name' => 'Pisang Kepok',
            'confidence_score' => 0.92,
            'cie_lab_data' => json_encode(['L' => 65.2, 'a' => -3.4, 'b' => 45.1]),
            'recommendation' => 'Kultivar terverifikasi unggul',
        ]);

        $response = $this->get(route('classification.show', $item));

        $response->assertStatus(200);
        $response->assertSee('Laporan Hasil Klasifikasi Pisang');
        $response->assertSee('Pisang Kepok');
    }
}
