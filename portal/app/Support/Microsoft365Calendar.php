<?php

namespace App\Support;

use App\Models\CalendarBlock;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Reads everyone's availability (free/busy) from Microsoft 365 with one app
 * registration, so nobody has to link anything themselves. Only times and the
 * kind of block (busy, away, elsewhere) are stored; subjects, places and
 * attendees are never stored.
 *
 * Accounts are matched on e-mail address: the portal e-mail must be the Microsoft 365 address.
 */
class Microsoft365Calendar
{
    public const DAYS_AHEAD = 21;

    /** Microsoft accepts a limited number of mailboxes per request; stay well below it. */
    private const BATCH = 20;

    private const GRAPH = 'https://graph.microsoft.com/v1.0';

    public static function configured(): bool
    {
        $config = config('portal.ms365');

        return filled($config['tenant_id']) && filled($config['client_id']) && filled($config['client_secret']);
    }

    /**
     * Update the availability of everyone (who did not switch it off).
     *
     * @return array{synced: int, failed: int}
     */
    public function syncAll(): array
    {
        if (! self::configured()) {
            return ['synced' => 0, 'failed' => 0];
        }

        $result = ['synced' => 0, 'failed' => 0];

        User::query()
            ->active()
            ->where('calendar_hidden', false)
            ->orderBy('id')
            ->get()
            ->chunk(self::BATCH)
            ->each(function (Collection $users) use (&$result) {
                $batch = $this->syncBatch($users->values());
                $result['synced'] += $batch['synced'];
                $result['failed'] += $batch['failed'];
            });

        Cache::put('ms365-calendar-synced-at', now()->getTimestamp());

        return $result;
    }

