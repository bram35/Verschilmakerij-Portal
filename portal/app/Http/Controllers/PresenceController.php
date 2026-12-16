<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Microsoft365Calendar;
use App\Support\Presence;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Wie is er?": who is there this week, based on everyone's Outlook calendar (Microsoft 365).
 */
class PresenceController extends Controller
{
    public function __invoke(Request $request, Microsoft365Calendar $calendar): Response
    {
        // Bring old calendars up to date after this page has been sent, so nobody has to wait.
        defer(fn () => $calendar->refreshWhenStale());

        $days = Presence::workingDays();
        $users = User::query()->active()->orderBy('name')->get();

        return Inertia::render('aanwezigheid', [
            'days' => $days->map(fn (CarbonImmutable $day) => [
                'date' => $day->toDateString(),
                'is_today' => $day->isToday(),
            ])->values(),
            'people' => Presence::forUsers($users, $days),
            'configured' => Microsoft365Calendar::configured(),
            'myLight' => $request->user()->lightToday(),
            'myCalendarHidden' => (bool) $request->user()->calendar_hidden,
        ]);
    }
}
