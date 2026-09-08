<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BananaClassification extends Model
{
    use HasFactory;

    protected $fillable = [
        'image_path',
        'cultivar_name',
        'ripeness_stage',
        'confidence_score',
        'cie_lab_data',
        'recommendation',
    ];

    /**
     * Helper accessor to get parsed CIE-Lab data as array.
     */
    public function getCieLabAttribute(): ?array
    {
        if (is_array($this->cie_lab_data)) {
            return $this->cie_lab_data;
        }

        return json_decode((string) $this->cie_lab_data, true) ?: [];
    }
}
