<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ptkp_rates', function (Blueprint $table) {
            $table->string('ter_category', 5)->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('ptkp_rates', function (Blueprint $table) {
            $table->dropColumn('ter_category');
        });
    }
};
