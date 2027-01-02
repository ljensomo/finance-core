<?php

namespace Tests\Feature;

use App\Models\BillingReminder;
use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\Category;
use App\Models\GoogleCalendarConnection;
use App\Models\Transaction;
use App\Models\User;
use App\Services\GoogleCalendarService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class CalendarBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_billing_crud_and_user_isolation(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $utilities = Category::create(['user_id' => $user->id, 'type' => 2, 'name' => 'Utilities']);

        $createRes = $this->actingAs($user)->postJson('/api/calendar', [
            'title'                => 'Water Bill',
            'notes'                => 'Account #12345',
            'amount'               => 650.50,
            'category_id'          => $utilities->id,
            'billing_type'         => 'one_time',
            'due_date'             => '2027-01-18',
            'reminder_days_before' => 3,
            'is_active'            => true,
            'sync_to_google'       => false,
        ])->assertCreated()
            ->assertJsonPath('reminder.title', 'Water Bill')
            ->assertJsonPath('reminder.billing_type', 'one_time')
            ->assertJsonPath('reminder.reminder_days_before', 3);

        $id = $createRes->json('reminder.id');

        // Another user cannot view, update, or delete it
        $this->actingAs($otherUser)->getJson("/api/calendar/{$id}")->assertNotFound();
        $this->actingAs($otherUser)->putJson("/api/calendar/{$id}", [
            'title'        => 'Hacked',
            'amount'       => 1,
            'billing_type' => 'one_time',
            'due_date'     => '2027-01-18',
        ])->assertNotFound();
        $this->actingAs($otherUser)->deleteJson("/api/calendar/{$id}")->assertNotFound();

        // Owner updates it
        $this->actingAs($user)->putJson("/api/calendar/{$id}", [
            'title'                => 'Maynilad Water Bill',
            'amount'               => 720,
            'category_id'          => $utilities->id,
            'billing_type'         => 'one_time',
            'due_date'             => '2027-01-20',
            'reminder_days_before' => 1,
            'is_active'            => true,
            'sync_to_google'       => false,
        ])->assertOk()
            ->assertJsonPath('reminder.title', 'Maynilad Water Bill');

        // Owner deletes it
        $this->actingAs($user)->deleteJson("/api/calendar/{$id}")->assertOk();
        $this->assertSoftDeleted('billing_reminders', ['id' => $id]);
    }

    public function test_recurring_date_expansion_across_months_respects_day_clamping_and_end_date(): void
    {
        $user = User::factory()->create();

        // Monthly on the 31st should map cleanly to Jan 31, Feb 28, Mar 31
        $this->actingAs($user)->postJson('/api/calendar', [
            'title'                => 'Month-End Hosting',
            'amount'               => 1200,
            'billing_type'         => 'recurring',
            'due_date'             => '2027-01-31',
            'recurrence_frequency' => 'monthly',
            'recurrence_end_date'  => '2027-03-31',
            'reminder_days_before' => 2,
        ])->assertCreated();

        // Weekly billing starting Jan 15 ending Jan 29 -> 3 occurrences in Jan
        $this->actingAs($user)->postJson('/api/calendar', [
            'title'                => 'Weekly Allowance',
            'amount'               => 500,
            'billing_type'         => 'recurring',
            'due_date'             => '2027-01-15',
            'recurrence_frequency' => 'weekly',
            'recurrence_end_date'  => '2027-01-29',
            'reminder_days_before' => 0,
        ])->assertCreated();

        $febRes = $this->actingAs($user)->getJson('/api/calendar/occurrences?month=2027-02')
            ->assertOk();
        $febDates = collect($febRes->json('occurrences'))->pluck('occurrence_date')->all();
        $this->assertSame(['2027-02-28'], $febDates);

        $marRes = $this->actingAs($user)->getJson('/api/calendar/occurrences?month=2027-03')
            ->assertOk();
        $marDates = collect($marRes->json('occurrences'))->pluck('occurrence_date')->all();
        $this->assertSame(['2027-03-31'], $marDates);

        // April is past recurrence_end_date (2027-03-31)
        $aprRes = $this->actingAs($user)->getJson('/api/calendar/occurrences?month=2027-04')
            ->assertOk();
        $this->assertCount(0, $aprRes->json('occurrences'));

        // January includes 3 weekly + 1 monthly = 4 occurrences
        $janRes = $this->actingAs($user)->getJson('/api/calendar/occurrences?month=2027-01')
            ->assertOk();
        $this->assertCount(4, $janRes->json('occurrences'));
        $this->assertSame(2700, (int) $janRes->json('summary.total_due'));
    }

    public function test_per_occurrence_paid_status_does_not_affect_other_cycles_and_can_record_transaction(): void
    {
        $user = User::factory()->create();
        $internet = Category::create(['user_id' => $user->id, 'type' => 2, 'name' => 'Internet']);
        $budget = Budget::create([
            'user_id'     => $user->id,
            'budget_name' => 'Feb 2027',
            'start_date'  => '2027-02-01',
            'end_date'    => '2027-02-28',
        ]);
        $budgetItem = BudgetItem::create([
            'budget_id'   => $budget->id,
            'item_name'   => 'Fiber Internet',
            'category_id' => $internet->id,
            'amount'      => 1699,
            'tag'         => 'fiber_internet',
        ]);

        $reminderId = $this->actingAs($user)->postJson('/api/calendar', [
            'title'                => 'Fiber Plan',
            'amount'               => 1699,
            'category_id'          => $internet->id,
            'billing_type'         => 'recurring',
            'due_date'             => '2027-01-10',
            'recurrence_frequency' => 'monthly',
            'reminder_days_before' => 3,
        ])->assertCreated()->json('reminder.id');

        // Mark February occurrence as paid and record an expense transaction with budget + tag
        $this->actingAs($user)->postJson("/api/calendar/{$reminderId}/occurrence-status", [
            'occurrence_date'    => '2027-02-10',
            'status'             => 'paid',
            'record_transaction' => true,
            'budget_id'          => $budget->id,
            'budget_item_id'     => $budgetItem->id,
        ])->assertOk()
            ->assertJsonPath('status', 'paid');

        $this->assertDatabaseHas('transactions', [
            'user_id'        => $user->id,
            'type'           => 2,
            'amount'         => 1699,
            'description'    => 'Fiber Plan',
            'category_id'    => $internet->id,
            'budget_id'      => $budget->id,
            'budget_item_id' => $budgetItem->id,
        ]);
        $createdTx = Transaction::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('2027-02-10', $createdTx->date->format('Y-m-d'));
        $this->assertSame(1, Transaction::where('user_id', $user->id)->count());

        // Calling paid again should not duplicate the transaction
        $this->actingAs($user)->postJson("/api/calendar/{$reminderId}/occurrence-status", [
            'occurrence_date'    => '2027-02-10',
            'status'             => 'paid',
            'record_transaction' => true,
            'budget_id'          => $budget->id,
        ])->assertOk();
        $this->assertSame(1, Transaction::where('user_id', $user->id)->count());

        // February is paid, March remains pending
        $feb = $this->actingAs($user)->getJson('/api/calendar/occurrences?month=2027-02')->assertOk();
        $this->assertSame('paid', $feb->json('occurrences.0.occurrence_status'));
        $this->assertSame(0, (int) $feb->json('summary.total_due'));
        $this->assertSame(1699, (int) $feb->json('summary.total_paid'));

        $mar = $this->actingAs($user)->getJson('/api/calendar/occurrences?month=2027-03')->assertOk();
        $this->assertSame('pending', $mar->json('occurrences.0.occurrence_status'));
        $this->assertSame(1699, (int) $mar->json('summary.total_due'));
    }

    public function test_google_calendar_event_payload_and_rrule_generation(): void
    {
        $service = new GoogleCalendarService();

        $reminder = new BillingReminder([
            'title'                => 'Quarterly Association Dues',
            'notes'                => 'Pay via bank transfer',
            'amount'               => 3500,
            'billing_type'         => 'recurring',
            'due_date'             => '2027-01-05',
            'recurrence_frequency' => 'quarterly',
            'recurrence_end_date'  => '2027-12-31',
            'reminder_days_before' => 3,
        ]);

        $payload = $service->buildEventPayload($reminder);

        $this->assertSame('Quarterly Association Dues (₱3,500.00)', $payload['summary']);
        $this->assertSame('2027-01-05', $payload['start']['date']);
        $this->assertSame('2027-01-06', $payload['end']['date']);
        $this->assertSame(['RRULE:FREQ=MONTHLY;INTERVAL=3;UNTIL=20271231'], $payload['recurrence']);
        $this->assertSame(4320, $payload['reminders']['overrides'][0]['minutes']);
    }

    public function test_google_calendar_sync_handles_errors_gracefully_and_supports_mocked_sync_endpoints(): void
    {
        $user = User::factory()->create();

        // Real GoogleCalendarService gracefully records error when not configured/connected without blocking local save
        config()->set('services.google_calendar.client_id', null);
        config()->set('services.google_calendar.client_secret', null);

        $res = $this->actingAs($user)->postJson('/api/calendar', [
            'title'                => 'Electricity',
            'amount'               => 2400,
            'billing_type'         => 'one_time',
            'due_date'             => '2027-01-25',
            'reminder_days_before' => 1,
            'sync_to_google'       => true,
        ])->assertCreated();

        $this->assertFalse($res->json('google_sync.synced'));
        $this->assertNotEmpty($res->json('google_sync.error'));
        $this->assertDatabaseHas('billing_reminders', [
            'id'             => $res->json('reminder.id'),
            'sync_to_google' => true,
        ]);

        // Now mock GoogleCalendarService for sync-all and disconnect endpoints
        GoogleCalendarConnection::create([
            'user_id'      => $user->id,
            'google_email' => 'user@example.com',
            'calendar_id'  => 'primary',
            'access_token' => 'fake-access-token',
        ]);

        $mock = Mockery::mock(GoogleCalendarService::class)->makePartial();
        $mock->shouldReceive('isConfigured')->andReturn(true);
        $mock->shouldReceive('syncAllForUser')->once()->andReturn([
            'synced' => 1,
            'failed' => 0,
            'errors' => [],
        ]);
        $mock->shouldReceive('disconnect')->once();
        $this->app->instance(GoogleCalendarService::class, $mock);

        $this->actingAs($user)->getJson('/api/calendar/google/status')
            ->assertOk()
            ->assertJsonPath('configured', true)
            ->assertJsonPath('connected', true)
            ->assertJsonPath('google_email', 'user@example.com');

        $this->actingAs($user)->postJson('/api/calendar/google/sync')
            ->assertOk()
            ->assertJsonPath('synced', 1);

        $this->actingAs($user)->postJson('/api/calendar/google/disconnect')
            ->assertOk();

        // Invalid OAuth state redirects cleanly with google_error
        $this->actingAs($user)->get('/api/calendar/google/callback?state=invalid&code=abc')
            ->assertRedirect();
    }
}
