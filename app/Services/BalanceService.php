<?php

namespace App\Services;

use App\Exceptions\InsufficientBalanceException;
use App\Models\LedgerOperation;
use App\Models\UserBalance;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Сервис обработки операций по пользовательскому балансу.
 *
 * Инварианты:
 * - операция идемпотентна в пределах (user_id, external_id);
 * - баланс изменяется только для операций со статусом confirmed;
 * - отрицательный баланс не допускается.
 */
class BalanceService
{
    /**
     * Создает операцию зачисления средств.
     *
     * @throws InvalidArgumentException
     * @throws QueryException
     */
    public function credit(
        int $userId,
        string $amount,
        string $externalId,
        string $status = LedgerOperation::STATUS_CONFIRMED,
        ?string $reason = null
    ): LedgerOperation {
        return $this->createOperation(
            $userId,
            LedgerOperation::TYPE_CREDIT,
            $amount,
            $externalId,
            $status,
            $reason
        );
    }

    /**
     * Создает операцию списания средств.
     *
     * @throws InsufficientBalanceException
     * @throws InvalidArgumentException
     * @throws QueryException
     */
    public function debit(
        int $userId,
        string $amount,
        string $externalId,
        string $status = LedgerOperation::STATUS_CONFIRMED,
        ?string $reason = null
    ): LedgerOperation {
        return $this->createOperation(
            $userId,
            LedgerOperation::TYPE_DEBIT,
            $amount,
            $externalId,
            $status,
            $reason
        );
    }

    /**
     * Создает запись в ledger и при confirmed-статусе синхронно обновляет баланс.
     *
     * @throws InsufficientBalanceException
     * @throws InvalidArgumentException
     * @throws QueryException
     */
    private function createOperation(
        int $userId,
        string $type,
        string $amount,
        string $externalId,
        string $status,
        ?string $reason
    ): LedgerOperation {
        if (!in_array($type, [LedgerOperation::TYPE_CREDIT, LedgerOperation::TYPE_DEBIT], true)) {
            throw new InvalidArgumentException('Unsupported operation type.');
        }

        if (!in_array($status, [
            LedgerOperation::STATUS_PENDING,
            LedgerOperation::STATUS_CONFIRMED,
            LedgerOperation::STATUS_FAILED,
        ], true)) {
            throw new InvalidArgumentException('Unsupported operation status.');
        }

        return DB::transaction(function () use ($userId, $type, $amount, $externalId, $status, $reason) {
            $existingOperation = LedgerOperation::query()
                ->where('user_id', $userId)
                ->where('external_id', $externalId)
                ->lockForUpdate()
                ->first();

            if ($existingOperation !== null) {
                return $existingOperation;
            }

            $balance = UserBalance::query()
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if ($balance === null) {
                try {
                    UserBalance::query()->create([
                        'user_id' => $userId,
                        'available_balance' => '0',
                    ]);
                } catch (QueryException $exception) {
                    $sqlState = $exception->errorInfo[0] ?? null;

                    if ($sqlState !== '23000' && $sqlState !== '23505') {
                        throw $exception;
                    }
                }

                $balance = UserBalance::query()
                    ->where('user_id', $userId)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            if ($status === LedgerOperation::STATUS_CONFIRMED && $type === LedgerOperation::TYPE_DEBIT) {
                if (bccomp($balance->available_balance, $amount, 18) < 0) {
                    throw new InsufficientBalanceException('Insufficient funds.');
                }
            }

            $operation = LedgerOperation::query()->create([
                'user_id' => $userId,
                'type' => $type,
                'status' => $status,
                'amount' => $amount,
                'external_id' => $externalId,
                'reason' => $reason,
            ]);

            if ($status === LedgerOperation::STATUS_CONFIRMED) {
                if ($type === LedgerOperation::TYPE_CREDIT) {
                    $balance->available_balance = bcadd($balance->available_balance, $amount, 18);
                } else {
                    $balance->available_balance = bcsub($balance->available_balance, $amount, 18);
                }

                $balance->save();
            }

            return $operation;
        }, 3);
    }
}
