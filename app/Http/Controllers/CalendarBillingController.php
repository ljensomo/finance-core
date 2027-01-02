<?php

namespace App\Http\Controllers;

use App\Models\BillingReminder;
use App\Models\BillingReminderOccurrence;
use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\Category;
use App\Models\Transaction;
use App\Services\BillingScheduleService;
use App\Services\GoogleCalendarService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CalendarBillingController extends Controller
{
    public function __construct(
        private readonly BillingScheduleService $scheduleService,
        private readonly GoogleCalendarService $googleCalendarService
    ) {
    }

    public function list(Request $request)
    {
        $reminders = BillingReminder::with('category')
            ->where('user_id', Auth::id())
            ->orderBy('due_date')
            ->orderBy('title')
            ->get();

        return response()->json($reminders);
    }

    public function occurrences(Request $request)
    {
        $validated = $request->validate([
            'month'            => ['nullable', 'date_format:Y-m'],
            'start'            => ['nullable', 'date'],
            'end'              => ['nullable', 'date', 'after_or_equal:start'],
            'include_inactive' => ['nullable', 'boolean'],
        ]);

        if (!empty($validated['start']) && !empty($validated['end'])) {
            $windowStart = Carbon::parse($validated['start'])->startOfDay();
            $windowEnd = Carbon::parse($validated['end'])->startOfDay();
        } elseif (!empty($validated['month'])) {
            $monthDate = Carbon::createFromFormat('Y-m', $validated['month'])->startOfMonth();
            $windowStart = $monthDate->copy()->startOfMonth();
            $windowEnd = $monthDate->copy()->endOfMonth();
        } else {
            $windowStart = Carbon::now()->startOfMonth();
            $windowEnd = Carbon::now()->endOfMonth();
        }

        $result = $this->scheduleService->expandForWindow(
            Auth::id(),
            $windowStart,
            $windowEnd,
            null,
            $request->boolean('include_inactive')
        );

        return response()->json([
            'start_date'  => $windowStart->toDateString(),
            'end_date'    => $windowEnd->toDateString(),
            'occurrences' => $result['occurrences'],
            'summary'     => $result['summary'],
        ]);
    }

    public function show(string $id)
    {
        $reminder = BillingReminder::with('category')
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        return response()->json($reminder);
    }

    public function store(Request $request)
    {
        $validated = $this->validateReminder($request);

        $reminder = BillingReminder::create([
            ...$validated,
            'user_id' => Auth::id(),
        ]);

        $syncResult = ['synced' => false, 'skipped' => true, 'error' => null];
        if ($reminder->sync_to_google && $reminder->is_active) {
            $syncResult = $this->googleCalendarService->syncReminder($reminder);
        }

        $reminder->load('category');

        return response()->json([
            'reminder'    => $reminder,
            'google_sync' => $syncResult,
        ], 201);
    }

    public function update(Request $request, string $id)
    {
        $reminder = BillingReminder::where('user_id', Auth::id())->findOrFail($id);
        $validated = $this->validateReminder($request);

        $reminder->fill($validated);
        $reminder->save();

        $syncResult = ['synced' => false, 'skipped' => true, 'error' => null];
        if ($reminder->sync_to_google || $reminder->google_event_id) {
            $syncResult = $this->googleCalendarService->syncReminder($reminder);
        }

        $reminder->load('category');

        return response()->json([
            'reminder'    => $reminder,
            'google_sync' => $syncResult,
        ]);
    }

    public function destroy(string $id)
    {
        $reminder = BillingReminder::where('user_id', Auth::id())->findOrFail($id);

        $this->googleCalendarService->deleteReminderEvent($reminder);
        $reminder->delete();

        return response()->json(['message' => 'Billing reminder deleted successfully.']);
    }

    public function updateOccurrenceStatus(Request $request, string $id)
    {
        $userId = Auth::id();
        $reminder = BillingReminder::where('user_id', $userId)->findOrFail($id);

        $validated = $request->validate([
            'occurrence_date'    => ['required', 'date'],
            'status'             => ['required', Rule::in(['pending', 'paid', 'skipped'])],
            'record_transaction' => ['nullable', 'boolean'],
            'budget_id'          => [
                'nullable',
                'integer',
                Rule::exists('budgets', 'id')->where(fn ($q) => $q->where('user_id', $userId)),
            ],
            'budget_item_id'     => [
                'nullable',
                'integer',
                Rule::exists('budget_items', 'id')->where(function ($q) use ($request, $userId) {
                    if ($request->filled('budget_id')) {
                        $q->where('budget_id', $request->input('budget_id'));
                    }
                    $q->whereIn('budget_id', Budget::where('user_id', $userId)->select('id'));
                }),
            ],
        ]);

        $occurrenceDate = Carbon::parse($validated['occurrence_date'])->format('Y-m-d');
        $status = $validated['status'];

        $occurrence = DB::transaction(function () use ($reminder, $userId, $occurrenceDate, $status, $validated, $request) {
            $occurrence = BillingReminderOccurrence::firstOrNew([
                'billing_reminder_id' => $reminder->id,
                'occurrence_date'     => $occurrenceDate,
            ]);
            $occurrence->user_id = $userId;
            $occurrence->status = $status;

            if ($status === 'paid') {
                $occurrence->paid_at = now();

                if ($request->boolean('record_transaction') && !$occurrence->transaction_id && (float) $reminder->amount > 0) {
                    $budgetId = !empty($validated['budget_id'])
                        ? Budget::where('user_id', $userId)->where('id', $validated['budget_id'])->value('id')
                        : null;

                    $budgetItemId = null;
                    if (!empty($validated['budget_item_id'])) {
                        $itemQuery = BudgetItem::where('id', $validated['budget_item_id'])
                            ->whereHas('budget', fn ($q) => $q->where('user_id', $userId));
                        if ($budgetId) {
                            $itemQuery->where('budget_id', $budgetId);
                        }
                        $matchedItem = $itemQuery->first();
                        if ($matchedItem) {
                            $budgetItemId = $matchedItem->id;
                            $budgetId = $budgetId ?: $matchedItem->budget_id;
                        }
                    }

                    $transaction = Transaction::create([
                        'user_id'        => $userId,
                        'type'           => 2, // Expense
                        'amount'         => $reminder->amount,
                        'date'           => $occurrenceDate,
                        'description'    => $reminder->title,
                        'category_id'    => $reminder->category_id,
                        'budget_id'      => $budgetId,
                        'budget_item_id' => $budgetItemId,
                    ]);

                    $occurrence->transaction_id = $transaction->id;
                }
            } else {
                $occurrence->paid_at = null;
            }

            $occurrence->save();

            return $occurrence;
        });

        return response()->json($occurrence);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateReminder(Request $request): array
    {
        $userId = Auth::id();

        $validated = $request->validate([
            'title'                => ['required', 'string', 'max:255'],
            'notes'                => ['nullable', 'string'],
            'amount'               => ['required', 'numeric', 'min:0'],
            'category_id'          => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where(fn ($q) => $q->where('user_id', $userId)->where('type', 2)),
            ],
            'billing_type'         => ['required', Rule::in(['one_time', 'recurring'])],
            'due_date'             => ['required', 'date'],
            'recurrence_frequency' => [
                'nullable',
                'required_if:billing_type,recurring',
                Rule::in(['weekly', 'monthly', 'quarterly', 'yearly']),
            ],
            'recurrence_end_date'  => ['nullable', 'date', 'after_or_equal:due_date'],
            'reminder_days_before' => ['nullable', 'integer', 'min:0', 'max:90'],
            'is_active'            => ['nullable', 'boolean'],
            'sync_to_google'       => ['nullable', 'boolean'],
        ]);

        $isRecurring = $validated['billing_type'] === 'recurring';

        return [
            'title'                => trim($validated['title']),
            'notes'                => $validated['notes'] ?? null,
            'amount'               => round((float) $validated['amount'], 2),
            'category_id'          => !empty($validated['category_id'])
                ? Category::where('user_id', $userId)->where('type', 2)->where('id', $validated['category_id'])->value('id')
                : null,
            'billing_type'         => $validated['billing_type'],
            'due_date'             => Carbon::parse($validated['due_date'])->format('Y-m-d'),
            'recurrence_frequency' => $isRecurring ? $validated['recurrence_frequency'] : null,
            'recurrence_end_date'  => $isRecurring && !empty($validated['recurrence_end_date'])
                ? Carbon::parse($validated['recurrence_end_date'])->format('Y-m-d')
                : null,
            'reminder_days_before' => (int) ($validated['reminder_days_before'] ?? 1),
            'is_active'            => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
            'sync_to_google'       => (bool) ($validated['sync_to_google'] ?? false),
        ];
    }
}
