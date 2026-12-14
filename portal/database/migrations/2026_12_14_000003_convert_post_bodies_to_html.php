<?php

use App\Support\RichText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Berichten zijn nu opgemaakte tekst (HTML). Zet bestaande platte tekst om.
     */
    public function up(): void
    {
        DB::table('posts')->whereNotNull('body')->orderBy('id')->each(function (object $post) {
            DB::table('posts')->where('id', $post->id)->update([
                'body' => RichText::fromPlainText($post->body),
            ]);
        });
    }

    public function down(): void
    {
        DB::table('posts')->whereNotNull('body')->orderBy('id')->each(function (object $post) {
            DB::table('posts')->where('id', $post->id)->update([
                'body' => RichText::toPlainText($post->body),
            ]);
        });
    }
};
