<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Aanwezigheid uit Microsoft 365: we bewaren alleen wanneer iemand bezet of
 * afwezig is, nooit onderwerpen, plaatsen of deelnemers (AVG). Iedereen kan
 * dit voor zichzelf uitzetten.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('calendar_hidden')->default(false);
            $table->timestamp('calendar_synced_at')->nullable();
            $table->string('calendar_error')->nullable();
        });

        Schema::create('calendar_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->boolean('all_day')->default(false);
            $table->string('status', 20);
            $table->index(['user_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_blocks');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['calendar_hidden', 'calendar_synced_at', 'calendar_error']);
        });
    }
};
