<?php

namespace Modules\Points\Services;

use Illuminate\Support\Facades\DB;
use Modules\Points\Contracts\PointEarnable;
use Modules\Points\Contracts\PointConsumable;
use Modules\Points\Models\PointAccount;
use Modules\Points\Models\PointTransaction;
use Modules\Points\Models\PointRule;

class PointService
{
    /**
     * 获取或创建用户积分账户
     */
    public function getAccount(int $userId): PointAccount
    {
        return PointAccount::firstOrCreate(
            ['user_id' => $userId],
            ['balance' => 0, 'frozen' => 0, 'total_earned' => 0, 'total_consumed' => 0]
        );
    }

    /**
     * 获取用户积分余额
     */
    public function getBalance(int $userId): int
    {
        return $this->getAccount($userId)->balance;
    }

    /**
     * 增加积分
     */
    public function earn(
        int $userId,
        int $points,
        string $description,
        ?string $sourceType = null,
        ?string $sourceId = null,
        ?int $validDays = null
    ): PointTransaction {
        if ($points <= 0) {
            throw new \Exception('积分必须大于0');
        }

        return DB::transaction(function () use ($userId, $points, $description, $sourceType, $sourceId, $validDays) {
            $account = $this->getAccount($userId);

            $account->increment('balance', $points);
            $account->increment('total_earned', $points);

            $expireAt = $validDays ? now()->addDays($validDays) : null;

            return PointTransaction::create([
                'user_id' => $userId,
                'type' => 'earn',
                'points' => $points,
                'balance_after' => $account->fresh()->balance,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'description' => $description,
                'expire_at' => $expireAt,
            ]);
        });
    }

    /**
     * 从 PointEarnable 增加积分
     */
    public function earnFrom(PointEarnable $earnable): PointTransaction
    {
        $points = $earnable->calculateEarnPoints();

        if ($points <= 0) {
            throw new \Exception('无可获得积分');
        }

        return $this->earn(
            $earnable->getPointUserId(),
            $points,
            $earnable->getPointSourceDescription(),
            $earnable->getPointSourceType(),
            $earnable->getPointSourceId()
        );
    }

    /**
     * 消费积分
     */
    public function consume(
        int $userId,
        int $points,
        string $description,
        ?string $sourceType = null,
        ?string $sourceId = null
    ): PointTransaction {
        if ($points <= 0) {
            throw new \Exception('积分必须大于0');
        }

        return DB::transaction(function () use ($userId, $points, $description, $sourceType, $sourceId) {
            $account = $this->getAccount($userId);

            if ($account->balance < $points) {
                throw new \Exception('积分不足');
            }

            $account->decrement('balance', $points);
            $account->increment('total_consumed', $points);

            return PointTransaction::create([
                'user_id' => $userId,
                'type' => 'consume',
                'points' => -$points,
                'balance_after' => $account->fresh()->balance,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'description' => $description,
            ]);
        });
    }

    /**
     * 从 PointConsumable 消费积分
     */
    public function consumeFrom(PointConsumable $consumable): PointTransaction
    {
        $check = $consumable->checkConsumable();
        if (!$check['consumable']) {
            throw new \Exception($check['reason'] ?? '无法消费积分');
        }

        $points = $consumable->getConsumePoints();

        $transaction = $this->consume(
            $consumable->getPointUserId(),
            $points,
            $consumable->getPointConsumeDescription(),
            $consumable->getPointConsumeType(),
            $consumable->getPointConsumeId()
        );

        $consumable->onPointsConsumed($points);

        return $transaction;
    }

    /**
     * 冻结积分
     */
    public function freeze(int $userId, int $points, string $description): PointTransaction
    {
        return DB::transaction(function () use ($userId, $points, $description) {
            $account = $this->getAccount($userId);

            if ($account->balance < $points) {
                throw new \Exception('积分不足');
            }

            $account->decrement('balance', $points);
            $account->increment('frozen', $points);

            return PointTransaction::create([
                'user_id' => $userId,
                'type' => 'freeze',
                'points' => -$points,
                'balance_after' => $account->fresh()->balance,
                'description' => $description,
            ]);
        });
    }

    /**
     * 解冻积分
     */
    public function unfreeze(int $userId, int $points, string $description): PointTransaction
    {
        return DB::transaction(function () use ($userId, $points, $description) {
            $account = $this->getAccount($userId);

            if ($account->frozen < $points) {
                throw new \Exception('冻结积分不足');
            }

            $account->decrement('frozen', $points);
            $account->increment('balance', $points);

            return PointTransaction::create([
                'user_id' => $userId,
                'type' => 'unfreeze',
                'points' => $points,
                'balance_after' => $account->fresh()->balance,
                'description' => $description,
            ]);
        });
    }

    /**
     * 扣减冻结积分（确认消费）
     */
    public function deductFrozen(int $userId, int $points, string $description): PointTransaction
    {
        return DB::transaction(function () use ($userId, $points, $description) {
            $account = $this->getAccount($userId);

            if ($account->frozen < $points) {
                throw new \Exception('冻结积分不足');
            }

            $account->decrement('frozen', $points);
            $account->increment('total_consumed', $points);

            return PointTransaction::create([
                'user_id' => $userId,
                'type' => 'consume',
                'points' => -$points,
                'balance_after' => $account->balance,
                'description' => $description,
            ]);
        });
    }

    /**
     * 按规则增加积分
     */
    public function earnByRule(int $userId, string $ruleCode, ?string $sourceId = null): ?PointTransaction
    {
        $rule = PointRule::where('code', $ruleCode)
            ->where('is_active', true)
            ->where('type', 'earn')
            ->first();

        if (!$rule) {
            return null;
        }

        // 检查每日上限
        if ($rule->daily_limit > 0) {
            $todayEarned = PointTransaction::where('user_id', $userId)
                ->where('source_type', $ruleCode)
                ->whereDate('created_at', today())
                ->sum('points');

            if ($todayEarned >= $rule->daily_limit) {
                return null;
            }
        }

        return $this->earn(
            $userId,
            $rule->points,
            $rule->name,
            $ruleCode,
            $sourceId,
            $rule->valid_days ?: null
        );
    }

    /**
     * 获取积分流水
     */
    public function getTransactions(int $userId, ?string $type = null, int $perPage = 20)
    {
        $query = PointTransaction::where('user_id', $userId)
            ->orderByDesc('created_at');

        if ($type) {
            $query->where('type', $type);
        }

        return $query->paginate($perPage);
    }
}
