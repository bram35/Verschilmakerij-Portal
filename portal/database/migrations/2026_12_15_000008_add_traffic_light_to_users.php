<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Stoplicht: groen, oranje of rood. Only counts on the day it was set.
            $table->string('light', 10)->nullable();
            $table->timestamp('light_set_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['light', 'light_set_at']);
        });
    }
};