    /**
     * Update everyone when the last update is older than a few minutes. Called after pages
     * have been sent, so the portal also stays up to date without a cron job.
     */
    public function refreshWhenStale(int $minutes = 15): void
    {
        if (! self::configured()) {
            return;
        }

        $last = Cache::get('ms365-calendar-synced-at');

        if ($last !== null && $last > now()->subMinutes($minutes)->getTimestamp()) {
            return;
        }

        $lock = Cache::lock('ms365-calendar-sync', 120);

        if (! $lock->get()) {
            return;
        }

        try {
            $this->syncAll();
        } catch (Throwable $e) {
            Log::warning('Agenda\'s uit Microsoft 365 bijwerken mislukt: '.$e->getMessage());
            Cache::put('ms365-calendar-synced-at', now()->getTimestamp());
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  Collection<int, User>  $users
     * @return array{synced: int, failed: int}
     */
    private function syncBatch(Collection $users): array
    {
        $zone = config('portal.timezone');
        $from = CarbonImmutable::now($zone)->startOfDay();
        $until = $from->addDays(self::DAYS_AHEAD);
        $emails = $users->pluck('email')->map(fn (string $email) => strtolower($email));

        // Ask through a mailbox that worked before; an address unknown to Microsoft 365 would fail the whole request.
        $mailboxes = $users
            ->sortBy(fn (User $user) => $user->calendar_synced_at !== null && $user->calendar_error === null ? 0 : 1)
            ->pluck('email')
            ->map(fn (string $email) => strtolower($email))
            ->values();

        $schedules = $this->getSchedule($emails, $mailboxes, $from, $until);
        $byEmail = $users->keyBy(fn (User $user) => strtolower($user->email));
        $result = ['synced' => 0, 'failed' => 0];

        foreach ($schedules as $schedule) {
            $user = $byEmail->get(strtolower($schedule['scheduleId'] ?? ''));

            if ($user === null) {
                continue;
            }

            if (isset($schedule['error'])) {
                $user->calendarBlocks()->delete();
                $user->forceFill([
                    'calendar_error' => 'Geen agenda gevonden in Microsoft 365 voor dit e-mailadres.',
                    'calendar_synced_at' => now(),
                ])->save();
                $result['failed']++;

                continue;
            }

            $blocks = $this->blocks($schedule['scheduleItems'] ?? [], $zone);

            DB::transaction(function () use ($user, $blocks) {
                $user->calendarBlocks()->delete();

                foreach (array_chunk($blocks, 200) as $chunk) {
                    CalendarBlock::insert(array_map(fn (array $b) => [...$b, 'user_id' => $user->id], $chunk));
                }

                $user->forceFill(['calendar_error' => null, 'calendar_synced_at' => now()])->save();
            });

            $result['synced']++;
        }

        return $result;
    }

    /**
     * @param  Collection<int, string>  $emails
     * @param  Collection<int, string>  $mailboxes  in the order to try them
     * @return array<int, array<string, mixed>>
     */
    private function getSchedule(Collection $emails, Collection $mailboxes, CarbonImmutable $from, CarbonImmutable $until): array
    {
        $body = [
            'schedules' => $emails->all(),
            'startTime' => ['dateTime' => $from->utc()->format('Y-m-d\TH:i:s'), 'timeZone' => 'UTC'],
            'endTime' => ['dateTime' => $until->utc()->format('Y-m-d\TH:i:s'), 'timeZone' => 'UTC'],
            'availabilityViewInterval' => 60,
        ];

        // App-only calls need a mailbox in the path; any mailbox of the organisation will do.
        $lastError = null;

        foreach ($mailboxes->take(3) as $mailbox) {
            $response = Http::withToken($this->token())
                ->withHeaders(['Prefer' => 'outlook.timezone="UTC"'])
                ->timeout(30)
                ->post(self::GRAPH.'/users/'.rawurlencode($mailbox).'/calendar/getSchedule', $body);

            if ($response->successful()) {
                return $response->json('value', []);
            }

            $lastError = $response;

            if ($response->status() !== 404) {
                break;
            }
        }

        $lastError?->throw();

        return [];
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array{starts_at: string, ends_at: string, all_day: bool, status: string}>
     */
    private function blocks(array $items, string $zone): array
    {
        $blocks = [];

        foreach ($items as $item) {
            $status = match ($item['status'] ?? null) {
                'oof' => CalendarBlock::AWAY,
                'workingElsewhere' => CalendarBlock::ELSEWHERE,
                'tentative' => CalendarBlock::TENTATIVE,
                'busy' => CalendarBlock::BUSY,
                default => null,
            };

            if ($status === null || ! isset($item['start']['dateTime'], $item['end']['dateTime'])) {
                continue;
            }

            $start = CarbonImmutable::parse($item['start']['dateTime'], 'UTC');
            $end = CarbonImmutable::parse($item['end']['dateTime'], 'UTC');

            if ($end <= $start) {
                continue;
            }

            $localStart = $start->setTimezone($zone);
            $localEnd = $end->setTimezone($zone);

            $blocks[] = [
                'starts_at' => $start->toDateTimeString(),
                'ends_at' => $end->toDateTimeString(),
                // Whole days (e.g. a day off) start and end at midnight.
                'all_day' => $localStart->format('H:i') === '00:00' && $localEnd->format('H:i') === '00:00',
                'status' => $status,
            ];
        }

        return $blocks;
    }

    private function token(): string
    {
        $config = config('portal.ms365');

        return Cache::remember('ms365-token', now()->addMinutes(50), function () use ($config) {
            $response = Http::asForm()
                ->timeout(20)
                ->post("https://login.microsoftonline.com/{$config['tenant_id']}/oauth2/v2.0/token", [
                    'client_id' => $config['client_id'],
                    'client_secret' => $config['client_secret'],
                    'scope' => 'https://graph.microsoft.com/.default',
                    'grant_type' => 'client_credentials',
                ]);

            if (! $response->successful()) {
                throw new RequestException($response);
            }

            return $response->json('access_token');
        });
    }
}
