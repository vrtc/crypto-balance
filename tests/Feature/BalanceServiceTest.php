<?php

namespace Tests\Feature;

use App\Exceptions\InsufficientBalanceException;
use App\Models\LedgerOperation;
use App\Services\BalanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BalanceServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_confirmed_credit_updates_balance(): void
    {
        $userId = $this->createUser();

        $service = app(BalanceService::class);

        $operation = $service->credit($userId, '10.5', 'tx-credit-1');

        $this->assertSame(LedgerOperation::TYPE_CREDIT, $operation->type);
        $this->assertSame(LedgerOperation::STATUS_CONFIRMED, $operation->status);

        $this->assertDatabaseHas('user_balances', [
            'user_id' => $userId,
            'available_balance' => '10.500000000000000000',
        ]);
    }

    public function test_confirmed_debit_fails_when_balance_is_insufficient(): void
    {
        $userId = $this->createUser();

        $service = app(BalanceService::class);

        $service->credit($userId, '5', 'tx-credit-2');

        $this->expectException(InsufficientBalanceException::class);
        $service->debit($userId, '7', 'tx-debit-1');
    }

    public function test_duplicate_external_id_is_idempotent(): void
    {
        $userId = $this->createUser();

        $service = app(BalanceService::class);

        $first = $service->credit($userId, '3', 'tx-idem-1');
        $second = $service->credit($userId, '3', 'tx-idem-1');

        $this->assertSame($first->id, $second->id);

        $this->assertDatabaseCount('ledger_operations', 1);
        $this->assertDatabaseHas('user_balances', [
            'user_id' => $userId,
            'available_balance' => '3.000000000000000000',
        ]);
    }

    private function createUser(): int
    {
        return DB::table('users')->insertGetId([
            'name' => 'Test User',
            'email' => uniqid('user_', true).'@example.com',
            'password' => bcrypt('password'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
