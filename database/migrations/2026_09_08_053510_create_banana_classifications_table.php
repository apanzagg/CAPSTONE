<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('banana_classifications', function (Blueprint $table) {
            $table->id();
            $table->string('image_path');
            $table->string('cultivar_name');
            $table->unsignedTinyInteger('ripeness_stage');
            $table->decimal('confidence_score', 5, 4)->nullable();
            $table->json('cie_lab_data')->nullable();
            $table->text('recommendation')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banana_classifications');
    }
};
