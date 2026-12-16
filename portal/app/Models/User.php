<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $role
 * @property Carbon|null $deactivated_at
 * @property bool $calendar_hidden
 * @property Carbon|null $calendar_synced_at
 * @property string|null $calendar_error
 * @property-read bool $is_admin
 * @property-read bool $can_post
 * @property-read bool $is_active
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /** Kan berichten lezen. */
    public const ROLE_USER = 'gebruiker';

    /** Kan ook berichten en ziekmeldingen plaatsen. */
    public const ROLE_POSTER = 'poster';

    /** Kan alles, ook accounts en categorieën beheren. */
    public const ROLE_ADMIN = 'beheerder';

    public const ROLES = [self::ROLE_USER, self::ROLE_POSTER, self::ROLE_ADMIN];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    /** Stoplicht colours someone can pick for today. */
    public const LIGHTS = ['groen', 'oranje', 'rood'];

    /**
     * The stoplicht colour for today, or null when none was picked today.
     */
    public function lightToday(): ?string
    {
        $zone = config('portal.timezone');

        if ($this->light === null || $this->light_set_at === null) {
            return null;
        }

        return $this->light_set_at->setTimezone($zone)->isSameDay(now($zone)) ? $this->light : null;
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'deactivated_at' => 'datetime',
            'calendar_hidden' => 'boolean',
            'calendar_synced_at' => 'datetime',
            'light_set_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * @return Attribute<bool, never>
     */
    protected function isAdmin(): Attribute
    {
        return Attribute::get(fn (): bool => $this->role === self::ROLE_ADMIN);
    }

    /**
     * @return Attribute<bool, never>
     */
    protected function canPost(): Attribute
    {
        return Attribute::get(fn (): bool => in_array($this->role, [self::ROLE_POSTER, self::ROLE_ADMIN], true));
    }

    /**
     * @return Attribute<bool, never>
     */
    protected function isActive(): Attribute
    {
        return Attribute::get(fn (): bool => $this->deactivated_at === null);
    }

    /**
     * Only accounts that have not been deactivated.
     *
     * @param  Builder<User>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('deactivated_at');
    }

    /**
     * @return HasMany<UserFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(UserFile::class);
    }

    /**
     * @return HasMany<CalendarBlock, $this>
     */
    public function calendarBlocks(): HasMany
    {
        return $this->hasMany(CalendarBlock::class);
    }

    /**
     * Files other people shared with this user.
     *
     * @return BelongsToMany<UserFile, $this>
     */
    public function sharedFiles(): BelongsToMany
    {
        return $this->belongsToMany(UserFile::class, 'user_file_shares')->withTimestamps();
    }
}
