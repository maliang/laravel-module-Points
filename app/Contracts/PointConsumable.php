<?php

namespace Modules\Points\Contracts;

/**
 * 可消费积分接口
 *
 * 任何可以消费积分的场景都可以实现此接口：
 * - 积分抵扣
 * - 积分兑换
 * - 悬赏
 */
interface PointConsumable
{
    /**
     * 获取消费标识
     */
    public function getPointConsumeId(): string;

    /**
     * 获取消费类型
     * 如: deduct, exchange, reward
     */
    public function getPointConsumeType(): string;

    /**
     * 获取消费描述
     */
    public function getPointConsumeDescription(): string;

    /**
     * 获取需要消费的积分
     */
    public function getConsumePoints(): int;

    /**
     * 获取用户ID
     */
    public function getPointUserId(): int;

    /**
     * 检查是否可以消费
     *
     * @return array{consumable: bool, reason?: string}
     */
    public function checkConsumable(): array;

    /**
     * 消费成功回调
     */
    public function onPointsConsumed(int $points): void;
}
