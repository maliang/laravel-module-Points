# Points 模块 - Claude 开发指令

## 工作流偏好

1. **先读后写**：阅读 `PointEarnable` 和 `PointConsumable` 接口
2. **并发安全**：积分操作必须使用数据库锁
3. **幂等性**：防止重复奖励积分
4. **事务处理**：积分增减必须在事务中执行

## 特定约束

### 必须遵守

1. **并发安全**：使用 `lockForUpdate()` 锁定账户
2. **余额校验**：消费前必须检查余额
3. **事务处理**：积分操作必须在事务中
4. **幂等性**：同一来源不能重复奖励

### 禁止操作

1. 不要不加锁直接修改余额
2. 不要跳过余额检查
3. 不要在事务外执行积分操作

## 代码风格

```php
// ✅ 正确：使用锁
DB::transaction(function () use ($userId, $points) {
    $account = PointAccount::where('user_id', $userId)
        ->lockForUpdate()
        ->first();
    $account->balance += $points;
    $account->save();
});

// ❌ 错误：不加锁
$account->balance += $points;
$account->save();
```

## 常用命令

```bash
# 查询积分余额
php artisan tinker
>>> $account = PointAccount::where('user_id', 1)->first()
>>> $account->balance

# 查询积分流水
>>> PointTransaction::where('user_id', 1)->get()
```

## 安全检查清单

- [ ] 是否使用了数据库锁
- [ ] 是否检查了余额
- [ ] 是否在事务中执行
- [ ] 是否做了幂等性处理

---

**最后更新**：2026-02-09
