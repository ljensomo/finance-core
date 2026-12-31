<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\BudgetItem;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RecurringBudgetItemService
{
    /**
     * Resolve the user's latest active repeating budget item templates, deduplicated by lineage.
     */
    public function getActiveTemplatesForUser(int $userId): Collection
    {
        $items = BudgetItem::with(['category', 'budget'])
            ->whereHas('budget', fn ($q) => $q->where('user_id', $userId))
            ->orderByDesc('id')
            ->get();

        // Keep the newest record per canonical lineage; only return lineages still marked recurring.
        return $items
            ->groupBy(fn (BudgetItem $item) => $item->recurring_source_id ?: $item->id)
            ->map(function (Collection $lineageItems) {
                return $lineageItems
                    ->sortByDesc(function (BudgetItem $item) {
                        $dateKey = $item->budget?->start_date?->format('Ymd') ?? '00000000';
                        return $dateKey . '-' . str_pad((string) $item->id, 10, '0', STR_PAD_LEFT);
                    })
                    ->first();
            })
            ->filter(fn (?BudgetItem $latest) => $latest && (bool) $latest->is_recurring)
            ->sortBy('item_name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    /**
     * Return active repeating templates annotated with whether they already exist in the target budget.
     */
    public function getTemplatesAnnotatedForBudget(Budget $targetBudget, int $userId): Collection
    {
        $existingLineageKeys = $this->getExistingLineageKeys($targetBudget);
        $templates = $this->getActiveTemplatesForUser($userId);

        return $templates->map(function (BudgetItem $template) use ($targetBudget, $existingLineageKeys) {
            $canonicalId = $template->recurring_source_id ?: $template->id;
            $alreadyInBudget = in_array($canonicalId, $existingLineageKeys, true)
                || $template->budget_id === $targetBudget->id;
            $pastEndDate = $this->isPastEndDate($template, $targetBudget);

            return [
                'id'                   => $template->id,
                'canonical_source_id'  => $canonicalId,
                'item_name'            => $template->item_name,
                'amount'               => (float) $template->amount,
                'category_id'          => $template->category_id,
                'category'             => $template->category,
                'tag'                  => $template->tag,
                'description'          => $template->description,
                'recurrence_frequency' => $template->recurrence_frequency ?? 'every_budget',
                'recurrence_end_date'  => $template->recurrence_end_date?->format('Y-m-d'),
                'source_budget_name'   => $template->budget?->budget_name,
                'already_in_budget'    => $alreadyInBudget,
                'past_end_date'        => $pastEndDate,
            ];
        })->values();
    }

    /**
     * Clone eligible repeating items into the target budget, avoiding duplicates cleanly.
     */
    public function cloneEligibleForBudget(
        Budget $targetBudget,
        int $userId,
        ?array $selectedIds = null,
        bool $checkFrequency = true
    ): Collection {
        $templates = $this->getActiveTemplatesForUser($userId);
        if ($templates->isEmpty()) {
            return collect();
        }

        $selectedLookup = $selectedIds !== null
            ? array_map('intval', $selectedIds)
            : null;

        return DB::transaction(function () use ($targetBudget, $templates, $selectedLookup, $checkFrequency) {
            $existingLineageKeys = $this->getExistingLineageKeys($targetBudget);
            $created = collect();

            foreach ($templates as $template) {
                $canonicalId = $template->recurring_source_id ?: $template->id;

                if ($selectedLookup !== null) {
                    $matchesSelection = in_array((int) $template->id, $selectedLookup, true)
                        || in_array((int) $canonicalId, $selectedLookup, true);
                    if (!$matchesSelection) {
                        continue;
                    }
                }

                if ($template->budget_id === $targetBudget->id) {
                    continue;
                }

                if (in_array($canonicalId, $existingLineageKeys, true)) {
                    continue;
                }

                if ($this->isPastEndDate($template, $targetBudget)) {
                    continue;
                }

                if ($checkFrequency && !$this->matchesFrequency($template, $targetBudget)) {
                    continue;
                }

                $clone = BudgetItem::create([
                    'budget_id'            => $targetBudget->id,
                    'item_name'            => $template->item_name,
                    'category_id'          => $template->category_id,
                    'sub_category_id'      => $template->sub_category_id,
                    'amount'               => $template->amount,
                    'description'          => $template->description,
                    'tag'                  => $template->tag,
                    'is_recurring'         => true,
                    'recurrence_frequency' => $template->recurrence_frequency ?? 'every_budget',
                    'recurrence_end_date'  => $template->recurrence_end_date?->format('Y-m-d'),
                    'recurring_source_id'  => $canonicalId,
                ]);

                $existingLineageKeys[] = $canonicalId;
                $created->push($clone);
            }

            return $created;
        });
    }

    private function getExistingLineageKeys(Budget $budget): array
    {
        return $budget->budgetItems()
            ->get(['id', 'recurring_source_id'])
            ->map(fn (BudgetItem $item) => $item->recurring_source_id ?: $item->id)
            ->unique()
            ->values()
            ->all();
    }

    private function isPastEndDate(BudgetItem $template, Budget $targetBudget): bool
    {
        if (!$template->recurrence_end_date || !$targetBudget->start_date) {
            return false;
        }

        return Carbon::parse($targetBudget->start_date)
            ->startOfDay()
            ->gt(Carbon::parse($template->recurrence_end_date)->startOfDay());
    }

    private function matchesFrequency(BudgetItem $template, Budget $targetBudget): bool
    {
        $freq = $template->recurrence_frequency ?? 'every_budget';
        if ($freq !== 'quarterly') {
            return true;
        }

        if (!$template->budget?->start_date || !$targetBudget->start_date) {
            return true;
        }

        $monthsDiff = Carbon::parse($template->budget->start_date)
            ->startOfMonth()
            ->diffInMonths(Carbon::parse($targetBudget->start_date)->startOfMonth(), false);

        return $monthsDiff >= 3;
    }
}
