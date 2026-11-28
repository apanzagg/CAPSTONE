<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('banana_classifications', 'ripeness_stage')) {
            Schema::table('banana_classifications', function (Blueprint $table) {
                $table->dropColumn('ripeness_stage');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('banana_classifications', 'ripeness_stage')) {
            Schema::table('banana_classifications', function (Blueprint $table) {
                $table->unsignedTinyInteger('ripeness_stage')->nullable();
            });
        }
    }
};
