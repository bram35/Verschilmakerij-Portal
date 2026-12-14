<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            // Categorie voor ziekmeldingen/afwezigheid (gebruikt door het ziekmeldingformulier).
            $table->boolean('is_absence')->default(false)->after('admin_only');
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->boolean('pinned')->default(false)->after('body');
            $table->date('absent_from')->nullable()->after('pinned');
            $table->date('absent_until')->nullable()->after('absent_from');
        });

        Schema::create('post_reads', function (Blueprint $table) {
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at')->useCurrent();
            $table->primary(['post_id', 'user_id']);
        });

        $now = now();

        foreach ([
            ['name' => 'Mededelingen', 'admin_only' => false, 'is_absence' => false],
            ['name' => 'Ziekmeldingen', 'admin_only' => false, 'is_absence' => true],
            ['name' => 'Intern', 'admin_only' => true, 'is_absence' => false],
        ] as $category) {
            $existing = DB::table('categories')->where('name', $category['name'])->first();

            if ($existing) {
                DB::table('categories')->where('id', $existing->id)->update(['is_absence' => $category['is_absence']]);
            } else {
                DB::table('categories')->insert([...$category, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('post_reads');

        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn(['pinned', 'absent_from', 'absent_until']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('is_absence');
        });
    }
};
