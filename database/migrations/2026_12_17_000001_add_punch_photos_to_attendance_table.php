<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Paths inside the PRIVATE disk (storage/app/private) — never a public URL.
        Schema::table('attendance', function (Blueprint $table) {
            $table->string('check_in_photo', 150)->nullable()->after('source');
            $table->string('check_out_photo', 150)->nullable()->after('check_in_photo');
        });
    }

    public function down(): void
    {
        Schema::table('attendance', fn (Blueprint $t) => $t->dropColumn(['check_in_photo', 'check_out_photo']));
    }
};
