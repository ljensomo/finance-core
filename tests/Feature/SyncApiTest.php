<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WishlistCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SyncApiTest extends TestCase
{
    use RefreshDatabase;

    private function authenticateUser(User $user, string $deviceId = 'test-android-1'): string
    {
        $response = $this->postJson('/api/sync/auth/login', [
            'email'     => $user->email,
            'password'  => 'password',
            'device_id' => $deviceId,
        ]);

        $response->assertOk()->assertJsonStructure(['token', 'server_time', 'user']);

        return $response->json('token');
    }

    public function test_ping_and_pin_login(): void
    {
        $this->getJson('/api/sync/ping')
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $user = User::factory()->create([
            'password' => Hash::make('secret123'),
            'pin'      => Hash::make('1234'),
        ]);

        $this->getJson('/api/sync/auth/pin-users')
            ->assertOk()
            ->assertJsonFragment(['id' => $user->id, 'email' => $user->email]);

        $this->postJson('/api/sync/auth/login', [
            'user_id'   => $user->id,
            'pin'       => '1234',
            'device_id' => 'pixel-8',
        ])->assertOk()->assertJsonStructure(['token', 'user']);
    }

    public function test_push_applies_topological_changes_and_enforces_idempotency(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $token = $this->authenticateUser($user);

        $catUuid = (string) Str::uuid();
        $budgetUuid = (string) Str::uuid();
        $txUuid = (string) Str::uuid();
        $idempotencyKey = (string) Str::uuid();

        // Intentionally push child transaction before parent category & budget
        $payload = [
            'device_id'       => 'test-android-1',
            'idempotency_key' => $idempotencyKey,
            'changes'         => [
                [
                    'entity'       => 'transactions',
                    'op'           => 'upsert',
                    'uuid'         => $txUuid,
                    'base_version' => 0,
                    'payload'      => [
                        'type'          => 2,
                        'amount'        => '150.50',
                        'date'          => '2026-12-21',
                        'description'   => 'Lunch',
                        'category_uuid' => $catUuid,
                        'budget_uuid'   => $budgetUuid,
                    ],
                ],
                [
                    'entity'       => 'budgets',
                    'op'           => 'upsert',
                    'uuid'         => $budgetUuid,
                    'base_version' => 0,
                    'payload'      => [
                        'budget_name' => 'December Budget',
                        'start_date'  => '2026-12-01',
                        'end_date'    => '2026-12-31',
                        'status'      => 1,
                    ],
                ],
                [
                    'entity'       => 'categories',
                    'op'           => 'upsert',
                    'uuid'         => $catUuid,
                    'base_version' => 0,
                    'payload'      => [
                        'type' => 2,
                        'name' => 'Food',
                    ],
                ],
            ],
        ];

        $first = $this->withToken($token)->postJson('/api/sync/push', $payload);
        $first->assertOk()
            ->assertJsonCount(3, 'applied')
            ->assertJsonCount(0, 'conflicts')
            ->assertJsonCount(0, 'errors');

        $this->assertDatabaseHas('categories', ['uuid' => $catUuid, 'name' => 'Food', 'version' => 1]);
        $this->assertDatabaseHas('budgets', ['uuid' => $budgetUuid, 'budget_name' => 'December Budget', 'version' => 1]);
        $this->assertDatabaseHas('transactions', ['uuid' => $txUuid, 'description' => 'Lunch', 'version' => 1]);

        // Replaying the exact same idempotency_key returns cached response without bumping version
        $replay = $this->withToken($token)->postJson('/api/sync/push', $payload);
        $replay->assertOk()->assertExactJson($first->json());
        $this->assertDatabaseHas('transactions', ['uuid' => $txUuid, 'version' => 1]);
    }

    public function test_push_detects_server_wins_conflict_and_returns_canonical_record(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $token = $this->authenticateUser($user);

        $category = Category::create([
            'user_id' => $user->id,
            'type'    => 2,
            'name'    => 'Original',
        ]);
        // Simulate a web edit bumping version from 1 to 2
        $category->update(['name' => 'Server Updated']);

        $response = $this->withToken($token)->postJson('/api/sync/push', [
            'device_id'       => 'test-android-1',
            'idempotency_key' => (string) Str::uuid(),
            'changes'         => [
                [
                    'entity'       => 'categories',
                    'op'           => 'upsert',
                    'uuid'         => $category->uuid,
                    'base_version' => 1,
                    'payload'      => [
                        'type' => 2,
                        'name' => 'Stale Android Edit',
                    ],
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonCount(0, 'applied')
            ->assertJsonCount(1, 'conflicts')
            ->assertJsonPath('conflicts.0.uuid', $category->uuid)
            ->assertJsonPath('conflicts.0.server_record.name', 'Server Updated')
            ->assertJsonPath('conflicts.0.server_record.version', 2);

        $this->assertDatabaseHas('categories', [
            'uuid'    => $category->uuid,
            'name'    => 'Server Updated',
            'version' => 2,
        ]);
    }

    public function test_pull_returns_user_scoped_updates_soft_deletes_and_wishlist_categories(): void
    {
        $userA = User::factory()->create(['password' => Hash::make('password')]);
        $userB = User::factory()->create(['password' => Hash::make('password')]);

        WishlistCategory::create(['name' => 'Tech & Gadgets', 'type' => 1, 'status' => 1]);

        $catA = Category::create(['user_id' => $userA->id, 'type' => 2, 'name' => 'Transport']);
        $catB = Category::create(['user_id' => $userB->id, 'type' => 2, 'name' => 'Other User Cat']);
        $txA = Transaction::create([
            'user_id'     => $userA->id,
            'type'        => 2,
            'amount'      => 99.00,
            'date'        => '2026-12-21',
            'description' => 'Taxi',
            'category_id' => $catA->id,
        ]);
        $txA->delete();

        $token = $this->authenticateUser($userA);

        $pull = $this->withToken($token)->getJson('/api/sync/pull');
        $pull->assertOk()
            ->assertJsonPath('has_more', false)
            ->assertJsonCount(1, 'wishlist_categories')
            ->assertJsonCount(1, 'changes.categories')
            ->assertJsonCount(1, 'changes.transactions')
            ->assertJsonPath('changes.categories.0.uuid', $catA->uuid)
            ->assertJsonPath('changes.transactions.0.uuid', $txA->uuid);

        $this->assertNotNull($pull->json('changes.transactions.0.deleted_at'));
        $this->assertStringNotContainsString($catB->uuid, (string) $pull->getContent());
    }
}
