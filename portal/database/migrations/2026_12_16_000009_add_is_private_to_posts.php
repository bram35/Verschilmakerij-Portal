<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A post for specific people stays private, also when all of those people
 * are deleted later (before, it then became visible to everyone).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->boolean('is_private')->default(false);
        });

        DB::table('posts')
            ->whereIn('id', DB::table('post_recipients')->select('post_id'))
            ->update(['is_private' => true]);
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('is_private');
        });
    }
};
