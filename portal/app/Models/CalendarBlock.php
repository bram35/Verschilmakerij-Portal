<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A period in someone's calendar: only when and how busy, never what (AVG).
 *
 * @property string $status busy, oof (afwezig), tentative or elsewhere (elders aan het werk)
 */
#[Fillable(['user_id', 'starts_at', 'ends_at', 'all_day', 'status'])]
class CalendarBlock extends Model
{
    public $timestamps = false;

    public const BUSY = 'busy';

    public const AWAY = 'oof';

    public const TENTATIVE = 'tentative';

    public const ELSEWHERE = 'elsewhere';

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'all_day' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
