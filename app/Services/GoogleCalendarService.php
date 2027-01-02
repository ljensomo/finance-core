<?php

namespace App\Services;

use App\Models\BillingReminder;
use App\Models\GoogleCalendarConnection;
use App\Models\User;
use Carbon\Carbon;
use Google\Client;
use Google\Service\Calendar;
use Google\Service\Calendar\Event;
use Google\Service\Exception as GoogleServiceException;
use Google\Service\Oauth2;
use Illuminate\Support\Facades\Log;
use Throwable;

class GoogleCalendarService
{
    public function isConfigured(): bool
    {
        $cfg = config('services.google_calendar', []);

        return !empty($cfg['client_id'])
            && !empty($cfg['client_secret'])
            && !empty($cfg['redirect']);
    }

    public function getAuthUrl(string $state): string
    {
        $client = $this->makeClient();
        $client->setAccessType('offline');
        $client->setPrompt('consent select_account');
        $client->setIncludeGrantedScopes(true);
        $client->setState($state);
        $client->setScopes([
            Calendar::CALENDAR_READONLY,
            Calendar::CALENDAR_EVENTS,
            'https://www.googleapis.com/auth/userinfo.email',
        ]);

        return $client->createAuthUrl();
    }

    public function handleCallback(User $user, string $code): GoogleCalendarConnection
    {
        $client = $this->makeClient();
        $token = $client->fetchAccessTokenWithAuthCode($code);

        if (isset($token['error'])) {
            throw new \RuntimeException($token['error_description'] ?? $token['error']);
        }

        $client->setAccessToken($token);

        $email = null;
        try {
            $oauth2 = new Oauth2($client);
            $userInfo = $oauth2->userinfo->get();
            $email = $userInfo->getEmail();
        } catch (Throwable $e) {
            Log::warning('Unable to read Google userinfo email: ' . $e->getMessage());
        }

        $calendarSummary = 'Primary Calendar';
        try {
            $calendarService = new Calendar($client);
            $primary = $calendarService->calendars->get('primary');
            if ($primary && $primary->getSummary()) {
                $calendarSummary = $primary->getSummary();
            }
        } catch (Throwable $e) {
            Log::warning('Unable to read primary Google calendar summary: ' . $e->getMessage());
        }

        $existing = GoogleCalendarConnection::where('user_id', $user->id)->first();
        $expiresIn = (int) ($token['expires_in'] ?? 3600);

        return GoogleCalendarConnection::updateOrCreate(
            ['user_id' => $user->id],
            [
                'google_email'     => $email ?? $existing?->google_email,
                'calendar_id'      => $existing?->calendar_id ?: 'primary',
                'calendar_summary' => $existing?->calendar_summary ?: $calendarSummary,
                'access_token'     => $token['access_token'] ?? $existing?->access_token,
                'refresh_token'    => $token['refresh_token'] ?? $existing?->refresh_token,
                'token_expires_at' => Carbon::now()->addSeconds(max(60, $expiresIn - 60)),
            ]
        );
    }

    public function disconnect(User $user): void
    {
        $connection = GoogleCalendarConnection::where('user_id', $user->id)->first();
        if (!$connection) {
            return;
        }

        try {
            if ($connection->access_token) {
                $client = $this->makeClient();
                $client->revokeToken($connection->access_token);
            }
        } catch (Throwable $e) {
            Log::info('Google token revoke skipped: ' . $e->getMessage());
        }

        $connection->delete();

        BillingReminder::where('user_id', $user->id)->update([
            'google_event_id' => null,
            'sync_error'      => null,
        ]);
    }

    /**
     * @return array<int, array{id: string, summary: string, primary: bool}>
     */
    public function listCalendars(User $user): array
    {
        $connection = GoogleCalendarConnection::where('user_id', $user->id)->first();
        if (!$connection || !$connection->isConnected()) {
            return [];
        }

        $client = $this->getAuthorizedClient($connection);
        $calendarService = new Calendar($client);
        $list = $calendarService->calendarList->listCalendarList(['minAccessRole' => 'writer']);

        $items = [];
        foreach ($list->getItems() as $entry) {
            $items[] = [
                'id'      => $entry->getId(),
                'summary' => $entry->getSummary(),
                'primary' => (bool) $entry->getPrimary(),
            ];
        }

        return $items;
    }

