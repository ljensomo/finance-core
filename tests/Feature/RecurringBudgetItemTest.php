<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecurringBudgetItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_auto_populates_eligible_repeating_items_with_end_date_cutoff_and_isolation(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $utilities = Category::create(['user_id' => $user->id, 'type' => 2, 'name' => 'Utilities']);
        $otherCat = Category::create(['user_id' => $otherUser->id, 'type' => 2, 'name' => 'Rent']);

        $janBudget = Budget::create([
            'user_id' => $user->id,
            'budget_name' => 'Jan 2027',
            'start_date' => '2027-01-01',
            'end_date' => '2027-01-31',
        ]);

        // Other user's repeating item must never be cloned
        $otherBudget = Budget::create([
            'user_id' => $otherUser->id,
            'budget_name' => 'Other Jan',
            'start_date' => '2027-01-01',
            'end_date' => '2027-01-31',
        ]);
        BudgetItem::create([
            'budget_id' => $otherBudget->id,
            'item_name' => 'Secret Rent',
            'category_id' => $otherCat->id,
            'amount' => 99999,
            'is_recurring' => true,
            'recurrence_frequency' => 'every_budget',
        ]);

        // Create active repeating item + expired repeating item + non-repeating item
        $this->actingAs($user)->postJson('/api/budget-items', [
            'budget_id' => $janBudget->id,
            'item_name' => 'Fiber Internet',
            'category_id' => $utilities->id,
            'amount' => 1699,
            'is_recurring' => true,
            'recurrence_frequency' => 'monthly',
        ])->assertCreated()
            ->assertJsonPath('is_recurring', true)
            ->assertJsonPath('recurrence_frequency', 'monthly');

        $this->actingAs($user)->postJson('/api/budget-items', [
            'budget_id' => $janBudget->id,
            'item_name' => 'Short Promo Plan',
            'category_id' => $utilities->id,
            'amount' => 499,
            'is_recurring' => true,
            'recurrence_frequency' => 'every_budget',
            'recurrence_end_date' => '2027-01-15',
        ])->assertCreated();

        $this->actingAs($user)->postJson('/api/budget-items', [
            'budget_id' => $janBudget->id,
            'item_name' => 'One-off Repair',
            'category_id' => $utilities->id,
            'amount' => 800,
            'is_recurring' => false,
        ])->assertCreated();

        // Creating Feb 2027 budget auto-clones Fiber Internet only
        $febRes = $this->actingAs($user)->postJson('/api/budgets', [
            'budget_name' => 'Feb 2027',
            'start_date' => '2027-02-01',
            'end_date' => '2027-02-28',
            'include_recurring_items' => true,
        ]);

        $febRes->assertCreated()->assertJsonPath('recurring_items_added', 1);
        $febBudgetId = $febRes->json('id');

        $febItems = BudgetItem::where('budget_id', $febBudgetId)->get();
        $this->assertCount(1, $febItems);
        $this->assertSame('Fiber Internet', $febItems[0]->item_name);
        $this->assertTrue($febItems[0]->is_recurring);
        $this->assertNotNull($febItems[0]->recurring_source_id);

        // Creating March budget with include_recurring_items=false adds 0 items
        $marRes = $this->actingAs($user)->postJson('/api/budgets', [
            'budget_name' => 'Mar 2027',
            'start_date' => '2027-03-01',
            'end_date' => '2027-03-31',
            'include_recurring_items' => false,
        ]);

        $marRes->assertCreated()->assertJsonPath('recurring_items_added', 0);
        $marBudgetId = $marRes->json('id');
        $this->assertSame(0, BudgetItem::where('budget_id', $marBudgetId)->count());

        // Idempotent manual import into Feb 2027 must skip Fiber Internet cleanly
        $this->actingAs($user)
            ->postJson("/api/budgets/{$febBudgetId}/import-recurring")
            ->assertOk()
            ->assertJsonPath('added_count', 0);

        // Manual import into Mar 2027 adds Fiber Internet once, and repeating it adds 0
        $this->actingAs($user)
            ->postJson("/api/budgets/{$marBudgetId}/import-recurring")
            ->assertOk()
            ->assertJsonPath('added_count', 1);

        $this->actingAs($user)
            ->postJson("/api/budgets/{$marBudgetId}/import-recurring")
            ->assertOk()
            ->assertJsonPath('added_count', 0);

        // Turning off repeating on latest item stops future clones while keeping past snapshots intact
        $marItem = BudgetItem::where('budget_id', $marBudgetId)->firstOrFail();
        $this->actingAs($user)
            ->patchJson("/api/budget-items/{$marItem->id}/toggle-recurring", ['is_recurring' => false])
            ->assertOk()
            ->assertJsonPath('is_recurring', false);

        $aprRes = $this->actingAs($user)->postJson('/api/budgets', [
            'budget_name' => 'Apr 2027',
            'start_date' => '2027-04-01',
            'end_date' => '2027-04-30',
            'include_recurring_items' => true,
        ]);

        $aprRes->assertCreated()->assertJsonPath('recurring_items_added', 0);
        $this->assertTrue(BudgetItem::where('budget_id', $febBudgetId)->exists());
    }
}
