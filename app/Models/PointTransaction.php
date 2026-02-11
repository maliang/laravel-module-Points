<?php

namespace Modules\Points\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointTransaction extends Model
{
    protected $table = 'point_transactions';

    protected $fillable = [
        'user_id',
        'type',
        'points',
        'balance_after',
        'source_type',
        'source_id',
        'description',
        'remark',
        'operator_id',
        'expire_at',
    ];

    protected $casts = [
        'points' => 'integer',
        'balance_after' => 'integer',
        'expire_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('points.models.user', \Modules\Member\Models\Member::class), 'user_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(config('points.models.user', \Modules\Member\Models\Member::class), 'operator_id');
    }

    public function isEarn(): bool
    {
        return $this->type === 'earn';
    }

    public function isConsume(): bool
    {
        return $this->type === 'consume';
    }

    public function isExpired(): bool
    {
        return $this->expire_at && $this->expire_at->isPast();
    }
}
