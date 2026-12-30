<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function getMonthlyIncomeExpenses(Request $request)
    {
        $userId = Auth::id();
        $scope = $request->query('scope', 'current_year');
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';

        if ($scope === 'all_time') {
            $yearExpr = $isSqlite ? "CAST(strftime('%Y', date) AS INTEGER)" : 'YEAR(date)';

            $yearlyRows = Transaction::selectRaw("{$yearExpr} as yr, type, SUM(amount) as total")
                ->where('user_id', $userId)
                ->groupByRaw("{$yearExpr}, type")
                ->orderBy('yr')
                ->get();

            $years = $yearlyRows->pluck('yr')->map(fn ($y) => (int) $y)->unique()->sort()->values();
            $income = [];
            $expense = [];
            $net = [];

            foreach ($years as $yr) {
                $inc = round((float) $yearlyRows->where('yr', $yr)->where('type', 1)->sum('total'), 2);
                $exp = round((float) $yearlyRows->where('yr', $yr)->where('type', 2)->sum('total'), 2);
                $income[] = $inc;
                $expense[] = $exp;
                $net[] = round($inc - $exp, 2);
            }

            return response()->json([
                'scope' => 'all_time',
                'labels' => $years->map(fn ($y) => (string) $y)->values()->all(),
                'income' => $income,
                'expense' => $expense,
                'net' => $net,
            ]);
        }

        $monthExpr = $isSqlite ? "CAST(strftime('%m', date) AS INTEGER)" : 'MONTH(date)';
        $targetYear = (int) $request->query('year', now()->year);

        $monthlyData = Transaction::selectRaw("{$monthExpr} as month, type, SUM(amount) as total")
            ->where('user_id', $userId)
            ->whereYear('date', $targetYear)
            ->groupByRaw("{$monthExpr}, type")
            ->get()
            ->groupBy('type');

        $income = array_fill(1, 12, 0.0);
        $expense = array_fill(1, 12, 0.0);

        foreach ($monthlyData as $type => $records) {
            foreach ($records as $record) {
                $m = (int) $record->month;
                if ($m < 1 || $m > 12) {
                    continue;
                }
                if ((int) $type === 1) {
                    $income[$m] = round((float) $record->total, 2);
                } elseif ((int) $type === 2) {
                    $expense[$m] = round((float) $record->total, 2);
                }
            }
        }

        $incomeList = array_values($income);
        $expenseList = array_values($expense);
        $netList = array_map(fn ($i, $e) => round($i - $e, 2), $incomeList, $expenseList);

        return response()->json([
            'scope' => 'current_year',
            'year' => $targetYear,
            'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            'income' => $incomeList,
            'expense' => $expenseList,
            'net' => $netList,
        ]);
    }

    public function getSpendingBreakdown()
    {
        $userId = Auth::id();
        $start = Carbon::now()->startOfMonth();
        $end = Carbon::now()->endOfMonth();

        $spendingData = Transaction::selectRaw("category_id, SUM(amount) as total")
            ->where('user_id', $userId)
            ->where('type', 2)
            ->whereBetween('date', [$start, $end])
            ->with('category')
            ->groupBy('category_id')
            ->get();

        $labels = $spendingData->pluck('category.name');
        $data = $spendingData->pluck('total');

        return response()->json([
            'labels' => $labels,
            'data' => $data
        ]);
    }

    public function getYearEndReview(Request $request)
    {
        $userId = Auth::id();
        $currentYear = (int) now()->year;
        $year = (int) $request->query('year', $currentYear);
        if ($year < 1970 || $year > 2100) {
            $year = $currentYear;
        }

        $payload = $this->buildYearEndPayload($userId, $year);

        return response()->json($payload);
    }

    public function exportYearEndCsv(Request $request)
    {
        $userId = Auth::id();
        $currentYear = (int) now()->year;
        $year = (int) $request->query('year', $currentYear);
        if ($year < 1970 || $year > 2100) {
            $year = $currentYear;
        }

        $data = $this->buildYearEndPayload($userId, $year);
        $summary = $data['summary'];

        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, ["Finance Core - Year-End Review ({$year})"]);
        fputcsv($handle, []);
        fputcsv($handle, ['Annual Summary', 'Amount (PHP)', 'Previous Year', 'YoY Change']);
        fputcsv($handle, [
            'Total Income',
            number_format($summary['income'], 2, '.', ''),
            number_format($data['prev_year']['income'], 2, '.', ''),
            $data['yoy']['income_pct'] !== null ? $data['yoy']['income_pct'] . '%' : 'N/A',
        ]);
        fputcsv($handle, [
            'Total Expenses',
            number_format($summary['expenses'], 2, '.', ''),
            number_format($data['prev_year']['expenses'], 2, '.', ''),
            $data['yoy']['expenses_pct'] !== null ? $data['yoy']['expenses_pct'] . '%' : 'N/A',
        ]);
        fputcsv($handle, [
            'Net Savings',
            number_format($summary['net_savings'], 2, '.', ''),
            number_format($data['prev_year']['net_savings'], 2, '.', ''),
            $data['yoy']['net_savings_pct'] !== null ? $data['yoy']['net_savings_pct'] . '%' : 'N/A',
        ]);
        fputcsv($handle, [
            'Savings Rate',
            $summary['savings_rate'] . '%',
            $data['prev_year']['savings_rate'] . '%',
            $data['yoy']['savings_rate_diff'] !== null ? $data['yoy']['savings_rate_diff'] . ' pp' : 'N/A',
        ]);

        fputcsv($handle, []);
        fputcsv($handle, ['Monthly Breakdown', 'Income (PHP)', 'Expenses (PHP)', 'Net Cash Flow (PHP)', 'Transactions']);
        foreach ($data['monthly_series'] as $row) {
            fputcsv($handle, [
                $row['label'],
                number_format($row['income'], 2, '.', ''),
                number_format($row['expenses'], 2, '.', ''),
                number_format($row['net'], 2, '.', ''),
                $row['tx_count'],
            ]);
        }

        fputcsv($handle, []);
        fputcsv($handle, ['Top Expense Categories', 'Amount (PHP)', 'Share (%)', 'Transactions', 'YoY Change']);
        foreach ($data['expense_categories'] as $cat) {
            fputcsv($handle, [
                $cat['name'],
                number_format($cat['amount'], 2, '.', ''),
                $cat['share_pct'] . '%',
                $cat['tx_count'],
                $cat['yoy_pct'] !== null ? $cat['yoy_pct'] . '%' : 'N/A',
            ]);
        }

        fputcsv($handle, []);
        fputcsv($handle, ['Top Income Categories', 'Amount (PHP)', 'Share (%)', 'Transactions', 'YoY Change']);
        foreach ($data['income_categories'] as $cat) {
            fputcsv($handle, [
                $cat['name'],
                number_format($cat['amount'], 2, '.', ''),
                $cat['share_pct'] . '%',
                $cat['tx_count'],
                $cat['yoy_pct'] !== null ? $cat['yoy_pct'] . '%' : 'N/A',
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"year-end-review-{$year}.csv\"",
        ]);
    }

    private function buildYearEndPayload(int $userId, int $year): array
    {
        $prevYear = $year - 1;
        $currentRealYear = (int) now()->year;

        // Available years derived from user transactions (+ current real year + requested year)
        $yearExpr = DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%Y', date) AS INTEGER)"
            : 'YEAR(date)';

        $availableYears = Transaction::where('user_id', $userId)
            ->selectRaw("DISTINCT {$yearExpr} as year")
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn ($y) => (int) $y)
            ->push($currentRealYear)
            ->push($year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        $yearTransactions = Transaction::with(['category', 'budget', 'budgetItem.subCategory'])
            ->where('user_id', $userId)
            ->whereYear('date', $year)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        $prevTransactions = Transaction::with('category')
            ->where('user_id', $userId)
            ->whereYear('date', $prevYear)
            ->get();

        $income = (float) $yearTransactions->where('type', 1)->sum('amount');
        $expenses = (float) $yearTransactions->where('type', 2)->sum('amount');
        $netSavings = $income - $expenses;
        $savingsRate = $income > 0 ? round(($netSavings / $income) * 100, 1) : 0.0;
        $monthsDivisor = ($year === $currentRealYear) ? max(1, (int) now()->month) : 12;

        $prevIncome = (float) $prevTransactions->where('type', 1)->sum('amount');
        $prevExpenses = (float) $prevTransactions->where('type', 2)->sum('amount');
        $prevNetSavings = $prevIncome - $prevExpenses;
        $prevSavingsRate = $prevIncome > 0 ? round(($prevNetSavings / $prevIncome) * 100, 1) : 0.0;
        $hasPrevData = $prevTransactions->isNotEmpty();

        // Monthly 12-month Jan-Dec series (always zero-filled)
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $monthlySeries = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlySeries[$m] = [
                'month' => $m,
                'label' => $monthNames[$m - 1],
                'income' => 0.0,
                'expenses' => 0.0,
                'net' => 0.0,
                'prev_income' => 0.0,
                'prev_expenses' => 0.0,
                'prev_net' => 0.0,
                'tx_count' => 0,
            ];
        }

        foreach ($yearTransactions as $tx) {
            $m = (int) Carbon::parse($tx->date)->month;
            $amt = (float) $tx->amount;
            if ($tx->type === 1) {
                $monthlySeries[$m]['income'] += $amt;
            } elseif ($tx->type === 2) {
                $monthlySeries[$m]['expenses'] += $amt;
            }
            $monthlySeries[$m]['tx_count']++;
        }

        foreach ($prevTransactions as $tx) {
            $m = (int) Carbon::parse($tx->date)->month;
            $amt = (float) $tx->amount;
            if ($tx->type === 1) {
                $monthlySeries[$m]['prev_income'] += $amt;
            } elseif ($tx->type === 2) {
                $monthlySeries[$m]['prev_expenses'] += $amt;
            }
        }

        foreach ($monthlySeries as $m => $row) {
            $monthlySeries[$m]['income'] = round($row['income'], 2);
            $monthlySeries[$m]['expenses'] = round($row['expenses'], 2);
            $monthlySeries[$m]['net'] = round($row['income'] - $row['expenses'], 2);
            $monthlySeries[$m]['prev_income'] = round($row['prev_income'], 2);
            $monthlySeries[$m]['prev_expenses'] = round($row['prev_expenses'], 2);
            $monthlySeries[$m]['prev_net'] = round($row['prev_income'] - $row['prev_expenses'], 2);
        }

        // Category breakdowns (Expenses + Income)
        $expenseCategories = $this->buildCategoryBreakdown($yearTransactions, $prevTransactions, 2, $expenses, true);
        $incomeCategories = $this->buildCategoryBreakdown($yearTransactions, $prevTransactions, 1, $income, false);

        // Budgets overlapping this calendar year
        $yearStart = "{$year}-01-01";
        $yearEnd = "{$year}-12-31";
        $budgetsRaw = Budget::where('user_id', $userId)
            ->where('start_date', '<=', $yearEnd)
            ->where('end_date', '>=', $yearStart)
            ->withSum('budgetItems as budget', 'amount')
            ->withSum(['transactions as actual' => function ($query) {
                $query->whereBetween('date', [DB::raw('budgets.start_date'), DB::raw('budgets.end_date')])
                    ->where('type', 2);
            }], 'amount')
            ->orderBy('start_date')
            ->get();

        $budgets = $budgetsRaw->map(function ($b) {
            $budgeted = round((float) ($b->budget ?? 0), 2);
            $actual = round((float) ($b->actual ?? 0), 2);
            $remaining = round($budgeted - $actual, 2);
            $usedPct = $budgeted > 0 ? round(($actual / $budgeted) * 100, 1) : 0.0;

            return [
                'id' => $b->id,
                'budget_name' => $b->budget_name,
                'start_date' => $b->start_date?->format('Y-m-d'),
                'end_date' => $b->end_date?->format('Y-m-d'),
                'formatted_start_date' => $b->formatted_start_date,
                'formatted_end_date' => $b->formatted_end_date,
                'status' => (int) ($b->status ?? 0),
                'budgeted' => $budgeted,
                'actual' => $actual,
                'remaining' => $remaining,
                'used_pct' => $usedPct,
            ];
        })->values()->all();

        $totalBudgeted = round(collect($budgets)->sum('budgeted'), 2);
        $totalBudgetActual = round(collect($budgets)->sum('actual'), 2);

        // Highlights
        $seriesCollection = collect(array_values($monthlySeries));
        $monthsWithSpend = $seriesCollection->filter(fn ($m) => $m['expenses'] > 0);
        $monthsWithIncome = $seriesCollection->filter(fn ($m) => $m['income'] > 0);
        $activeMonths = $seriesCollection->filter(fn ($m) => $m['tx_count'] > 0);

        $highestSpendMonth = $monthsWithSpend->sortByDesc('expenses')->first();
        $lowestSpendMonth = $monthsWithSpend->sortBy('expenses')->first();
        $highestIncomeMonth = $monthsWithIncome->sortByDesc('income')->first();
        $bestSavingsMonth = $activeMonths->sortByDesc('net')->first();

        $topExpenses = $yearTransactions
            ->where('type', 2)
            ->sortByDesc(fn ($tx) => (float) $tx->amount)
            ->take(5)
            ->map(function ($tx) {
                return [
                    'id' => $tx->id,
                    'description' => $tx->description ?: ($tx->category->name ?? 'Expense'),
                    'amount' => round((float) $tx->amount, 2),
                    'date' => Carbon::parse($tx->date)->format('Y-m-d'),
                    'formatted_date' => Carbon::parse($tx->date)->format('M d, Y'),
                    'category_name' => $tx->category->name ?? 'Uncategorized',
                    'category_color' => $tx->category->color ?? '#64748b',
                    'budget_name' => $tx->budget->budget_name ?? null,
                ];
            })
            ->values()
            ->all();

        return [
            'year' => $year,
            'available_years' => $availableYears,
            'has_data' => $yearTransactions->isNotEmpty(),
            'summary' => [
                'income' => round($income, 2),
                'expenses' => round($expenses, 2),
                'net_savings' => round($netSavings, 2),
                'savings_rate' => $savingsRate,
                'monthly_avg_income' => round($income / $monthsDivisor, 2),
                'monthly_avg_expenses' => round($expenses / $monthsDivisor, 2),
                'months_divisor' => $monthsDivisor,
                'transaction_count' => $yearTransactions->count(),
                'income_count' => $yearTransactions->where('type', 1)->count(),
                'expense_count' => $yearTransactions->where('type', 2)->count(),
            ],
            'prev_year' => [
                'year' => $prevYear,
                'has_data' => $hasPrevData,
                'income' => round($prevIncome, 2),
                'expenses' => round($prevExpenses, 2),
                'net_savings' => round($prevNetSavings, 2),
                'savings_rate' => $prevSavingsRate,
                'transaction_count' => $prevTransactions->count(),
            ],
            'yoy' => [
                'income_pct' => $hasPrevData ? $this->calcPctDelta($income, $prevIncome) : null,
                'expenses_pct' => $hasPrevData ? $this->calcPctDelta($expenses, $prevExpenses) : null,
                'net_savings_delta' => $hasPrevData ? round($netSavings - $prevNetSavings, 2) : null,
                'net_savings_pct' => ($hasPrevData && abs($prevNetSavings) > 0)
                    ? round((($netSavings - $prevNetSavings) / abs($prevNetSavings)) * 100, 1)
                    : null,
                'savings_rate_diff' => $hasPrevData ? round($savingsRate - $prevSavingsRate, 1) : null,
            ],
            'monthly_series' => array_values($monthlySeries),
            'expense_categories' => $expenseCategories,
            'income_categories' => $incomeCategories,
            'budgets' => [
                'items' => $budgets,
                'total_budgeted' => $totalBudgeted,
                'total_actual' => $totalBudgetActual,
                'total_remaining' => round($totalBudgeted - $totalBudgetActual, 2),
                'used_pct' => $totalBudgeted > 0 ? round(($totalBudgetActual / $totalBudgeted) * 100, 1) : 0.0,
            ],
            'highlights' => [
                'highest_spend_month' => $highestSpendMonth ? [
                    'label' => $highestSpendMonth['label'],
                    'amount' => $highestSpendMonth['expenses'],
                ] : null,
                'lowest_spend_month' => $lowestSpendMonth ? [
                    'label' => $lowestSpendMonth['label'],
                    'amount' => $lowestSpendMonth['expenses'],
                ] : null,
                'highest_income_month' => $highestIncomeMonth ? [
                    'label' => $highestIncomeMonth['label'],
                    'amount' => $highestIncomeMonth['income'],
                ] : null,
                'best_savings_month' => $bestSavingsMonth ? [
                    'label' => $bestSavingsMonth['label'],
                    'amount' => $bestSavingsMonth['net'],
                ] : null,
                'top_expenses' => $topExpenses,
            ],
        ];
    }

    private function buildCategoryBreakdown($yearTxs, $prevTxs, int $type, float $totalForType, bool $includeSubCategories): array
    {
        $prevTotals = $prevTxs
            ->where('type', $type)
            ->groupBy(fn ($tx) => $tx->category_id ?? 0)
            ->map(fn ($group) => (float) $group->sum('amount'));

        $fallbackPalette = ['#0d6efd', '#198754', '#fd7e14', '#6f42c1', '#20c997', '#dc3545', '#0dcaf0', '#6c757d'];
        $paletteIndex = 0;

        return $yearTxs
            ->where('type', $type)
            ->groupBy(fn ($tx) => $tx->category_id ?? 0)
            ->map(function ($group, $catId) use ($totalForType, $prevTotals, $includeSubCategories, $fallbackPalette, &$paletteIndex) {
                $first = $group->first();
                $category = $first->category;
                $amount = round((float) $group->sum('amount'), 2);
                $prevAmount = round((float) ($prevTotals[$catId] ?? 0.0), 2);
                $sharePct = $totalForType > 0 ? round(($amount / $totalForType) * 100, 1) : 0.0;
                $color = $category->color ?? $fallbackPalette[$paletteIndex % count($fallbackPalette)];
                $paletteIndex++;

                $subCategories = [];
                if ($includeSubCategories) {
                    $subCategories = $group
                        ->filter(fn ($tx) => $tx->budgetItem && $tx->budgetItem->subCategory)
                        ->groupBy(fn ($tx) => $tx->budgetItem->subCategory->id)
                        ->map(function ($subGroup) use ($amount) {
                            $subName = $subGroup->first()->budgetItem->subCategory->name;
                            $subAmt = round((float) $subGroup->sum('amount'), 2);
                            return [
                                'name' => $subName,
                                'amount' => $subAmt,
                                'share_pct' => $amount > 0 ? round(($subAmt / $amount) * 100, 1) : 0.0,
                            ];
                        })
                        ->sortByDesc('amount')
                        ->values()
                        ->all();
                }

                return [
                    'category_id' => $catId ?: null,
                    'name' => $category->name ?? 'Uncategorized',
                    'color' => $color,
                    'icon' => $category->icon ?? null,
                    'amount' => $amount,
                    'tx_count' => $group->count(),
                    'share_pct' => $sharePct,
                    'prev_amount' => $prevAmount,
                    'yoy_pct' => $this->calcPctDelta($amount, $prevAmount),
                    'sub_categories' => $subCategories,
                ];
            })
            ->sortByDesc('amount')
            ->values()
            ->all();
    }

    private function calcPctDelta(float $current, float $previous): ?float
    {
        if ($previous <= 0) {
            return null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
