<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The database cache driver only removes an expired row when that key is read
 * again, so keys that are never read again stay forever. This deletes rows past
 * their expiration, in batches, from the cache and cache lock tables.
 */
class PruneExpiredCache extends Command
{
    protected $signature = 'cache:prune-expired
                            {--batch-size=5000 : Rows deleted per batch}';

    protected $description = 'Delete expired rows from the database cache and cache lock tables';

    public function handle(): int
    {
        $batchSize = max(1, (int) $this->option('batch-size'));
        $store = (array) config('cache.stores.database', []);
        $connection = $store['connection'] ?? null;
        $deleted = 0;

        foreach ([$store['table'] ?? 'cache', $store['lock_table'] ?? 'cache_locks'] as $table) {
            if (! Schema::connection($connection)->hasTable($table)) {
                continue;
            }

            $deleted += $this->deleteExpired(fn (): Builder => DB::connection($connection)->table($table), $batchSize);
        }

        $this->info('Deleted ' . number_format($deleted) . ' expired cache row(s).');

        return self::SUCCESS;
    }

    /**
     * @param  callable(): Builder  $table
     */
    private function deleteExpired(callable $table, int $batchSize): int
    {
        $deleted = 0;

        do {
            $keys = $table()->where('expiration', '<', now()->getTimestamp())->limit($batchSize)->pluck('key');
            $count = $keys->isEmpty() ? 0 : $table()->whereIn('key', $keys)->delete();
            $deleted += $count;
        } while ($count > 0);

        return $deleted;
    }
}
