<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'path', 'mime_type', 'size'])]
#[Hidden(['path'])]
class Attachment extends Model
{
    protected static function booted(): void
    {
        static::deleting(fn (Attachment $attachment) => Storage::disk('local')->delete($attachment->path));
    }

    /**
     * @return BelongsTo<Post, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
