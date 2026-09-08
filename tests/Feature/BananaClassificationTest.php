<?php

namespace Tests\Feature;

use App\Models\BananaClassification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BananaClassificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_classify_page_can_be_rendered(): void
    {
        $response = $this->get(route('classify.index'));

        $response->assertStatus(200);
        $response->assertSee('Sistem Klasifikasi Pisang');
    }

    public function test_image_upload_and_classification_flow(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('banana.jpg', 640, 480);

        $response = $this->post(route('classify'), [
            'image' => $file,
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('result');
        $response->assertSee('Hasil Klasifikasi Mutu Pisang');

        $this->assertDatabaseCount('banana_classifications', 1);
    }

    public function test_history_page_can_be_rendered(): void
    {
        BananaClassification::create([
            'image_path' => 'bananas/sample.jpg',
            'cultivar_name' => 'Cavendish',
            'ripeness_stage' => 3,
            'confidence_score' => 0.96,
            'cie_lab_data' => json_encode(['L' => 60.5, 'a' => -2.1, 'b' => 40.0]),
            'recommendation' => 'Uji rekomendasi',
        ]);

        $response = $this->get(route('history'));

        $response->assertStatus(200);
        $response->assertSee('Riwayat Rekapitulasi Mutu Pisang');
        $response->assertSee('Cavendish');
        $response->assertSee('Tahap 3 / 7');
    }
}
