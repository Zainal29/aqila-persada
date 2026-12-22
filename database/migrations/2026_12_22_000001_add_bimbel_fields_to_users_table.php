<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone_wa', 30)->nullable()->index()->after('email');
            $table->unsignedTinyInteger('unpaid_fail_count')->default(0)->after('phone_wa');
            $table->timestamp('blocked_at')->nullable()->after('unpaid_fail_count');
            $table->string('blocked_reason')->nullable()->after('blocked_at');
            $table->boolean('is_legacy_data')->default(false)->after('blocked_reason');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone_wa',
                'unpaid_fail_count',
                'blocked_at',
                'blocked_reason',
                'is_legacy_data',
            ]);
        });
    }
};
