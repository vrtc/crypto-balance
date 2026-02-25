<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Модель доступного баланса пользователя.
 */
class UserBalance extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'available_balance',
    ];

    protected $casts = [
        'available_balance' => 'decimal:18',
    ];

    /**
     * Пользователь, владелец баланса.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
