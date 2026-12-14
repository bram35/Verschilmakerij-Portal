<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'admin_only', 'is_absence'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'admin_only' => 'boolean',
            'is_absence' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * Only the categories the given user may see.
     *
     * @param  Builder<Category>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->is_admin) {
            $query->where('admin_only', false);
        }
    }

    /**
     * The category used by the ziekmelding form (created when it is missing).
     */
    public static function absence(): self
    {
        return static::query()->where('is_absence', true)->orderBy('id')->first()
            ?? static::create(['name' => 'Ziekmeldingen', 'admin_only' => false, 'is_absence' => true]);
    }
}
