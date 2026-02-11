<?php

namespace Modules\Points\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class Uninstall extends Command
{
    protected $signature = 'points:uninstall {--force : 强制执行}';
    protected $description = '卸载 Points 模块';

    protected array $tables = [
        'point_rules',
        'point_transactions',
        'point_accounts',
    ];

    public function handle(): int
    {
        $this->warn('Uninstalling Points module...');

        if (!$this->option('force') && !$this->confirm('This will delete all points data. Continue?')) {
            return self::SUCCESS;
        }

        Schema::disableForeignKeyConstraints();
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::drop($table);
                $this->line("  Dropped: {$table}");
            }
        }
        Schema::enableForeignKeyConstraints();

        $this->info('Points module uninstalled successfully!');
        return self::SUCCESS;
    }
}
