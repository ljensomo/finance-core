<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_overview_and_zero_income_guard_for_isolated_user(): void
    {
        $zeroUser = User::factory()->create();
        $this->actingAs($zeroUser)
            ->getJson('/api/dashboard/finance-overview')
            ->assertOk()
            ->assertJsonPath('income', 0)
            ->assertJsonPath('expenses', 0)
            ->assertJsonPath('savings_rate', 0)
            ->assertJsonPath('dti_ratio', 0);

        $user = User::factory()->create();
        $salary = Category::create(['user_id' => $user->id, 'type' => 1, 'name' => 'Salary']);
        $savings = Category::create(['user_id' => $user->id, 'type' => 2, 'name' => 'Savings']);
        $debt = Category::create(['user_id' => $user->id, 'type' => 2, 'name' => 'Debt Payments']);
        $food = Category::create(['user_id' => $user->id, 'type' => 2, 'name' => 'Food']);

        Transaction::create([
            'user_id' => $user->id,
            'type' => 1,
            'amount' => 20000,
            'date' => '2026-01-05',
            'description' => 'Jan Payroll',
            'category_id' => $salary->id,
        ]);
        Transaction::create([
            'user_id' => $user->id,
            'type' => 2,
            'amount' => 4000,
            'date' => '2026-01-10',
            'description' => 'Emergency Fund',
            'category_id' => $savings->id,
        ]);
        Transaction::create([
            'user_id' => $user->id,
            'type' => 2,
            'amount' => 2000,
            'date' => '2026-01-12',
            'description' => 'Credit Card',
            'category_id' => $debt->id,
        ]);
        Transaction::create([
            'user_id' => $user->id,
            'type' => 2,
            'amount' => 5000,
            'date' => '2026-02-14',
            'description' => 'Groceries',
            'category_id' => $food->id,
        ]);

        // Uncategorized fallback
        Transaction::create([
            'user_id' => $user->id,
            'type' => 2,
            'amount' => 1000,
            'date' => '2026-02-15',
            'description' => 'Misc item',
            'category_id' => $food->id,
        ]);

        $this->actingAs($user)
            ->getJson('/api/dashboard/finance-overview')
            ->assertOk()
            ->assertJsonPath('income', 20000)
            ->assertJsonPath('expenses', 12000)
            ->assertJsonPath('net', 8000)
            ->assertJsonPath('savings', 4000)
            ->assertJsonPath('debt_payments', 2000)
            ->assertJsonPath('savings_rate', 40)
            ->assertJsonPath('dti_ratio', 10);

        $this->actingAs($user)
            ->getJson('/api/reports/monthly-income-expenses?scope=all_time')
            ->assertOk()
            ->assertJsonPath('scope', 'all_time')
            ->assertJsonPath('labels.0', '2026')
            ->assertJsonPath('income.0', 20000)
            ->assertJsonPath('expense.0', 12000);
    }

    public function test_monthly_dashboard_returns_mom_sorted_bars_and_budget_status(): void
    {
        $user = User::factory()->create();
        $salary = Category::create(['user_id' => $user->id, 'type' => 1, 'name' => 'Salary']);
        $food = Category::create(['user_id' => $user->id, 'type' => 2, 'name' => 'Food']);
        $utilities = Category::create(['user_id' => $user->id, 'type' => 2, 'name' => 'Utilities']);
        $unused = Category::create(['user_id' => $user->id, 'type' => 2, 'name' => 'Travel']);

        // Jan baseline
        Transaction::create(['user_id' => $user->id, 'type' => 1, 'amount' => 10000, 'date' => '2026-01-05', 'category_id' => $salary->id]);
        Transaction::create(['user_id' => $user->id, 'type' => 2, 'amount' => 4000, 'date' => '2026-01-12', 'category_id' => $food->id]);

        // Feb target
        Transaction::create(['user_id' => $user->id, 'type' => 1, 'amount' => 15000, 'date' => '2026-02-05', 'category_id' => $salary->id]);
        Transaction::create(['user_id' => $user->id, 'type' => 2, 'amount' => 5000, 'date' => '2026-02-10', 'category_id' => $food->id]);
        Transaction::create(['user_id' => $user->id, 'type' => 2, 'amount' => 2000, 'date' => '2026-02-15', 'category_id' => $utilities->id]);

        $budget = Budget::create([
            'user_id' => $user->id,
            'budget_name' => 'Feb Budget',
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-28',
        ]);
        BudgetItem::create([
            'budget_id' => $budget->id,
            'item_name' => 'Living Expenses',
            'category_id' => $food->id,
            'amount' => 6000,
        ]);

        // Summary + MoM
        $this->actingAs($user)
            ->getJson('/api/monthly-dashboard/summary?monthYear=2026-02')
            ->assertOk()
            ->assertJsonPath('income', 15000)
            ->assertJsonPath('expense', 7000)
            ->assertJsonPath('net', 8000)
            ->assertJsonPath('mom.income_pct', 50)
            ->assertJsonPath('mom.expense_pct', 75);

        // Bar data excludes unused ₱0 category ("Travel") and sorts Food (5000) before Utilities (2000)
        $this->actingAs($user)
            ->getJson('/api/monthly-dashboard/data?monthYear=2026-02')
            ->assertOk()
            ->assertJsonCount(2, 'labels')
            ->assertJsonPath('labels.0', 'Food')
            ->assertJsonPath('values.0', 5000)
            ->assertJsonPath('labels.1', 'Utilities');

        // Top spending includes tx_count
        $this->actingAs($user)
            ->getJson('/api/monthly-dashboard/top-spending-categories?monthYear=2026-02')
            ->assertOk()
            ->assertJsonPath('0.category', 'Food')
            ->assertJsonPath('0.tx_count', 1);

        // Budget status over 100%
        $this->actingAs($user)
            ->getJson('/api/monthly-dashboard/budget-status?monthYear=2026-02')
            ->assertOk()
            ->assertJsonPath('budget_count', 1)
            ->assertJsonPath('total_limit', 6000)
            ->assertJsonPath('total_spent', 7000)
            ->assertJsonPath('remaining_budget', -1000);
    }

    public function test_budget_item_comparison_returns_summary_health_counts_and_prior_budget_baseline(): void
    {
        $user = User::factory()->create();
        $food = Category::create(['user_id' => $user->id, 'type' => 2, 'name' => 'Food']);

        $janBudget = Budget::create([
            'user_id' => $user->id,
            'budget_name' => 'Jan 2026',
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-31',
        ]);
        $janFood = BudgetItem::create([
            'budget_id' => $janBudget->id,
            'item_name' => 'Jan Food',
            'category_id' => $food->id,
            'amount' => 4000,
        ]);
        Transaction::create([
            'user_id' => $user->id,
            'type' => 2,
            'amount' => 3000,
            'date' => '2026-01-12',
            'category_id' => $food->id,
            'budget_id' => $janBudget->id,
            'budget_item_id' => $janFood->id,
        ]);

        $febBudget = Budget::create([
            'user_id' => $user->id,
            'budget_name' => 'Feb 2026',
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-28',
        ]);
        $overItem = BudgetItem::create([
            'budget_id' => $febBudget->id,
            'item_name' => 'Groceries',
            'category_id' => $food->id,
            'amount' => 3000,
        ]);
        BudgetItem::create([
            'budget_id' => $febBudget->id,
            'item_name' => 'Dining Out',
            'category_id' => $food->id,
            'amount' => 2000,
        ]);
        BudgetItem::create([
            'budget_id' => $febBudget->id,
            'item_name' => 'Buffer Idea',
            'category_id' => $food->id,
            'amount' => 0,
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'type' => 2,
            'amount' => 3500,
            'date' => '2026-02-10',
            'category_id' => $food->id,
            'budget_id' => $febBudget->id,
            'budget_item_id' => $overItem->id,
        ]);

        $this->actingAs($user)
            ->getJson("/budgets/comparison/{$febBudget->id}")
            ->assertOk()
            ->assertJsonPath('summary.total_budget', 5000)
            ->assertJsonPath('summary.total_actual', 3500)
            ->assertJsonPath('summary.remaining', 1500)
            ->assertJsonPath('summary.over_budget_count', 1)
            ->assertJsonPath('summary.on_track_count', 1)
            ->assertJsonPath('summary.planning_count', 1)
            ->assertJsonPath('summary.prev_budget_name', 'Jan 2026')
            ->assertJsonPath('summary.prev_total_budget', 4000)
            ->assertJsonPath('summary.prev_total_actual', 3000);
    }
}
