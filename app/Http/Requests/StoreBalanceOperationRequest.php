<?php

namespace App\Http\Requests;

use App\Models\LedgerOperation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Валидация входных данных для операций по балансу.
 */
class StoreBalanceOperationRequest extends FormRequest
{
    /**
     * Разрешает запрос только авторизованным пользователям.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Правила валидации payload для создания операции.
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in([
                LedgerOperation::TYPE_CREDIT,
                LedgerOperation::TYPE_DEBIT,
            ])],
            'amount' => ['required', 'regex:/^(?:0|[1-9]\d{0,17})(?:\.\d{1,18})?$/', 'gt:0'],
            'external_id' => ['required', 'string', 'max:191'],
            'status' => ['sometimes', Rule::in([
                LedgerOperation::STATUS_PENDING,
                LedgerOperation::STATUS_CONFIRMED,
                LedgerOperation::STATUS_FAILED,
            ])],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
