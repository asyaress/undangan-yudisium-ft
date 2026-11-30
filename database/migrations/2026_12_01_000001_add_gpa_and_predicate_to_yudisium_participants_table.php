<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('yudisium_participants', function (Blueprint $table) {
            $table->string('gpa', 10)->nullable()->after('study_program');
            $table->string('predicate', 60)->nullable()->after('gpa');
        });
    }

    public function down(): void
    {
        Schema::table('yudisium_participants', function (Blueprint $table) {
            $table->dropColumn(['gpa', 'predicate']);
        });
    }
};
