<?php

namespace Modules\Points\Contracts;

/**
 * 可获取积分接口
 *
 * 任何可以获得积分的行为都可以实现此接口：
 * - 签到
 * - 购物
 * - 发帖
 * - 评价
 * - 邀请
 */
interface PointEarnable
{
    /**
     * 获取积分来源标识
     * 格式: {type}:{id}，如 order:123, signin:456
     */
    public function getPointSourceId(): string;

    /**
     * 获取积分来源类型
     * 如: order, signin, post, review, invite
     */
    public function getPointSourceType(): string;

    /**
     * 获取积分来源描述
     */
    public function getPointSourceDescription(): string;

    /**
     * 计算可获得的积分
     */
    public function calculateEarnPoints(): int;

    /**
     * 获取用户ID
     */
    public function getPointUserId(): int;
}
