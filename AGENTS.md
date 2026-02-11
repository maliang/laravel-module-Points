# Points 模块 - AI 代理开发指南

## 模块概述

**模块名称**：Points  
**别名**：points  
**类型**：Core 层模块  
**优先级**：20  
**描述**：通用积分模块，提供积分获取和消费能力

### 核心职责

1. **积分账户管理**：为每个用户创建和管理积分账户
2. **积分获取**：通过 `PointEarnable` 接口实现积分奖励
3. **积分消费**：通过 `PointConsumable` 接口实现积分抵扣/兑换
4. **交易记录**：记录所有积分流水
5. **余额管理**：实时更新和查询积分余额

## 核心接口详解

### PointEarnable 接口

**用途**：任何可以获得积分的行为都实现此接口

**关键方法**：
- `getPointSourceId()`: 返回来源标识，格式 `{type}:{id}`
- `calculateEarnPoints()`: 计算可获得的积分
- `getPointUserId()`: 返回用户ID

### PointConsumable 接口

**用途**：任何可以消费积分的场景都实现此接口

**关键方法**：
- `getConsumePoints()`: 返回需要消费的积分
- `checkConsumable()`: 检查是否可以消费（余额是否足够）
- `onPointsConsumed()`: 消费成功回调

## 开发规范

### 1. 并发安全

```php
// ✅ 正确：使用数据库锁
DB::transaction(function () use ($userId, $points) {
    $account = PointAccount::where('user_id', $userId)
        ->lockForUpdate()
        ->first();
    
    $account->balance += $points;
    $account->save();
});

// ❌ 错误：不加锁，可能导致余额不一致
$account = PointAccount::where('user_id', $userId)->first();
$account->balance += $points;
$account->save();
```

### 2. 幂等性处理

```php
// ✅ 正确：检查是否已奖励
$exists = PointTransaction::where('source_type', 'order')
    ->where('source_id', $orderId)
    ->where('type', 'earn')
    ->exists();

if (!$exists) {
    $pointsService->earn($order);
}

// ❌ 错误：不检查，可能重复奖励
$pointsService->earn($order);
```

## 数据模型

### PointAccount

```php
- user_id: 用户ID（唯一索引）
- balance: 当前余额
- total_earned: 累计获得
- total_consumed: 累计消费
```

### PointTransaction

```php
- user_id: 用户ID（索引）
- type: 类型（earn/consume）
- amount: 数量（正数=获得，负数=消费）
- balance_after: 交易后余额
- source_type: 来源类型
- source_id: 来源ID
- description: 描述
```

## 测试要点

1. **并发测试**：多个请求同时增减积分
2. **余额一致性**：交易后余额是否正确
3. **幂等性**：重复奖励是否被拒绝
4. **余额不足**：消费时余额不足是否正确拒绝

## 相关文档

- [README.md](./README.md) - 用户使用文档
- [CLAUDE.md](./CLAUDE.md) - Claude 开发指令
