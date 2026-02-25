<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BalanceOperationApiSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_balance_operation_requires_authentication(): void
    {
        $response = $this->postJson('/api/balance/operations', [
            'type' => 'credit',
            'amount' => '10.5',
            'external_id' => 'api-sec-unauth-1',
            'status' => 'confirmed',
        ]);

        $response->assertUnauthorized();
    }

    public function test_authenticated_user_is_used_even_if_payload_contains_foreign_user_id(): void
    {
        $authenticatedUser = $this->createUser('auth_user_');
        $foreignUser = $this->createUser('foreign_user_');

        $this->actingAs($authenticatedUser, 'sanctum');

        $response = $this->postJson('/api/balance/operations', [
            'user_id' => $foreignUser->id,
            'type' => 'credit',
            'amount' => '3.25',
            'external_id' => 'api-sec-auth-user-1',
            'status' => 'confirmed',
            'reason' => 'security-test',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.user_id', $authenticatedUser->id);

        $this->assertDatabaseHas('ledger_operations', [
            'user_id' => $authenticatedUser->id,
            'external_id' => 'api-sec-auth-user-1',
            'amount' => '3.250000000000000000',
        ]);

        $this->assertDatabaseMissing('ledger_operations', [
            'user_id' => $foreignUser->id,
            'external_id' => 'api-sec-auth-user-1',
        ]);
    }

    public function test_amount_validation_rejects_scientific_notation_and_more_than_18_decimals(): void
    {
        $authenticatedUser = $this->createUser('amount_user_');
        $this->actingAs($authenticatedUser, 'sanctum');

        $scientificNotationResponse = $this->postJson('/api/balance/operations', [
            'type' => 'credit',
            'amount' => '1e3',
            'external_id' => 'api-sec-amount-1',
            'status' => 'confirmed',
        ]);

        $scientificNotationResponse
            ->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);

        $tooPreciseResponse = $this->postJson('/api/balance/operations', [
            'type' => 'credit',
            'amount' => '1.1234567890123456789',
            'external_id' => 'api-sec-amount-2',
            'status' => 'confirmed',
        ]);

        $tooPreciseResponse
            ->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);
    }

    private function createUser(string $emailPrefix): User
    {
        $userId = DB::table('users')->insertGetId([
            'name' => 'API Security Test User',
            'email' => uniqid($emailPrefix, true).'@example.com',
            'password' => bcrypt('password'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->findOrFail($userId);
    }
}
