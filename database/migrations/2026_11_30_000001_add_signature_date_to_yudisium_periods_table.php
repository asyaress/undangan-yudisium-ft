<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('yudisium_periods', function (Blueprint $table) {
            $table->string('signature_date', 120)->nullable()->after('signature_city');
        });
    }

    public function down(): void
    {
        Schema::table('yudisium_periods', function (Blueprint $table) {
            $table->dropColumn('signature_date');
        });
    }
};
