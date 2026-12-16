<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Support\Microsoft365Calendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Your own choice: show your availability from Outlook under "Wie is er?" or not.
 */
class CalendarController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('settings/agenda', [
            'configured' => Microsoft365Calendar::configured(),
            'hidden' => (bool) $user->calendar_hidden,
            'syncedAt' => $user->calendar_synced_at,
            'error' => $user->calendar_error,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['hidden' => ['required', 'boolean']]);
        $user = $request->user();
        $hidden = (bool) $data['hidden'];

        $user->forceFill(['calendar_hidden' => $hidden])->save();

        if ($hidden) {
            // Nothing of your calendar stays in the portal.
            $user->calendarBlocks()->delete();
            $user->forceFill(['calendar_synced_at' => null, 'calendar_error' => null])->save();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $hidden
            ? 'Je agenda wordt niet meer getoond.'
            : 'Je agenda wordt weer getoond. Het kan een kwartier duren voor het zichtbaar is.']);

        return back();
    }
}