    /**
     * Build the Google Calendar Event payload for a billing reminder.
     *
     * @return array<string, mixed>
     */
    public function buildEventPayload(BillingReminder $reminder): array
    {
        $amount = (float) $reminder->amount;
        $summary = $amount > 0
            ? sprintf('%s (₱%s)', $reminder->title, number_format($amount, 2))
            : $reminder->title;

        $descriptionLines = [];
        if ($reminder->notes) {
            $descriptionLines[] = trim($reminder->notes);
        }
        $descriptionLines[] = 'Type: ' . ($reminder->billing_type === 'recurring'
            ? 'Recurring (' . ucfirst((string) $reminder->recurrence_frequency) . ')'
            : 'One-Time Billing');
        if ($amount > 0) {
            $descriptionLines[] = 'Amount: ₱' . number_format($amount, 2);
        }
        $descriptionLines[] = 'Managed by Finance Core';

        $startDate = $reminder->due_date->copy()->startOfDay();
        $endDate = $startDate->copy()->addDay();

        $reminderDays = max(0, (int) $reminder->reminder_days_before);

        $payload = [
            'summary'     => $summary,
            'description' => implode("\n", $descriptionLines),
            'start'       => ['date' => $startDate->format('Y-m-d')],
            'end'         => ['date' => $endDate->format('Y-m-d')],
            'reminders'   => [
                'useDefault' => false,
                'overrides'  => [
                    [
                        'method'  => 'popup',
                        'minutes' => $reminderDays * 1440,
                    ],
                ],
            ],
        ];

        $rrule = $this->buildRrule($reminder);
        if ($rrule !== null) {
            $payload['recurrence'] = [$rrule];
        }

        return $payload;
    }

    public function buildRrule(BillingReminder $reminder): ?string
    {
        if ($reminder->billing_type !== 'recurring' || empty($reminder->recurrence_frequency)) {
            return null;
        }

        $base = match ($reminder->recurrence_frequency) {
            'weekly'    => 'RRULE:FREQ=WEEKLY',
            'monthly'   => 'RRULE:FREQ=MONTHLY',
            'quarterly' => 'RRULE:FREQ=MONTHLY;INTERVAL=3',
            'yearly'    => 'RRULE:FREQ=YEARLY',
            default     => 'RRULE:FREQ=MONTHLY',
        };

        if ($reminder->recurrence_end_date) {
            $base .= ';UNTIL=' . $reminder->recurrence_end_date->format('Ymd');
        }

        return $base;
    }

    /**
     * Sync a single billing reminder to Google Calendar without throwing on API/auth errors.
     *
     * @return array{synced: bool, skipped?: bool, error?: string|null}
     */
    public function syncReminder(BillingReminder $reminder): array
    {
        if (!$reminder->sync_to_google || !$reminder->is_active) {
            if ($reminder->google_event_id) {
                $this->deleteReminderEvent($reminder);
            }

            $reminder->sync_error = null;
            $reminder->save();

            return ['synced' => false, 'skipped' => true, 'error' => null];
        }

        if (!$this->isConfigured()) {
            $message = 'Google Calendar OAuth credentials are not configured on the server.';
            $reminder->sync_error = $message;
            $reminder->save();

            return ['synced' => false, 'error' => $message];
        }

        $connection = GoogleCalendarConnection::where('user_id', $reminder->user_id)->first();
        if (!$connection || !$connection->isConnected()) {
            $message = 'Google Calendar account is not connected.';
            $reminder->sync_error = $message;
            $reminder->save();

            return ['synced' => false, 'error' => $message];
        }

        try {
            $client = $this->getAuthorizedClient($connection);
            $calendarService = new Calendar($client);
            $calendarId = $connection->calendar_id ?: 'primary';
            $event = new Event($this->buildEventPayload($reminder));

            if ($reminder->google_event_id) {
                try {
                    $updated = $calendarService->events->update($calendarId, $reminder->google_event_id, $event);
                    $reminder->google_event_id = $updated->getId();
                } catch (GoogleServiceException $e) {
                    if (in_array((int) $e->getCode(), [404, 410], true)) {
                        $created = $calendarService->events->insert($calendarId, $event);
                        $reminder->google_event_id = $created->getId();
                    } else {
                        throw $e;
                    }
                }
            } else {
                $created = $calendarService->events->insert($calendarId, $event);
                $reminder->google_event_id = $created->getId();
            }

            $now = Carbon::now();
            $reminder->last_synced_at = $now;
            $reminder->sync_error = null;
            $reminder->save();

            $connection->last_synced_at = $now;
            $connection->save();

            return ['synced' => true, 'error' => null];
        } catch (Throwable $e) {
            $message = $this->formatApiError($e);
            Log::warning('Google Calendar sync failed for billing reminder #' . $reminder->id . ': ' . $message);

            $reminder->sync_error = $message;
            $reminder->save();

            return ['synced' => false, 'error' => $message];
        }
    }

