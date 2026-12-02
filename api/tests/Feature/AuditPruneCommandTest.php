<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditPruneCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_disabled_by_default(): void
    {
        config(['audit.prune_enabled' => false, 'audit.retention_days' => 365]);
        AuditLog::query()->insert(['action'=>'old','created_at'=>now()->subDays(400),'updated_at'=>now()->subDays(400)]);
        $this->artisan('audit:prune')->assertExitCode(2);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_dry_run_does_not_delete(): void
    {
        config(['audit.prune_enabled' => true, 'audit.retention_days' => 30]);
        AuditLog::query()->insert([
            ['action'=>'old','created_at'=>now()->subDays(40),'updated_at'=>now()->subDays(40)],
            ['action'=>'recent','created_at'=>now()->subDays(5),'updated_at'=>now()->subDays(5)],
        ]);
        $this->artisan('audit:prune --dry-run')->expectsOutputToContain('Dry run')->assertExitCode(0);
        $this->assertDatabaseCount('audit_logs', 2);
    }

    public function test_minimum_retention_enforced(): void
    {
        config(['audit.prune_enabled' => true]);
        $this->artisan('audit:prune --days=10 --dry-run')->assertExitCode(1);
    }

    public function test_actual_deletion_only_when_enabled_and_preserves_recent(): void
    {
        config(['audit.prune_enabled' => true, 'audit.retention_days' => 30]);
        AuditLog::query()->insert(['action'=>'old','created_at'=>now()->subDays(40),'updated_at'=>now()->subDays(40)]);
        AuditLog::query()->insert(['action'=>'recent','created_at'=>now()->subDays(5),'updated_at'=>now()->subDays(5)]);
        $recentId = AuditLog::where('action','recent')->value('id');
        $this->artisan('audit:prune')->assertExitCode(0);
        $this->assertDatabaseMissing('audit_logs', ['action'=>'old']);
        $this->assertDatabaseHas('audit_logs', ['id'=>$recentId,'action'=>'recent']);
    }

    public function test_custom_days_override(): void
    {
        config(['audit.prune_enabled' => false, 'audit.retention_days' => 365]);
        AuditLog::query()->insert([
            ['action'=>'old','created_at'=>now()->subDays(45),'updated_at'=>now()->subDays(45)],
            ['action'=>'recent','created_at'=>now()->subDays(20),'updated_at'=>now()->subDays(20)],
        ]);
        $this->artisan('audit:prune --days=30 --dry-run')->expectsOutputToContain('Dry run')->assertExitCode(0);
        $this->artisan('audit:prune --days=30')->assertExitCode(0);
        $this->assertDatabaseMissing('audit_logs', ['action'=>'old']);
        $this->assertDatabaseHas('audit_logs', ['action'=>'recent']);
    }
}