<?php

namespace Modules\Points\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointAccount extends Model
{
    protected $table = 'point_accounts';

    protected $fillable = [
        'user_id',
        'balance',
        'frozen',
        'total_earned',
        'total_consumed',
    ];

    protected $casts = [
        'balance' => 'integer',
        'frozen' => 'integer',
        'total_earned' => 'integer',
        'total_consumed' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('points.models.user', \Modules\Member\Models\Member::class), 'user_id');
    }

    /**
     * 获取总积分（可用 + 冻结）
     */
    public function getTotalAttribute(): int
    {
        return $this->balance + $this->frozen;
    }

    /**
     * 检查是否有足够积分
     */
    public function hasEnough(int $points): bool
    {
        return $this->balance >= $points;
    }
}
