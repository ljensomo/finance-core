<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    private const CATEGORY_PALETTE = [
        '#0d6efd', '#198754', '#fd7e14', '#6f42c1',
        '#20c997', '#dc3545', '#0dcaf0', '#6c757d',
    ];

    public function getFinanceOverview()
    {
        $userId = Auth::id();
        $totalIncome = (float) Transaction::where('user_id', $userId)->where('type', 1)->sum('amount');
        $totalExpense = (float) Transaction::where('user_id', $userId)->where('type', 2)->sum('amount');

        $savingsCatIds = $this->resolveCategoryIdsByKeywords($userId, ['saving', 'savings', 'emergency fund']);
        $debtCatIds = $this->resolveCategoryIdsByKeywords($userId, ['debt', 'loan', 'credit card']);

        $totalSavingsTransfers = !empty($savingsCatIds)
            ? (float) Transaction::where('user_id', $userId)->whereIn('category_id', $savingsCatIds)->sum('amount')
            : 0.0;

        $totalDebtPayments = !empty($debtCatIds)
            ? (float) Transaction::where('user_id', $userId)->whereIn('category_id', $debtCatIds)->sum('amount')
            : 0.0;

        $net = $totalIncome - $totalExpense;
        $savingsRate = $totalIncome > 0 ? round(($net / $totalIncome) * 100, 1) : 0.0;
        $dtiRatio = $totalIncome > 0 ? round(($totalDebtPayments / $totalIncome) * 100, 1) : 0.0;

        return response()->json([
            'income' => round($totalIncome, 2),
            'expenses' => round($totalExpense, 2),
            'savings' => round($totalSavingsTransfers, 2),
            'debt_payments' => round($totalDebtPayments, 2),
            'net' => round($net, 2),
            'savings_rate' => $savingsRate,
            'dti_ratio' => $dtiRatio,
        ]);
    }

    public function getRecentTransactions()
    {
        $transactions = Transaction::with('category')
            ->where('user_id', Auth::id())
            ->orderBy('date', 'desc')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();

        return response()->json($transactions);
    }

    public function getMonthlyIncome()
    {
        return response()->json($this->computeMonthlyAverage(Auth::id(), 1));
    }

    public function getMonthlyExpenses()
    {
        return response()->json($this->computeMonthlyAverage(Auth::id(), 2));
    }

    public function getSpendingCategories()
    {
        $spendingCategories = Transaction::select('category_id', DB::raw('SUM(amount) as total_spent'))
            ->where('user_id', Auth::id())
            ->where('type', 2)
            ->groupBy('category_id')
            ->with('category')
            ->orderByDesc('total_spent')
            ->get();

        $formatted = [];
        $idx = 0;
        foreach ($spendingCategories as $item) {
            $name = $item->category?->name ?? 'Uncategorized';
            $color = $item->category?->color ?? self::CATEGORY_PALETTE[$idx % count(self::CATEGORY_PALETTE)];
            $formatted[$name] = [
                'value' => round((float) $item->total_spent, 2),
                'color' => $color,
            ];
            $idx++;
        }

        return response()->json($formatted);
    }

    public function getMonthlyDashboardData(Request $request)
    {
        $period = $this->parseMonthYear($request->input('monthYear'));

        $rows = Transaction::selectRaw('category_id, SUM(amount) as total, COUNT(*) as tx_count')
            ->where('user_id', Auth::id())
            ->where('type', 2)
            ->whereYear('date', $period->year)
            ->whereMonth('date', $period->month)
            ->groupBy('category_id')
            ->with('category')
            ->orderByDesc('total')
            ->get()
            ->filter(fn ($row) => (float) $row->total > 0)
            ->values();

        $labels = [];
        $values = [];
        $colors = [];
        $counts = [];

        foreach ($rows as $idx => $row) {
            $labels[] = $row->category?->name ?? 'Uncategorized';
            $values[] = round((float) $row->total, 2);
            $colors[] = $row->category?->color ?? self::CATEGORY_PALETTE[$idx % count(self::CATEGORY_PALETTE)];
            $counts[] = (int) $row->tx_count;
        }

        return response()->json([
            'labels' => $labels,
            'values' => $values,
            'colors' => $colors,
            'counts' => $counts,
            'total' => round(array_sum($values), 2),
        ]);
    }

    public function getMonthFinancialSummary(Request $request)
    {
        $userId = Auth::id();
        $period = $this->parseMonthYear($request->input('monthYear'));
        $prevPeriod = $period->copy()->subMonth();

        $savingsCatIds = $this->resolveCategoryIdsByKeywords($userId, ['saving', 'savings', 'emergency fund']);
        $debtCatIds = $this->resolveCategoryIdsByKeywords($userId, ['debt', 'loan', 'credit card']);

        $current = $this->summarizeSingleMonth($userId, $period, $savingsCatIds, $debtCatIds);
        $previous = $this->summarizeSingleMonth($userId, $prevPeriod, $savingsCatIds, $debtCatIds);

        return response()->json([
            'income' => $current['income'],
            'expense' => $current['expense'],
            'net' => $current['net'],
            'savings' => $current['savings'],
            'debt_payments' => $current['debt_payments'],
            'savings_rate' => $current['savings_rate'],
            'dti_ratio' => $current['dti_ratio'],
            'transaction_count' => $current['transaction_count'],
            'prev_month' => [
                'label' => $prevPeriod->format('M Y'),
                'has_data' => $previous['transaction_count'] > 0,
                'income' => $previous['income'],
                'expense' => $previous['expense'],
                'net' => $previous['net'],
                'savings_rate' => $previous['savings_rate'],
            ],
            'mom' => [
                'income_pct' => $previous['has_data'] ? $this->calcPctDelta($current['income'], $previous['income']) : null,
                'expense_pct' => $previous['has_data'] ? $this->calcPctDelta($current['expense'], $previous['expense']) : null,
                'net_delta' => $previous['has_data'] ? round($current['net'] - $previous['net'], 2) : null,
                'net_pct' => ($previous['has_data'] && abs($previous['net']) > 0)
                    ? round((($current['net'] - $previous['net']) / abs($previous['net'])) * 100, 1)
                    : null,
                'savings_rate_diff' => $previous['has_data']
                    ? round($current['savings_rate'] - $previous['savings_rate'], 1)
                    : null,
            ],
        ]);
    }

    public function getTotalSavings()
    {
        $userId = Auth::id();
        $savingsCatIds = $this->resolveCategoryIdsByKeywords($userId, ['saving', 'savings', 'emergency fund']);
        $totalSavings = !empty($savingsCatIds)
            ? (float) Transaction::where('user_id', $userId)->whereIn('category_id', $savingsCatIds)->sum('amount')
            : 0.0;

        return response()->json([
            'savings' => round($totalSavings, 2),
        ]);
    }

    public function getBudgetStatus(Request $request)
    {
        $period = $this->parseMonthYear($request->input('monthYear'));
        $monthStart = $period->copy()->startOfMonth()->toDateString();
        $monthEnd = $period->copy()->endOfMonth()->toDateString();

        $budgets = Budget::where('user_id', Auth::id())
            ->where('start_date', '<=', $monthEnd)
            ->where('end_date', '>=', $monthStart)
            ->withSum('budgetItems as budget', 'amount')
            ->get();

        $totalLimit = round((float) $budgets->sum('budget'), 2);
        $spent = (float) Transaction::where('user_id', Auth::id())
            ->where('type', 2)
            ->whereYear('date', $period->year)
            ->whereMonth('date', $period->month)
            ->sum('amount');

        $remaining = round($totalLimit - $spent, 2);
        $usedPercent = $totalLimit > 0 ? round(($spent / $totalLimit) * 100, 1) : 0.0;

        return response()->json([
            'budget_count' => $budgets->count(),
            'total_limit' => $totalLimit,
            'total_spent' => round($spent, 2),
            'remaining_budget' => $remaining,
            'used_percent' => $usedPercent,
        ]);
    }

    public function getTopSpendingCategories(Request $request)
    {
        $period = $this->parseMonthYear($request->input('monthYear'));

        $monthlyTotal = (float) Transaction::where('user_id', Auth::id())
            ->where('type', 2)
            ->whereYear('date', $period->year)
            ->whereMonth('date', $period->month)
            ->sum('amount');

        $topCategories = Transaction::select('category_id', DB::raw('SUM(amount) as total_spent'), DB::raw('COUNT(*) as tx_count'))
            ->where('user_id', Auth::id())
            ->where('type', 2)
            ->whereYear('date', $period->year)
            ->whereMonth('date', $period->month)
            ->groupBy('category_id')
            ->with('category')
            ->orderByDesc('total_spent')
            ->limit(5)
            ->get();

        $formatted = $topCategories->values()->map(function ($item, $idx) use ($monthlyTotal) {
            $spent = round((float) $item->total_spent, 2);
            return [
                'category' => $item->category?->name ?? 'Uncategorized',
                'total_spent' => $spent,
                'tx_count' => (int) $item->tx_count,
                'color' => $item->category?->color ?? self::CATEGORY_PALETTE[$idx % count(self::CATEGORY_PALETTE)],
                'percentage' => $monthlyTotal > 0 ? round(($spent / $monthlyTotal) * 100, 1) : 0.0,
            ];
        });

        return response()->json($formatted);
    }

    private function resolveCategoryIdsByKeywords(int $userId, array $keywords): array
    {
        return Category::where('user_id', $userId)
            ->get(['id', 'name'])
            ->filter(function ($cat) use ($keywords) {
                $name = strtolower(trim((string) $cat->name));
                foreach ($keywords as $keyword) {
                    if ($name === $keyword || str_contains($name, $keyword)) {
                        return true;
                    }
                }
                return false;
            })
            ->pluck('id')
            ->all();
    }

    private function computeMonthlyAverage(int $userId, int $type): float
    {
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $yearExpr = $isSqlite ? "CAST(strftime('%Y', date) AS INTEGER)" : 'YEAR(date)';
        $monthExpr = $isSqlite ? "CAST(strftime('%m', date) AS INTEGER)" : 'MONTH(date)';
        $currentMonthStart = now()->startOfMonth()->toDateString();

        $completedMonths = Transaction::selectRaw("{$yearExpr} as yr, {$monthExpr} as mo, SUM(amount) as total")
            ->where('user_id', $userId)
            ->where('type', $type)
            ->whereDate('date', '<', $currentMonthStart)
            ->groupByRaw("{$yearExpr}, {$monthExpr}")
            ->get();

        if ($completedMonths->isNotEmpty()) {
            return round((float) $completedMonths->avg('total'), 2);
        }

        $allMonths = Transaction::selectRaw("{$yearExpr} as yr, {$monthExpr} as mo, SUM(amount) as total")
            ->where('user_id', $userId)
            ->where('type', $type)
            ->groupByRaw("{$yearExpr}, {$monthExpr}")
            ->get();

        return $allMonths->isNotEmpty() ? round((float) $allMonths->avg('total'), 2) : 0.0;
    }

    private function parseMonthYear(?string $monthInput): Carbon
    {
        if ($monthInput && preg_match('/^\d{4}-\d{2}$/', $monthInput)) {
            try {
                return Carbon::createFromFormat('!Y-m', $monthInput)->startOfMonth();
            } catch (\Throwable) {
                // Fall back to current month
            }
        }

        return now()->startOfMonth();
    }

    private function summarizeSingleMonth(int $userId, Carbon $period, array $savingsCatIds, array $debtCatIds): array
    {
        $txs = Transaction::where('user_id', $userId)
            ->whereYear('date', $period->year)
            ->whereMonth('date', $period->month)
            ->get(['type', 'amount', 'category_id']);

        $income = round((float) $txs->where('type', 1)->sum('amount'), 2);
        $expense = round((float) $txs->where('type', 2)->sum('amount'), 2);
        $net = round($income - $expense, 2);
        $savings = !empty($savingsCatIds)
            ? round((float) $txs->whereIn('category_id', $savingsCatIds)->sum('amount'), 2)
            : 0.0;
        $debtPayments = !empty($debtCatIds)
            ? round((float) $txs->whereIn('category_id', $debtCatIds)->sum('amount'), 2)
            : 0.0;

        return [
            'income' => $income,
            'expense' => $expense,
            'net' => $net,
            'savings' => $savings,
            'debt_payments' => $debtPayments,
            'savings_rate' => $income > 0 ? round(($net / $income) * 100, 1) : 0.0,
            'dti_ratio' => $income > 0 ? round(($debtPayments / $income) * 100, 1) : 0.0,
            'transaction_count' => $txs->count(),
            'has_data' => $txs->isNotEmpty(),
        ];
    }

    private function calcPctDelta(float $current, float $previous): ?float
    {
        if ($previous <= 0) {
            return null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
