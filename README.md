# Points 模块

## 模块简介

Points 是通用积分模块，提供积分获取和消费能力。作为 Core 层模块（priority=20），为所有需要积分功能的业务模块提供统一的积分管理接口。

### 核心特性

- **积分账户管理**：每个用户拥有独立的积分账户
- **积分获取**：通过 `PointEarnable` 接口，任何行为都可以获得积分
- **积分消费**：通过 `PointConsumable` 接口，支持积分抵扣、兑换等
- **交易记录**：完整的积分流水记录
- **余额管理**：实时积分余额查询

## 核心接口

### PointEarnable 接口（积分获取）

```php
use Modules\Points\Contracts\PointEarnable;

class Order extends Model implements PointEarnable
{
    public function getPointSourceId(): string
    {
        return 'order:' . $this->id;
    }
    
    public function getPointSourceType(): string
    {
        return 'order';
    }
    
    public function getPointSourceDescription(): string
    {
        return '订单消费获得积分';
    }
    
    public function calculateEarnPoints(): int
    {
        // 消费1元获得1积分
        return intval($this->pay_amount / 100);
    }
    
    public function getPointUserId(): int
    {
        return $this->user_id;
    }
}
```

### PointConsumable 接口（积分消费）

```php
use Modules\Points\Contracts\PointConsumable;

class PointExchange extends Model implements PointConsumable
{
    public function getPointConsumeId(): string
    {
        return 'exchange:' . $this->id;
    }
    
    public function getPointConsumeType(): string
    {
        return 'exchange';
    }
    
    public function getPointConsumeDescription(): string
    {
        return '积分兑换商品';
    }
    
    public function getConsumePoints(): int
    {
        return $this->points;
    }
    
    public function getPointUserId(): int
    {
        return $this->user_id;
    }
    
    public function checkConsumable(): array
    {
        $account = PointAccount::where('user_id', $this->user_id)->first();
        
        if ($account->balance < $this->points) {
            return ['consumable' => false, 'reason' => '积分不足'];
        }
        
        return ['consumable' => true];
    }
    
    public function onPointsConsumed(int $points): void
    {
        $this->update(['status' => 'completed']);
    }
}
```

## 使用示例

### 奖励积分

```php
use Modules\Points\Services\PointsService;

$pointsService = app(PointsService::class);

// $order 实现了 PointEarnable 接口
$order = Order::find(1);

// 奖励积分
$transaction = $pointsService->earn($order);
```

### 消费积分

```php
// $exchange 实现了 PointConsumable 接口
$exchange = PointExchange::find(1);

// 消费积分
$transaction = $pointsService->consume($exchange);
```

### 查询积分余额

```php
$account = PointAccount::where('user_id', $userId)->first();
echo $account->balance; // 当前积分余额
```

### 查询积分流水

```php
$transactions = PointTransaction::where('user_id', $userId)
    ->orderBy('created_at', 'desc')
    ->get();
```

## 数据模型

### PointAccount（积分账户）

- `user_id`：用户ID（唯一）
- `balance`：积分余额
- `total_earned`：累计获得积分
- `total_consumed`：累计消费积分

### PointTransaction（积分交易记录）

- `user_id`：用户ID
- `type`：交易类型（earn/consume）
- `amount`：积分数量（正数=获得，负数=消费）
- `balance_after`：交易后余额
- `source_type`：来源类型
- `source_id`：来源ID
- `description`：描述

## API 列表

```
GET    /api/points/balance          查询积分余额
GET    /api/points/transactions     积分流水
POST   /api/points/earn             奖励积分
POST   /api/points/consume          消费积分
```

## 依赖关系

### 被依赖
- **Commerce**：订单完成奖励积分
- **其他业务模块**：签到、评价、分享等获得积分

### 依赖
- **Member**：用户关联

## 注意事项

1. **并发安全**：积分增减使用数据库锁或 Redis 锁
2. **余额校验**：消费积分前必须检查余额
3. **事务处理**：积分操作必须在事务中执行
4. **幂等性**：同一来源不能重复奖励积分

## 许可证

本模块遵循项目整体许可证。
