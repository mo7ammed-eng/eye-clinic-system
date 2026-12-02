<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Command;

class PruneAuditLogs extends Command
{
    protected $signature = 'audit:prune {--days= : Retention days; defaults to config audit.retention_days} {--dry-run : Show count only}';
    protected $description = 'Prune audit logs older than configured retention period (disabled by default).';

    public function handle(): int
    {
        $enabled = (bool) config('audit.prune_enabled', false);
        $daysOption = $this->option('days');
        $days = (int) ($daysOption !== null ? $daysOption : config('audit.retention_days', 365));
        if ($days < 30) {
            $this->error('Retention days must be >= 30 for safety.');
            return self::FAILURE;
        }
        // Disabled by default: explicit --days allows intentional operator action; --dry-run still reports only.
        if (!$enabled && $daysOption === null) {
            $this->warn('Audit pruning is disabled by default. Set AUDIT_PRUNE_ENABLED=true and configure AUDIT_RETENTION_DAYS, or pass --days explicitly.');
            return self::INVALID;
        }
        $cutoff = now()->subDays($days);
        $query = AuditLog::where('created_at', '<', $cutoff);
        $count = (clone $query)->count();
        if ($this->option('dry-run')) {
            $this->info("Dry run: {$count} audit logs older than {$days} days would be pruned.");
            return self::SUCCESS;
        }
        $deleted = $query->delete();
        $this->info("Pruned {$deleted} audit logs older than {$days} days.");
        return self::SUCCESS;
    }
}