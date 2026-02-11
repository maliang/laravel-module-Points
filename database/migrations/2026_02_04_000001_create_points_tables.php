<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 用户积分账户表
        Schema::create('point_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->unsignedInteger('balance')->default(0)->comment('可用积分');
            $table->unsignedInteger('frozen')->default(0)->comment('冻结积分');
            $table->unsignedInteger('total_earned')->default(0)->comment('累计获得');
            $table->unsignedInteger('total_consumed')->default(0)->comment('累计消费');
            $table->timestamps();
        });

        // 积分流水表
        Schema::create('point_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->enum('type', ['earn', 'consume', 'freeze', 'unfreeze', 'expire', 'adjust'])->comment('类型');
            $table->integer('points')->comment('积分变动(正数增加,负数减少)');
            $table->unsignedInteger('balance_after')->comment('变动后余额');
            $table->string('source_type', 32)->nullable()->comment('来源类型');
            $table->string('source_id', 64)->nullable()->comment('来源ID');
            $table->string('description')->comment('描述');
            $table->string('remark')->nullable()->comment('备注');
            $table->unsignedBigInteger('operator_id')->nullable()->comment('操作人(后台调整时)');
            $table->timestamp('expire_at')->nullable()->comment('过期时间');
            $table->timestamps();

            $table->index(['user_id', 'type', 'created_at']);
            $table->index(['source_type', 'source_id']);
        });

        // 积分规则表
        Schema::create('point_rules', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique()->comment('规则代码');
            $table->string('name')->comment('规则名称');
            $table->string('description')->nullable();
            $table->enum('type', ['earn', 'consume'])->comment('类型');
            $table->integer('points')->comment('积分值(可为负数)');
            $table->unsignedInteger('daily_limit')->default(0)->comment('每日上限,0=不限');
            $table->unsignedInteger('total_limit')->default(0)->comment('总上限,0=不限');
            $table->unsignedInteger('valid_days')->default(0)->comment('有效期(天),0=永久');
            $table->boolean('is_active')->default(true);
            $table->json('conditions')->nullable()->comment('触发条件');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('point_rules');
        Schema::dropIfExists('point_transactions');
        Schema::dropIfExists('point_accounts');
    }
};
