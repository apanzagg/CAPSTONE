<?php

namespace Tests\Feature;

use App\Models\BananaClassification;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_history_page_can_be_rendered(): void
    {
        BananaClassification::create([
            'image_path' => 'bananas/sample.jpg',
            'cultivar_name' => 'Cavendish',
            'ripeness_stage' => 5,
            'confidence_score' => 0.96,
            'cie_lab_data' => json_encode(['L' => 60.5, 'a' => -2.1, 'b' => 40.0]),
            'recommendation' => 'Uji rekomendasi',
        ]);

        $response = $this->get(route('history'));

        $response->assertStatus(200);
        $response->assertSee('Logbook Riwayat Pengujian');
        $response->assertSee('Cavendish');
    }

    public function test_individual_classification_dossier_can_be_rendered(): void
    {
        $item = BananaClassification::create([
            'image_path' => 'bananas/sample.jpg',
            'cultivar_name' => 'Pisang Kepok',
            'ripeness_stage' => 5,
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
