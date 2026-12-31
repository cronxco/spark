<?php

namespace App\Console\Commands;

use App\Models\EventObject;
use App\Models\Person;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * One-off clean-up for the activity log rows the Immich people sync wrote
 * before it stopped logging unchanged people. Removes two kinds of Person row:
 * rows for the shared object that every unnamed face used to overwrite (it has
 * an empty title), and rows whose only change is the `time` attribute. Real
 * changes to named people are left alone. Deletes in id batches.
 */
class PrunePersonActivityChurn extends Command
{
    protected $signature = 'activity-log:prune-person-churn
                            {--dry-run : Count the rows without deleting them}
                            {--batch-size=5000 : Rows deleted per batch}';

    protected $description = 'Delete Person activity log rows written by the old Immich people sync churn';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $batchSize = max(1, (int) $this->option('batch-size'));

        $unnamed = $this->unnamedRows()->count();
        $timeOnly = $this->timeOnlyRows()->count();

        $this->table(['Rows', 'Count'], [
            ['Shared unnamed Person object', number_format($unnamed)],
            ['Only the time attribute changed', number_format($timeOnly)],
        ]);

        if ($dryRun) {
            $this->info('Dry run: nothing was deleted.');

            return self::SUCCESS;
        }

        $deleted = $this->deleteInBatches(fn (): Builder => $this->unnamedRows(), $batchSize)
            + $this->deleteInBatches(fn (): Builder => $this->timeOnlyRows(), $batchSize);

        $this->info('Deleted ' . number_format($deleted) . ' activity log row(s).');

        return self::SUCCESS;
    }

    private function personRows(): Builder
    {
        return $this->activityLog()->where('subject_type', Person::class);
    }

    private function unnamedRows(): Builder
    {
        return $this->personRows()->whereIn('subject_id', fn (Builder $query) => $query
            ->select('id')
            ->from((new EventObject)->getTable())
            ->where('concept', 'person')
            ->where('title', ''));
    }

    private function timeOnlyRows(): Builder
    {
        return $this->personRows()
            ->whereRaw("(properties::jsonb -> 'attributes') is not null")
            ->whereRaw("(properties::jsonb -> 'attributes') - 'time' = '{}'::jsonb")
            ->whereRaw("(properties::jsonb -> 'attributes') <> '{}'::jsonb")
            ->whereRaw("coalesce((properties::jsonb -> 'old') - 'time' = '{}'::jsonb, true)");
    }

    /**
     * @param  callable(): Builder  $rows
     */
    private function deleteInBatches(callable $rows, int $batchSize): int
    {
        $deleted = 0;

        do {
            $ids = $rows()->orderBy('id')->limit($batchSize)->pluck('id');
            $count = $ids->isEmpty() ? 0 : $this->activityLog()->whereIn('id', $ids)->delete();
            $deleted += $count;
        } while ($count > 0);

        return $deleted;
    }

    private function activityLog(): Builder
    {
        return DB::table(config('activitylog.table_name', 'activity_log'));
    }
}
