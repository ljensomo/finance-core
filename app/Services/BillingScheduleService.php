<?php

namespace App\Services;

use App\Models\BillingReminder;
use App\Models\BillingReminderOccurrence;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class BillingScheduleService
{
    /**
     * Expand all active billing reminders for a user into concrete occurrences
     * within the given inclusive date window, plus summary metrics.
     *
     * @return array{occurrences: array<int, array<string, mixed>>, summary: array<string, mixed>}
     */
    public function expandForWindow(
        int $userId,
        Carbon $windowStart,
        Carbon $windowEnd,
        ?Carbon $today = null,
        bool $includeInactive = false
    ): array {
        $start = $windowStart->copy()->startOfDay();
        $end = $windowEnd->copy()->startOfDay();
        $referenceToday = ($today ? $today->copy() : Carbon::today())->startOfDay();

        $query = BillingReminder::with('category')
            ->where('user_id', $userId)
            ->orderBy('due_date')
            ->orderBy('id');

        if (!$includeInactive) {
            $query->where('is_active', true);
        }

        $reminders = $query->get();

        if ($reminders->isEmpty()) {
            return [
                'occurrences' => [],
                'summary' => $this->emptySummary(),
            ];
        }

        $occurrenceMap = BillingReminderOccurrence::where('user_id', $userId)
            ->whereIn('billing_reminder_id', $reminders->pluck('id'))
            ->whereBetween('occurrence_date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->keyBy(fn (BillingReminderOccurrence $occ) => $occ->billing_reminder_id . ':' . $occ->occurrence_date->format('Y-m-d'));

        $occurrences = collect();

        foreach ($reminders as $reminder) {
            $dates = $this->generateDatesInWindow($reminder, $start, $end);

            foreach ($dates as $date) {
                $dateStr = $date->format('Y-m-d');
                $key = $reminder->id . ':' . $dateStr;
                /** @var BillingReminderOccurrence|null $record */
                $record = $occurrenceMap->get($key);

                $occurrenceStatus = $record?->status ?? 'pending';
                $reminderDays = max(0, (int) $reminder->reminder_days_before);
                $reminderDate = $date->copy()->subDays($reminderDays);

                $displayStatus = $this->resolveDisplayStatus(
                    $occurrenceStatus,
                    $date,
                    $reminderDate,
                    $referenceToday
                );

                $occurrences->push([
                    'occurrence_key'       => $key,
                    'billing_reminder_id'  => $reminder->id,
                    'title'                => $reminder->title,
                    'notes'                => $reminder->notes,
                    'amount'               => (float) $reminder->amount,
                    'category_id'          => $reminder->category_id,
                    'category'             => $reminder->category ? [
                        'id'    => $reminder->category->id,
                        'name'  => $reminder->category->name,
                        'icon'  => $reminder->category->icon,
                        'color' => $reminder->category->color,
                        'type'  => $reminder->category->type,
                    ] : null,
                    'billing_type'         => $reminder->billing_type,
                    'due_date'             => $reminder->due_date?->format('Y-m-d'),
                    'occurrence_date'      => $dateStr,
                    'recurrence_frequency' => $reminder->recurrence_frequency,
                    'recurrence_end_date'  => $reminder->recurrence_end_date?->format('Y-m-d'),
                    'reminder_days_before' => $reminderDays,
                    'reminder_date'        => $reminderDate->format('Y-m-d'),
                    'is_active'            => (bool) $reminder->is_active,
                    'sync_to_google'       => (bool) $reminder->sync_to_google,
                    'google_event_id'      => $reminder->google_event_id,
                    'last_synced_at'       => $reminder->last_synced_at?->toIso8601String(),
                    'sync_error'           => $reminder->sync_error,
                    'occurrence_status'    => $occurrenceStatus,
                    'display_status'       => $displayStatus,
                    'paid_at'              => $record?->paid_at?->toIso8601String(),
                    'transaction_id'       => $record?->transaction_id,
                ]);
            }
        }

        $sorted = $occurrences
            ->sortBy([
                ['occurrence_date', 'asc'],
                ['title', 'asc'],
            ])
            ->values();

        return [
            'occurrences' => $sorted->all(),
            'summary' => $this->buildSummary($sorted),
        ];
    }

    /**
     * Generate concrete due dates for a reminder within [$windowStart, $windowEnd].
     *
     * @return array<int, Carbon>
     */
    public function generateDatesInWindow(BillingReminder $reminder, Carbon $windowStart, Carbon $windowEnd): array
    {
        if (!$reminder->due_date) {
            return [];
        }

        $anchor = $reminder->due_date->copy()->startOfDay();
        $endBound = $windowEnd->copy()->startOfDay();

        if ($reminder->recurrence_end_date) {
            $recurrenceEnd = $reminder->recurrence_end_date->copy()->startOfDay();
            if ($recurrenceEnd->lt($endBound)) {
                $endBound = $recurrenceEnd;
            }
        }

        if ($anchor->gt($endBound)) {
            return [];
        }

        if ($reminder->billing_type !== 'recurring' || empty($reminder->recurrence_frequency)) {
            if ($anchor->betweenIncluded($windowStart, $windowEnd)) {
                return [$anchor];
            }

            return [];
        }

        $dates = [];
        $step = 0;
        $maxSteps = 2000;

        while ($step < $maxSteps) {
            $candidate = $this->stepDate($anchor, $reminder->recurrence_frequency, $step);

            if ($candidate->gt($endBound)) {
                break;
            }

            if ($candidate->gte($windowStart)) {
                $dates[] = $candidate;
            }

            $step++;
        }

        return $dates;
    }

    protected function stepDate(Carbon $anchor, string $frequency, int $step): Carbon
    {
        if ($step === 0) {
            return $anchor->copy();
        }

        return match ($frequency) {
            'weekly'    => $anchor->copy()->addWeeks($step),
            'monthly'   => $anchor->copy()->addMonthsNoOverflow($step),
            'quarterly' => $anchor->copy()->addMonthsNoOverflow($step * 3),
            'yearly'    => $anchor->copy()->addYearsNoOverflow($step),
            default     => $anchor->copy()->addMonthsNoOverflow($step),
        };
    }

    protected function resolveDisplayStatus(
        string $occurrenceStatus,
        Carbon $occurrenceDate,
        Carbon $reminderDate,
        Carbon $today
    ): string {
        if ($occurrenceStatus === 'paid') {
            return 'paid';
        }

        if ($occurrenceStatus === 'skipped') {
            return 'skipped';
        }

        if ($occurrenceDate->lt($today)) {
            return 'overdue';
        }

        if ($today->gte($reminderDate)) {
            return 'due_soon';
        }

        return 'upcoming';
    }

    protected function buildSummary(Collection $occurrences): array
    {
        $nonSkipped = $occurrences->filter(fn (array $o) => $o['occurrence_status'] !== 'skipped');
        $pending = $nonSkipped->filter(fn (array $o) => $o['occurrence_status'] === 'pending');
        $paid = $nonSkipped->filter(fn (array $o) => $o['occurrence_status'] === 'paid');

        return [
            'due_this_month_count'     => $nonSkipped->count(),
            'pending_count'            => $pending->count(),
            'upcoming_reminders_count' => $pending->where('display_status', 'due_soon')->count(),
            'overdue_count'            => $pending->where('display_status', 'overdue')->count(),
            'paid_count'               => $paid->count(),
            'total_due'                => round((float) $pending->sum('amount'), 2),
            'total_paid'               => round((float) $paid->sum('amount'), 2),
        ];
    }

    protected function emptySummary(): array
    {
        return [
            'due_this_month_count'     => 0,
            'pending_count'            => 0,
            'upcoming_reminders_count' => 0,
            'overdue_count'            => 0,
            'paid_count'               => 0,
            'total_due'                => 0.0,
            'total_paid'               => 0.0,
        ];
    }
}
