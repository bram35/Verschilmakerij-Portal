<?php

namespace App\Support;

use App\Models\CalendarBlock;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Works out from the linked calendars who is there on which (working) day.
 */
class Presence
{
    /** Working hours used to decide between "afwezig" and "deels afwezig". */
    private const DAY_START = '08:30';

    private const DAY_END = '17:30';

    /**
     * The next working days (Monday to Friday), starting today.
     *
     * @return Collection<int, CarbonImmutable>
     */
    public static function workingDays(int $count = 5): Collection
    {
        $day = CarbonImmutable::now(config('portal.timezone'))->startOfDay();
        $days = collect();

        while ($days->count() < $count) {
            if (! $day->isWeekend()) {
                $days->push($day);
            }

            $day = $day->addDay();
        }

        return $days;
    }

    /**
     * @param  Collection<int, User>  $users
     * @param  Collection<int, CarbonImmutable>  $days
     * @return Collection<int, array<string, mixed>>
     */
    public static function forUsers(Collection $users, Collection $days): Collection
    {
        $zone = config('portal.timezone');
        $first = $days->first();
        $last = $days->last()->addDay();

        $blocks = CalendarBlock::query()
            ->whereIn('user_id', $users->pluck('id'))
            ->where('starts_at', '<', $last->utc())
            ->where('ends_at', '>', $first->utc())
            ->get()
            ->groupBy('user_id');

        $now = CarbonImmutable::now($zone);

        return $users->map(function (User $user) use ($blocks, $days, $now, $zone) {
            $linked = ! $user->calendar_hidden && $user->calendar_synced_at !== null && $user->calendar_error === null;
            /** @var Collection<int, CalendarBlock> $mine */
            $mine = $blocks->get($user->id, collect());

            return [
                'id' => $user->id,
                'name' => $user->name,
                'linked' => $linked,
                'days' => $days->map(fn (CarbonImmutable $day) => $linked
                    ? self::day($mine, $day, $zone)
                    : ['state' => 'onbekend', 'label' => null])->values(),
                'now' => $linked ? self::now($mine, $now, $zone) : null,
                'light' => $user->lightToday(),
            ];
        })->values();
    }

    /**
     * @param  Collection<int, CalendarBlock>  $blocks
     * @return array{state: string, label: string|null}
     */
    private static function day(Collection $blocks, CarbonImmutable $day, string $zone): array
    {
        $start = $day->setTimeFromTimeString(self::DAY_START);
        $end = $day->setTimeFromTimeString(self::DAY_END);
        $workMinutes = $start->diffInMinutes($end);

        foreach ([CalendarBlock::AWAY => 'afwezig', CalendarBlock::ELSEWHERE => 'elders'] as $status => $state) {
            $overlapping = $blocks->filter(fn (CalendarBlock $b) => $b->status === $status
                && $b->starts_at < $end && $b->ends_at > $start);

            if ($overlapping->isEmpty()) {
                continue;
            }

            $minutes = $overlapping->sum(fn (CalendarBlock $b) => (int) max($b->starts_at, $start->utc())
                ->diffInMinutes(min($b->ends_at, $end->utc())));

            if ($minutes >= $workMinutes * 0.75 || $overlapping->contains->all_day) {
                return ['state' => $state, 'label' => null];
            }

            $from = $overlapping->min('starts_at')->setTimezone($zone);
            $until = $overlapping->max('ends_at')->setTimezone($zone);

            return [
                'state' => 'deels-'.$state,
                'label' => $from->format('H:i').'–'.$until->format('H:i'),
            ];
        }

        return ['state' => 'aanwezig', 'label' => null];
    }

    /**
     * "Bezet tot 14:30" when someone is in an appointment right now.
     *
     * @param  Collection<int, CalendarBlock>  $blocks
     */
    private static function now(Collection $blocks, CarbonImmutable $now, string $zone): ?string
    {
        $current = $blocks
            ->filter(fn (CalendarBlock $b) => ! $b->all_day
                && in_array($b->status, [CalendarBlock::BUSY, CalendarBlock::TENTATIVE], true)
                && $b->starts_at <= $now && $b->ends_at > $now)
            ->sortByDesc('ends_at')
            ->first();

        return $current === null ? null : 'Bezet tot '.$current->ends_at->setTimezone($zone)->format('H:i');
    }
}
