<?php

namespace Tests\Feature\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PruneExpiredCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('cache')) {
            Schema::create('cache', function ($table): void {
                $table->string('key')->primary();
                $table->mediumText('value');
                $table->integer('expiration');
            });
        }

        if (! Schema::hasTable('cache_locks')) {
            Schema::create('cache_locks', function ($table): void {
                $table->string('key')->primary();
                $table->string('owner');
                $table->integer('expiration');
            });
        }
    }

    #[Test]
    public function it_deletes_only_expired_rows_from_the_cache_and_lock_tables(): void
    {
        $now = now()->getTimestamp();
        DB::table('cache')->insert([
            ['key' => 'old-a', 'value' => 'x', 'expiration' => $now - 100],
            ['key' => 'old-b', 'value' => 'x', 'expiration' => $now - 5],
            ['key' => 'live', 'value' => 'x', 'expiration' => $now + 600],
        ]);
        DB::table('cache_locks')->insert([
            ['key' => 'old-lock', 'owner' => 'a', 'expiration' => $now - 10],
            ['key' => 'live-lock', 'owner' => 'b', 'expiration' => $now + 60],
        ]);

        $this->artisan('cache:prune-expired', ['--batch-size' => 1])
            ->expectsOutputToContain('Deleted 3 expired cache row(s).')
            ->assertSuccessful();

        $this->assertSame(['live'], DB::table('cache')->pluck('key')->all());
        $this->assertSame(['live-lock'], DB::table('cache_locks')->pluck('key')->all());
    }

    #[Test]
    public function it_does_nothing_when_nothing_has_expired(): void
    {
        DB::table('cache')->insert(['key' => 'live', 'value' => 'x', 'expiration' => now()->getTimestamp() + 600]);

        $this->artisan('cache:prune-expired')
            ->expectsOutputToContain('Deleted 0 expired cache row(s).')
            ->assertSuccessful();

        $this->assertSame(1, DB::table('cache')->count());
    }

    #[Test]
    public function it_skips_missing_tables(): void
    {
        Schema::dropIfExists('cache');
        Schema::dropIfExists('cache_locks');

        $this->artisan('cache:prune-expired')->assertSuccessful();
    }

    #[Test]
    public function the_pruning_commands_are_scheduled_daily(): void
    {
        $commands = collect(app(Schedule::class)->events())
            ->map(fn ($event): string => (string) $event->command);

        foreach (['activity-log:prune --execute', 'queue:prune-batches', 'cache:prune-expired'] as $expected) {
            $this->assertTrue(
                $commands->contains(fn (string $command): bool => str_contains($command, $expected)),
                "{$expected} is not scheduled",
            );
        }
    }
}
