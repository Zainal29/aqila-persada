<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('branches', 'google_maps_url')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->string('google_maps_url', 500)->nullable()->after('lng');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('branches', 'google_maps_url')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->dropColumn('google_maps_url');
            });
        }
    }
};
