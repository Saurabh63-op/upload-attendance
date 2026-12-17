<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Private-disk path of the selfie taken at face enrollment (shown as the app profile picture).
        Schema::table('employees', fn (Blueprint $t) => $t->string('profile_photo', 150)->nullable());
    }

    public function down(): void
    {
        Schema::table('employees', fn (Blueprint $t) => $t->dropColumn('profile_photo'));
    }
};
