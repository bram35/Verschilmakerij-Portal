<?php

use App\Models\CalendarBlock;
use App\Models\User;
use App\Support\Microsoft365Calendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // A Wednesday morning, so the next days are working days.
    $this->travelTo(CarbonImmutable::parse('2026-12-16 10:30', 'Europe/Amsterdam'));
});

function configureMs365(): void
{
    config(['portal.ms365' => ['tenant_id' => 'tenant-1', 'client_id' => 'client-1', 'client_secret' => 'secret-1']]);
}

/**
 * What Microsoft Graph getSchedule returns (times in UTC): Anna is off today, has a meeting
 * now and is away tomorrow afternoon; Piet's address is not known in Microsoft 365.
 */
function fakeGraph(): void
{
    Http::fake([
        'login.microsoftonline.com/*' => Http::response(['access_token' => 'token-123', 'expires_in' => 3599]),
        'graph.microsoft.com/*' => Http::response(['value' => [
            [
                'scheduleId' => 'anna@example.com',
                'scheduleItems' => [
                    ['status' => 'oof', 'subject' => 'Vrije dag', 'start' => ['dateTime' => '2026-12-15T23:00:00.0000000', 'timeZone' => 'UTC'], 'end' => ['dateTime' => '2026-12-16T23:00:00.0000000', 'timeZone' => 'UTC']],
                    ['status' => 'busy', 'subject' => 'Overleg', 'location' => 'Zaal 1', 'start' => ['dateTime' => '2026-12-16T09:00:00.0000000', 'timeZone' => 'UTC'], 'end' => ['dateTime' => '2026-12-16T10:00:00.0000000', 'timeZone' => 'UTC']],
                    ['status' => 'oof', 'subject' => 'Tandarts', 'start' => ['dateTime' => '2026-12-17T12:00:00.0000000', 'timeZone' => 'UTC'], 'end' => ['dateTime' => '2026-12-17T14:00:00.0000000', 'timeZone' => 'UTC']],
                    ['status' => 'free', 'subject' => 'Focustijd', 'start' => ['dateTime' => '2026-12-18T08:00:00.0000000', 'timeZone' => 'UTC'], 'end' => ['dateTime' => '2026-12-18T10:00:00.0000000', 'timeZone' => 'UTC']],
                ],
            ],
            [
                'scheduleId' => 'piet@example.com',
                'error' => ['message' => 'The user does not exist.', 'responseCode' => 'ErrorMailRecipientNotFound'],
            ],
        ]]),
    ]);
}

function annaAndPiet(): array
{
    return [
        User::factory()->create(['name' => 'Anna', 'email' => 'anna@example.com']),
        User::factory()->create(['name' => 'Piet', 'email' => 'piet@example.com']),
    ];
}

test('availability is read from microsoft 365 without subjects', function () {
    configureMs365();
    fakeGraph();
    [$anna, $piet] = annaAndPiet();

    $result = app(Microsoft365Calendar::class)->syncAll();

    expect($result)->toBe(['synced' => 1, 'failed' => 1]);

    $blocks = $anna->calendarBlocks()->orderBy('starts_at')->get();
    expect($blocks)->toHaveCount(3)
        ->and($blocks->pluck('status')->all())->toBe(['oof', 'busy', 'oof'])
        ->and($blocks[0]->all_day)->toBeTrue()
        ->and($blocks[1]->all_day)->toBeFalse()
        ->and($anna->fresh()->calendar_synced_at)->not->toBeNull()
        ->and($anna->fresh()->calendar_error)->toBeNull()
        ->and($piet->fresh()->calendar_error)->toContain('Geen agenda gevonden');

    // Nothing about what someone is doing ends up in the database.
    $stored = json_encode(DB::table('calendar_blocks')->get());
    expect($stored)->not->toContain('Tandarts')->not->toContain('Overleg')->not->toContain('Zaal');

    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'oauth2/v2.0/token')
        && $request['scope'] === 'https://graph.microsoft.com/.default'
        && $request['grant_type'] === 'client_credentials');
    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/calendar/getSchedule')
        && $request->hasHeader('Authorization', 'Bearer token-123')
        && $request['schedules'] === ['anna@example.com', 'piet@example.com']);
});

test('people who chose not to show their calendar are not asked for', function () {
    configureMs365();
    fakeGraph();
    [$anna, $piet] = annaAndPiet();
    $piet->forceFill(['calendar_hidden' => true])->save();

    app(Microsoft365Calendar::class)->syncAll();

    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/calendar/getSchedule')
        && $request['schedules'] === ['anna@example.com']);
});

test('nothing is sent when microsoft 365 is not set up', function () {
    Http::fake();
    annaAndPiet();

    expect(Microsoft365Calendar::configured())->toBeFalse();
    app(Microsoft365Calendar::class)->refreshWhenStale();

    Http::assertNothingSent();
    $this->artisan('portal:agenda')->assertFailed();
});

test('the command updates all calendars', function () {
    configureMs365();
    fakeGraph();
    annaAndPiet();

    $this->artisan('portal:agenda')->assertSuccessful();

    expect(CalendarBlock::count())->toBe(3);
});

test('calendars are only refreshed when they are old', function () {
    configureMs365();
    fakeGraph();
    annaAndPiet();
    $calendar = app(Microsoft365Calendar::class);

    $calendar->refreshWhenStale();
    $calendar->refreshWhenStale();

    Http::assertSentCount(2); // one token, one getSchedule
});

test('users can choose not to show their calendar, which removes what was stored', function () {
    configureMs365();
    fakeGraph();
    [$anna] = annaAndPiet();
    app(Microsoft365Calendar::class)->syncAll();

    $this->actingAs($anna)->put(route('calendar.update'), ['hidden' => true])->assertRedirect();

    $anna->refresh();
    expect($anna->calendar_hidden)->toBeTrue()
        ->and($anna->calendar_synced_at)->toBeNull()
        ->and($anna->calendarBlocks()->count())->toBe(0);

    $this->actingAs($anna)->get(route('calendar.edit'))
        ->assertInertia(fn (Assert $page) => $page->component('settings/agenda')
            ->where('hidden', true)
            ->where('configured', true));

    $this->actingAs($anna)->put(route('calendar.update'), ['hidden' => false])->assertRedirect();
    expect($anna->fresh()->calendar_hidden)->toBeFalse();
});

test('the presence page shows who is away, partly away or busy now', function () {
    configureMs365();
    fakeGraph();
    [$anna, $piet] = annaAndPiet();
    app(Microsoft365Calendar::class)->syncAll();

    $this->actingAs($piet)->get(route('presence.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('aanwezigheid')
            ->where('configured', true)
            ->where('myCalendarHidden', false)
            ->has('days', 5)
            ->where('people.0.name', 'Anna')
            ->where('people.0.linked', true)
            ->where('people.0.days.0.state', 'afwezig')
            ->where('people.0.days.1.state', 'deels-afwezig')
            ->where('people.0.days.1.label', '13:00–15:00')
            ->where('people.0.days.2.state', 'aanwezig')
            ->where('people.0.now', 'Bezet tot 11:00')
            ->where('people.1.name', 'Piet')
            ->where('people.1.linked', false)
            ->where('people.1.days.0.state', 'onbekend'));
});

test('the start page lists people who are away today', function () {
    configureMs365();
    fakeGraph();
    annaAndPiet();
    app(Microsoft365Calendar::class)->syncAll();

    $this->actingAs(User::factory()->create())->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('calendarToday', 1)
            ->where('calendarToday.0.name', 'Anna')
            ->where('calendarToday.0.state', 'afwezig'));
});
