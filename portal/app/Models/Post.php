<?php

namespace App\Models;

use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['category_id', 'user_id', 'title', 'body', 'pinned', 'is_private', 'absent_from', 'absent_until'])]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'pinned' => 'boolean',
            'is_private' => 'boolean',
            'absent_from' => 'date:Y-m-d',
            'absent_until' => 'date:Y-m-d',
        ];
    }

    /**
     * Users who have opened this post.
     *
     * @return BelongsToMany<User, $this>
     */
    public function readers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'post_reads')->withPivot('read_at');
    }

    public function markAsReadBy(User $user): void
    {
        $this->readers()->syncWithoutDetaching([$user->id => ['read_at' => now()]]);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The people a private post is meant for (besides its author and the beheerders).
     *
     * @return BelongsToMany<User, $this>
     */
    public function recipients(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'post_recipients');
    }

    /**
     * @return HasMany<Attachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    /**
     * Only the posts the given user may read.
     *
     * @param  Builder<Post>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->is_admin) {
            return;
        }

        $query->whereHas('category', fn (Builder $q) => $q->where('admin_only', false))
            ->where(fn (Builder $q) => $q
                ->where('posts.is_private', false)
                ->orWhereHas('recipients', fn (Builder $r) => $r->where('users.id', $user->id))
                ->orWhere('posts.user_id', $user->id));
    }

    public function isVisibleTo(User $user): bool
    {
        if ($user->is_admin) {
            return true;
        }

        if ($this->category->admin_only) {
            return false;
        }

        return $this->user_id === $user->id
            || ! $this->is_private
            || $this->recipients()->where('users.id', $user->id)->exists();
    }

    /**
     * Beheerders may change every post, posters only their own.
     */
    public function isManageableBy(User $user): bool
    {
        return $user->is_admin || ($user->can_post && $this->user_id === $user->id);
    }
}
