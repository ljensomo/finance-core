<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class YearEndReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_year_end_review(): void
    {
        $this->get('/year-end-review')->assertRedirect('/login');
        $this->getJson('/api/year-end-review')->assertUnauthorized();
    }

    public function test_authenticated_user_receives_year_end_analytics_with_yoy_and_isolation(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $salaryCat = Category::create([
            'user_id' => $user->id,
            'type' => 1,
            'name' => 'Salary',
            'description' => 'Monthly pay',
        ]);

        $foodCat = Category::create([
            'user_id' => $user->id,
            'type' => 2,
            'name' => 'Food',
            'description' => 'Dining and groceries',
        ]);

        $groceriesSub = SubCategory::create([
            'user_id' => $user->id,
            'category_id' => $foodCat->id,
            'name' => 'Groceries',
        ]);

        $budget = Budget::create([
            'user_id' => $user->id,
            'budget_name' => 'Jan 2026 Budget',
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-31',
        ]);

        $budgetItem = BudgetItem::create([
            'budget_id' => $budget->id,
            'item_name' => 'Weekly Groceries',
            'category_id' => $foodCat->id,
            'sub_category_id' => $groceriesSub->id,
            'amount' => 5000,
        ]);

        // 2025 baseline data
        Transaction::create([
            'user_id' => $user->id,
            'type' => 1,
            'amount' => 10000,
            'date' => '2025-05-15',
            'description' => 'May 2025 Salary',
            'category_id' => $salaryCat->id,
        ]);
        Transaction::create([
            'user_id' => $user->id,
            'type' => 2,
            'amount' => 4000,
            'date' => '2025-05-20',
            'description' => 'May 2025 Food',
            'category_id' => $foodCat->id,
        ]);

        // 2026 target year data
        Transaction::create([
            'user_id' => $user->id,
            'type' => 1,
            'amount' => 15000,
            'date' => '2026-01-15',
            'description' => 'Jan 2026 Salary',
            'category_id' => $salaryCat->id,
        ]);
        Transaction::create([
            'user_id' => $user->id,
            'type' => 2,
            'amount' => 3000,
            'date' => '2026-01-18',
            'description' => 'Supermarket haul',
            'category_id' => $foodCat->id,
            'budget_id' => $budget->id,
            'budget_item_id' => $budgetItem->id,
        ]);
        Transaction::create([
            'user_id' => $user->id,
            'type' => 2,
            'amount' => 2000,
            'date' => '2026-03-10',
            'description' => 'Dinner out',
            'category_id' => $foodCat->id,
        ]);

        // Other user's data must never be included
        Transaction::create([
            'user_id' => $otherUser->id,
            'type' => 1,
            'amount' => 999999,
            'date' => '2026-01-10',
            'description' => 'Other user income',
            'category_id' => $salaryCat->id,
        ]);

        $response = $this->actingAs($user)->getJson('/api/year-end-review?year=2026');

        $response->assertOk()
            ->assertJsonPath('year', 2026)
            ->assertJsonPath('has_data', true)
            ->assertJsonPath('summary.income', 15000)
            ->assertJsonPath('summary.expenses', 5000)
            ->assertJsonPath('summary.net_savings', 10000)
            ->assertJsonPath('summary.transaction_count', 3)
            ->assertJsonPath('prev_year.year', 2025)
            ->assertJsonPath('prev_year.has_data', true)
            ->assertJsonPath('yoy.income_pct', 50)
            ->assertJsonPath('yoy.expenses_pct', 25)
            ->assertJsonCount(12, 'monthly_series')
            ->assertJsonPath('monthly_series.0.label', 'Jan')
            ->assertJsonPath('monthly_series.0.income', 15000)
            ->assertJsonPath('monthly_series.0.expenses', 3000)
            ->assertJsonPath('monthly_series.1.income', 0)
            ->assertJsonPath('expense_categories.0.name', 'Food')
            ->assertJsonPath('expense_categories.0.amount', 5000)
            ->assertJsonPath('expense_categories.0.sub_categories.0.name', 'Groceries')
            ->assertJsonPath('income_categories.0.name', 'Salary')
            ->assertJsonPath('income_categories.0.amount', 15000)
            ->assertJsonPath('budgets.items.0.budget_name', 'Jan 2026 Budget')
            ->assertJsonPath('budgets.items.0.budgeted', 5000)
            ->assertJsonPath('budgets.items.0.actual', 3000)
            ->assertJsonPath('highlights.highest_spend_month.label', 'Jan')
            ->assertJsonPath('highlights.lowest_spend_month.label', 'Mar')
            ->assertJsonPath('highlights.highest_income_month.label', 'Jan')
            ->assertJsonPath('highlights.top_expenses.0.description', 'Supermarket haul');

        // Empty year state check
        $emptyResponse = $this->actingAs($user)->getJson('/api/year-end-review?year=2020');
        $emptyResponse->assertOk()
            ->assertJsonPath('year', 2020)
            ->assertJsonPath('has_data', false)
            ->assertJsonCount(12, 'monthly_series');

        // CSV export check
        $csvResponse = $this->actingAs($user)->get('/api/year-end-review/export?year=2026');
        $csvResponse->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Finance Core - Year-End Review (2026)', $csvResponse->getContent());
        $this->assertStringContainsString('Food,5000.00,100%,2,25%', $csvResponse->getContent());
    }
}
