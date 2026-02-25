<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InsufficientBalanceException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBalanceOperationRequest;
use App\Models\LedgerOperation;
use App\Models\UserBalance;
use App\Services\BalanceService;
use Throwable;

/**
 * Обрабатывает запрос на создание операции по балансу текущего пользователя.
 */
class BalanceOperationController extends Controller
{
    /**
     * Создает credit/debit-операцию для авторизованного пользователя.
     *
     * user_id не принимается из payload и берется из auth-контекста.
     */
    public function __invoke(StoreBalanceOperationRequest $request, BalanceService $balanceService)
    {
        $payload = $request->validated();
        $userId = $request->user()->id;

        try {
            $status = $payload['status'] ?? LedgerOperation::STATUS_CONFIRMED;

            $operation = $payload['type'] === LedgerOperation::TYPE_CREDIT
                ? $balanceService->credit(
                    $userId,
                    (string) $payload['amount'],
                    $payload['external_id'],
                    $status,
                    $payload['reason'] ?? null
                )
                : $balanceService->debit(
                    $userId,
                    (string) $payload['amount'],
                    $payload['external_id'],
                    $status,
                    $payload['reason'] ?? null
                );

            $balance = UserBalance::query()->where('user_id', $userId)->first();

            return response()->json([
                'data' => [
                    'id' => $operation->id,
                    'user_id' => $operation->user_id,
                    'type' => $operation->type,
                    'status' => $operation->status,
                    'amount' => $operation->amount,
                    'external_id' => $operation->external_id,
                    'reason' => $operation->reason,
                    'balance' => $balance?->available_balance ?? '0',
                ],
            ], 201);
        } catch (InsufficientBalanceException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Unexpected error.',
            ], 500);
        }
    }
}
