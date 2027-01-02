<?php

namespace App\Http\Controllers;

use App\Models\GoogleCalendarConnection;
use App\Services\GoogleCalendarService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

class GoogleCalendarController extends Controller
{
    public function __construct(private readonly GoogleCalendarService $googleCalendarService)
    {
    }

    public function status()
    {
        $connection = GoogleCalendarConnection::where('user_id', Auth::id())->first();

        return response()->json([
            'configured'       => $this->googleCalendarService->isConfigured(),
            'connected'        => (bool) ($connection && $connection->isConnected()),
            'google_email'     => $connection?->google_email,
            'calendar_id'      => $connection?->calendar_id ?: 'primary',
            'calendar_summary' => $connection?->calendar_summary,
            'last_synced_at'   => $connection?->last_synced_at?->toIso8601String(),
        ]);
    }

    public function connect(Request $request)
    {
        if (!$this->googleCalendarService->isConfigured()) {
            return response()->json([
                'message' => 'Google Calendar OAuth credentials (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET) are not configured on the server.',
            ], 422);
        }

        $state = Str::random(40);
        $request->session()->put('google_calendar_oauth_state', [
            'state'   => $state,
            'user_id' => Auth::id(),
        ]);

        return response()->json([
            'url' => $this->googleCalendarService->getAuthUrl($state),
        ]);
    }

    public function callback(Request $request)
    {
        if ($request->filled('error')) {
            return redirect('/calendar?google_error=' . urlencode((string) $request->input('error')));
        }

        $sessionState = $request->session()->pull('google_calendar_oauth_state');
        $incomingState = (string) $request->input('state');
        $code = (string) $request->input('code');

        if (
            !is_array($sessionState)
            || empty($sessionState['state'])
            || !hash_equals((string) $sessionState['state'], $incomingState)
            || (int) ($sessionState['user_id'] ?? 0) !== (int) Auth::id()
            || $code === ''
        ) {
            return redirect('/calendar?google_error=' . urlencode('Invalid or expired Google OAuth session. Please try connecting again.'));
        }

        try {
            $this->googleCalendarService->handleCallback($request->user(), $code);

            return redirect('/calendar?google_connected=1');
        } catch (Throwable $e) {
            return redirect('/calendar?google_error=' . urlencode($e->getMessage()));
        }
    }

    public function calendars()
    {
        $connection = GoogleCalendarConnection::where('user_id', Auth::id())->first();
        if (!$connection || !$connection->isConnected()) {
            return response()->json(['message' => 'Google Calendar is not connected.'], 422);
        }

        try {
            return response()->json([
                'calendars' => $this->googleCalendarService->listCalendars(Auth::user()),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'message' => $e->getMessage() ?: 'Could not load Google Calendars.',
            ], 422);
        }
    }

    public function updateSettings(Request $request)
    {
        $connection = GoogleCalendarConnection::where('user_id', Auth::id())->first();
        if (!$connection || !$connection->isConnected()) {
            return response()->json(['message' => 'Google Calendar is not connected.'], 422);
        }

        $validated = $request->validate([
            'calendar_id'      => ['required', 'string', 'max:255'],
            'calendar_summary' => ['nullable', 'string', 'max:255'],
        ]);

        $connection->calendar_id = $validated['calendar_id'];
        if (array_key_exists('calendar_summary', $validated)) {
            $connection->calendar_summary = $validated['calendar_summary'];
        }
        $connection->save();

        return response()->json($connection);
    }

    public function syncAll()
    {
        if (!$this->googleCalendarService->isConfigured()) {
            return response()->json([
                'message' => 'Google Calendar OAuth credentials are not configured on the server.',
            ], 422);
        }

        $connection = GoogleCalendarConnection::where('user_id', Auth::id())->first();
        if (!$connection || !$connection->isConnected()) {
            return response()->json([
                'message' => 'Please connect your Google Calendar account first.',
            ], 422);
        }

        $result = $this->googleCalendarService->syncAllForUser(Auth::user());

        return response()->json($result);
    }

    public function disconnect()
    {
        $this->googleCalendarService->disconnect(Auth::user());

        return response()->json(['message' => 'Google Calendar disconnected.']);
    }
}
