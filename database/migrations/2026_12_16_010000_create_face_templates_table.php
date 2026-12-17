<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Only numeric face embeddings are stored — never the selfie image itself.
        Schema::create('face_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->json('embedding');
            $table->timestamps();

            $table->index('employee_id');
        });

        Schema::table('attendance', function (Blueprint $table) {
            $table->string('source', 20)->default('manual')->after('is_early_exit'); // manual | import | face
        });
    }

    public function down(): void
    {
        Schema::table('attendance', fn (Blueprint $t) => $t->dropColumn('source'));
        Schema::dropIfExists('face_templates');
    }
};