    public function deleteReminderEvent(BillingReminder $reminder): void
    {
        if (!$reminder->google_event_id || !$this->isConfigured()) {
            return;
        }

        $connection = GoogleCalendarConnection::where('user_id', $reminder->user_id)->first();
        if (!$connection || !$connection->isConnected()) {
            return;
        }

        try {
            $client = $this->getAuthorizedClient($connection);
            $calendarService = new Calendar($client);
            $calendarService->events->delete($connection->calendar_id ?: 'primary', $reminder->google_event_id);
        } catch (Throwable $e) {
            Log::info('Google Calendar event delete skipped for #' . $reminder->id . ': ' . $e->getMessage());
        }

        $reminder->google_event_id = null;
        $reminder->save();
    }

    /**
     * @return array{synced: int, failed: int, errors: array<int, string>}
     */
    public function syncAllForUser(User $user): array
    {
        $reminders = BillingReminder::where('user_id', $user->id)
            ->where('sync_to_google', true)
            ->where('is_active', true)
            ->get();

        $synced = 0;
        $failed = 0;
        $errors = [];

        foreach ($reminders as $reminder) {
            $result = $this->syncReminder($reminder);
            if ($result['synced']) {
                $synced++;
            } elseif (!($result['skipped'] ?? false)) {
                $failed++;
                if (!empty($result['error'])) {
                    $errors[] = $reminder->title . ': ' . $result['error'];
                }
            }
        }

        return [
            'synced' => $synced,
            'failed' => $failed,
            'errors' => $errors,
        ];
    }

    protected function getAuthorizedClient(GoogleCalendarConnection $connection): Client
    {
        $client = $this->makeClient();
        $client->setAccessToken([
            'access_token'  => $connection->access_token,
            'refresh_token' => $connection->refresh_token,
            'expires_in'    => $connection->token_expires_at
                ? max(0, Carbon::now()->diffInSeconds($connection->token_expires_at, false))
                : 0,
        ]);

        if ($client->isAccessTokenExpired()) {
            if (!$connection->refresh_token) {
                throw new \RuntimeException('Google authorization expired. Please reconnect your Google account.');
            }

            $refreshed = $client->fetchAccessTokenWithRefreshToken($connection->refresh_token);
            if (isset($refreshed['error'])) {
                throw new \RuntimeException($refreshed['error_description'] ?? 'Google authorization was revoked. Please reconnect.');
            }

            $connection->access_token = $refreshed['access_token'] ?? $connection->access_token;
            if (!empty($refreshed['refresh_token'])) {
                $connection->refresh_token = $refreshed['refresh_token'];
            }
            $connection->token_expires_at = Carbon::now()->addSeconds(max(60, (int) ($refreshed['expires_in'] ?? 3600) - 60));
            $connection->save();

            $client->setAccessToken($refreshed);
        }

        return $client;
    }

    protected function makeClient(): Client
    {
        $cfg = config('services.google_calendar', []);
        $client = new Client();
        $client->setApplicationName(config('app.name', 'Finance Core'));
        $client->setClientId((string) ($cfg['client_id'] ?? ''));
        $client->setClientSecret((string) ($cfg['client_secret'] ?? ''));
        $client->setRedirectUri((string) ($cfg['redirect'] ?? ''));

        return $client;
    }

    protected function formatApiError(Throwable $e): string
    {
        $msg = $e->getMessage();
        $decoded = json_decode($msg, true);
        if (is_array($decoded) && isset($decoded['error']['message'])) {
            return (string) $decoded['error']['message'];
        }

        return $msg !== '' ? mb_substr($msg, 0, 240) : 'Unexpected Google Calendar error.';
    }
}
