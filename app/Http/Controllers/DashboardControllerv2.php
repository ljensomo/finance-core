<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardControllerv2 extends Controller{

    public function getCurrentMonthExpenses(){
        $currentMonth = Carbon::now()->month;
        $currentYear = Carbon::now()->year;

        $expenses = Transaction::where('user_id', Auth::id())
            ->whereMonth('date', $currentMonth)
            ->whereYear('date', $currentYear)
            ->where('type', 2)
            ->sum('amount');

        return response()->json(['total_expenses' => $expenses]);
    }

    public function getOverallExpenses(){
        $overallExpenses = Transaction::where('user_id', Auth::id())
            ->where('type', 2)
            ->sum('amount');

        return response()->json(['total_overall_expenses' => $overallExpenses]);
    }

    public function getCurrentMonthIncome(){
        $currentMonth = Carbon::now()->month;
        $currentYear = Carbon::now()->year;

        $income = Transaction::where('user_id', Auth::id())
            ->whereMonth('date', $currentMonth)
            ->whereYear('date', $currentYear)
            ->where('type', 1)
            ->sum('amount');

        return response()->json(['total_income' => $income]);
    }

    public function getOverallIncome(){
        
        $overallIncome = Transaction::where('user_id', Auth::id())
            ->where('type', 1)
            ->sum('amount');

        return response()->json(['total_overall_income' => $overallIncome]);
    }

    public function getExpenseTrend(){
        $start = Carbon::now()->startOfMonth()->subMonths(5);
        $end = Carbon::now()->endOfMonth();

        $buckets = [];
        $cursor = $start->copy();
        for ($i = 0; $i < 6; $i++) {
            $key = $cursor->format('Y-m');
            $buckets[$key] = [
                'label' => $cursor->format('M'),
                'full_label' => $cursor->format('M Y'),
                'total' => 0.0,
            ];
            $cursor->addMonth();
        }

        $expenses = Transaction::where('user_id', Auth::id())
            ->where('type', 2)
            ->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->get(['date', 'amount']);

        foreach ($expenses as $expense) {
            $key = Carbon::parse($expense->date)->format('Y-m');
            if (isset($buckets[$key])) {
                $buckets[$key]['total'] += (float) $expense->amount;
            }
        }

        $values = array_map(fn ($b) => round($b['total'], 2), array_values($buckets));
        $labels = array_map(fn ($b) => $b['label'], array_values($buckets));
        $fullLabels = array_map(fn ($b) => $b['full_label'], array_values($buckets));

        $current = $values[count($values) - 1] ?? 0.0;
        $previous = $values[count($values) - 2] ?? 0.0;
        $changePercent = $previous > 0
            ? round((($current - $previous) / $previous) * 100, 1)
            : null;

        return response()->json([
            'labels' => $labels,
            'fullLabels' => $fullLabels,
            'values' => $values,
            'current' => $current,
            'previous' => $previous,
            'changePercent' => $changePercent,
        ]);
    }
}