<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('webhook_logs')) {
            Schema::create('webhook_logs', function (Blueprint $table) {
                $table->id();
                $table->string('event_id', 160)->unique();
                $table->string('provider', 40);
                $table->string('external_id', 120)->nullable()->index();
                $table->string('event_status', 40);
                $table->json('payload')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('mentor_payouts', function (Blueprint $table) {
            $table->unique(['class_session_id', 'payout_type'], 'mentor_payouts_session_type_unique');
        });
    }

    public function down(): void
    {
        Schema::table('mentor_payouts', function (Blueprint $table) {
            $table->dropUnique('mentor_payouts_session_type_unique');
        });

        Schema::dropIfExists('webhook_logs');
    }
};
