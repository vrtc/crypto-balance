<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Модель записи журналируемой операции по балансу пользователя.
 *
 * Статусы:
 * - pending: операция ожидает подтверждения;
 * - confirmed: операция подтверждена и влияет на баланс;
 * - failed: операция завершилась ошибкой и не влияет на баланс.
 */
class LedgerOperation extends Model
{
    use HasFactory;

    public const TYPE_CREDIT = 'credit';
    public const TYPE_DEBIT = 'debit';

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'user_id',
        'type',
        'status',
        'amount',
        'external_id',
        'reason',
    ];

    protected $casts = [
        'amount' => 'decimal:18',
    ];

    /**
     * Пользователь, к которому относится операция.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
